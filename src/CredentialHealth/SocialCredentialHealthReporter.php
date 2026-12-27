<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\CredentialHealth;

use DateTimeImmutable;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\CredentialHealthContract\CredentialHealthReport;
use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;
use Nowo\CredentialHealthContract\CredentialSource;
use Nowo\CredentialHealthContract\CredentialStatus;
use Nowo\CredentialHealthContract\ExpirySource;
use Nowo\CredentialHealthContract\FailureCategory;
use Nowo\CredentialHealthContract\InvalidCredentialHealthReport;
use Psr\Clock\ClockInterface;

use function in_array;
use function is_numeric;
use function is_string;
use function preg_match;
use function sprintf;

/**
 * 2.16.0 (credential health, nowo-tech/credential-health-contract): one report per enabled social / SSO credential
 * (`auth_kit_social_credential`), kit `auth-kit`, key `social.<provider>.<id>`, instance level (tenant key null: AuthKit
 * credentials are not scoped per tenant), source `db` (`none` for a row without a secret), the typed or provider
 * expiry date and the last token exchange outcome recorded by {@see SocialCredentialOutcomeRecorder}.
 *
 * One query per call, no outbound call, nothing kept between calls; the secret column is never read (only whether it
 * is empty, inside the query). The status follows the contract's recommendations; hosts may recompute it from the
 * raw fields (expiry thresholds are theirs).
 *
 * @author Héctor Franco Aceituno <hectorfranco@nowo.tech>
 * @copyright 2026 Nowo.tech
 */
final readonly class SocialCredentialHealthReporter implements CredentialHealthReporterInterface
{
    /** Expiry closer than this reads as a warning. */
    public const EXPIRY_WARNING_DAYS = 30;

    /** A success older than this no longer proves the credential works (status unknown). */
    public const SUCCESS_FRESH_DAYS = 7;

    /** Route parameter names {@see self::$manageRouteParameter} accepts. */
    public const ROUTE_PARAMETERS = ['provider', 'id'];

    /**
     * @param string|null $manageRoute host route name of the page that edits a credential (`health.manage_route`)
     * @param string|null $manageRouteParameter `provider` (the slug) or `id` (the row id), the route's one parameter;
     *                                          null: `provider`, and `id` for an enterprise SSO credential
     */
    public function __construct(
        private ManagerRegistry $doctrine,
        private ?ClockInterface $clock = null,
        private ?string $manageRoute = null,
        private ?string $manageRouteParameter = null,
    ) {
    }

    public function kit(): string
    {
        return SocialCredentialIdentity::KIT;
    }

    /**
     * @return iterable<CredentialHealthReport>
     */
    public function report(): iterable
    {
        $manager = $this->doctrine->getManagerForClass(SocialLoginCredential::class);
        if (!$manager instanceof EntityManagerInterface) {
            return;
        }
        $connection = $manager->getConnection();
        $platform   = $connection->getDatabasePlatform();
        $metadata   = $manager->getClassMetadata(SocialLoginCredential::class);
        $quotes     = $manager->getConfiguration()->getQuoteStrategy();
        $column     = static fn (string $field): string => $quotes->getColumnName($field, $metadata, $platform);
        $secret     = $column('clientSecret');

        $sql = sprintf(
            'SELECT %s AS id, %s AS provider, %s AS client_id, %s AS enterprise_sso, %s AS issuer, %s AS token_url,'
            . ' CASE WHEN %s IS NULL OR %s = \'\' THEN 0 ELSE 1 END AS has_secret,'
            . ' %s AS expires_at, %s AS expiry_source, %s AS last_success_at, %s AS last_failure_at,'
            . ' %s AS failure_category, %s AS failure_status_class, %s AS failure_code, %s AS revoked_at'
            . ' FROM %s WHERE %s = :enabled ORDER BY %s',
            $column('id'),
            $column('provider'),
            $column('clientId'),
            $column('enterpriseSso'),
            $column('issuer'),
            $column('tokenUrl'),
            $secret,
            $secret,
            $column('secretExpiresAt'),
            $column('secretExpirySource'),
            $column('lastSuccessAt'),
            $column('lastFailureAt'),
            $column('lastFailureCategory'),
            $column('lastFailureStatusClass'),
            $column('lastFailureCode'),
            $column('revokedAt'),
            $quotes->getTableName($metadata, $platform),
            $column('enabled'),
            $column('id'),
        );
        $now = $this->clock?->now() ?? new DateTimeImmutable();

        foreach ($connection->iterateAssociative($sql, ['enabled' => true], ['enabled' => ParameterType::BOOLEAN]) as $row) {
            yield $this->reportFor($row, $platform, $now);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    private function reportFor(array $row, AbstractPlatform $platform, DateTimeImmutable $now): CredentialHealthReport
    {
        $id         = is_numeric($row['id']) ? (int) $row['id'] : 0;
        $provider   = is_string($row['provider']) ? $row['provider'] : '';
        $issuer     = is_string($row['issuer']) ? $row['issuer'] : null;
        $tokenUrl   = is_string($row['token_url']) ? $row['token_url'] : null;
        $enterprise = in_array($row['enterprise_sso'], [true, 1, '1', 't', 'true'], true);
        $vendor     = SocialCredentialIdentity::vendor($provider, $issuer, $tokenUrl);
        $key        = SocialCredentialIdentity::key($id, $provider, $enterprise);
        $label      = SocialCredentialIdentity::label($vendor, $enterprise, is_string($row['client_id']) ? $row['client_id'] : '');
        $route      = $this->manageRoute;
        $parameter  = $this->manageRouteParameter ?? ($enterprise ? 'id' : 'provider');
        $parameters = $route === null ? [] : [$parameter => $parameter === 'id' ? $id : $provider];

        $hasSecret = is_numeric($row['has_secret']) && (int) $row['has_secret'] === 1;
        if (!$hasSecret) {
            return $this->build($key, $vendor, $label, CredentialSource::None, CredentialStatus::Unknown, $route, $parameters);
        }

        $expiresAt    = StoredDate::parse($row['expires_at'], $platform);
        $expirySource = is_string($row['expiry_source']) ? ExpirySource::tryFrom($row['expiry_source']) : null;
        if (!$expiresAt instanceof DateTimeImmutable || !$expirySource instanceof ExpirySource) {
            $expiresAt    = null;
            $expirySource = null;
        }
        $success  = StoredDate::parse($row['last_success_at'], $platform);
        $failure  = StoredDate::parse($row['last_failure_at'], $platform);
        $category = null;
        $class    = null;
        $code     = null;
        if ($failure instanceof DateTimeImmutable) {
            $category = (is_string($row['failure_category']) ? FailureCategory::tryFrom($row['failure_category']) : null) ?? FailureCategory::Other;
            $class    = is_string($row['failure_status_class']) && preg_match(CredentialHealthReport::STATUS_CLASS_PATTERN, $row['failure_status_class']) === 1 ? $row['failure_status_class'] : null;
            $code     = is_string($row['failure_code']) && in_array($row['failure_code'], SocialCredentialOutcome::CODES, true) ? $row['failure_code'] : null;
        }
        $revokedAt = StoredDate::parse($row['revoked_at'], $platform);
        $failed    = $failure instanceof DateTimeImmutable && (!$success instanceof DateTimeImmutable || $failure >= $success);

        $status = match (true) {
            $revokedAt instanceof DateTimeImmutable => CredentialStatus::Revoked,
            $expiresAt instanceof DateTimeImmutable && $expiresAt <= $now,
            $failed && $category === FailureCategory::Expired                             => CredentialStatus::Expired,
            $failed && ($category->needsAction() || $category === FailureCategory::Quota) => CredentialStatus::Failing,
            $expiresAt instanceof DateTimeImmutable && $expiresAt <= $now->modify('+' . self::EXPIRY_WARNING_DAYS . ' days'),
            $failed                                                                                                     => CredentialStatus::Warning,
            $success instanceof DateTimeImmutable && $success >= $now->modify('-' . self::SUCCESS_FRESH_DAYS . ' days') => CredentialStatus::Ok,
            default                                                                                                     => CredentialStatus::Unknown,
        };

        return $this->build($key, $vendor, $label, CredentialSource::Db, $status, $route, $parameters, $expiresAt, $expirySource, $success, $failure, $category, $class, $code, $revokedAt);
    }

    /**
     * The report. Every value but the provider slug as a route parameter is built or allow-listed by AuthKit; when the
     * contract refuses that one, the report goes without its manage route.
     *
     * @param array<string, int|string> $parameters
     */
    private function build(
        string $key,
        string $vendor,
        string $label,
        CredentialSource $source,
        CredentialStatus $status,
        ?string $route,
        array $parameters,
        ?DateTimeImmutable $expiresAt = null,
        ?ExpirySource $expirySource = null,
        ?DateTimeImmutable $success = null,
        ?DateTimeImmutable $failure = null,
        ?FailureCategory $category = null,
        ?string $class = null,
        ?string $code = null,
        ?DateTimeImmutable $revokedAt = null,
    ): CredentialHealthReport {
        $kind = SocialCredentialIdentity::kind($vendor);
        try {
            return new CredentialHealthReport($key, SocialCredentialIdentity::KIT, $vendor, $kind, null, $source, $status, $label, $expiresAt, $expirySource, $success, $failure, $category, $class, $code, $revokedAt, $route, $parameters);
        } catch (InvalidCredentialHealthReport) {
            // The one value AuthKit does not build itself: a provider slug the contract refuses as a route parameter.
            return new CredentialHealthReport($key, SocialCredentialIdentity::KIT, $vendor, $kind, null, $source, $status, $label, $expiresAt, $expirySource, $success, $failure, $category, $class, $code, $revokedAt);
        }
    }
}

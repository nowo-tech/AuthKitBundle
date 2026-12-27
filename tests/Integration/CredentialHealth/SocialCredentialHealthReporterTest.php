<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Integration\CredentialHealth;

use DateTimeImmutable;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialHealthReporter;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcome;
use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcomeRecorder;
use Nowo\AuthKitBundle\CredentialHealth\TokenEndpointOutcomes;
use Nowo\AuthKitBundle\Entity\SocialLoginCredential;
use Nowo\AuthKitBundle\Tests\Support\SqliteManagerRegistry;
use Nowo\CredentialHealthContract\CredentialHealthReport;
use Nowo\CredentialHealthContract\CredentialHealthReporterInterface;
use Nowo\CredentialHealthContract\CredentialKind;
use Nowo\CredentialHealthContract\CredentialSource;
use Nowo\CredentialHealthContract\CredentialStatus;
use Nowo\CredentialHealthContract\ExpirySource;
use Nowo\CredentialHealthContract\FailureCategory;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Clock\MockClock;

use function iterator_to_array;
use function json_encode;
use function sprintf;
use function strlen;

/**
 * 2.16.0: the reports (built through the contract's constructor), one query per call, nothing kept between calls.
 */
final class SocialCredentialHealthReporterTest extends TestCase
{
    private CredentialHealthHarness $db;

    private MockClock $clock;

    protected function setUp(): void
    {
        $this->db    = new CredentialHealthHarness();
        $this->clock = new MockClock(CredentialHealthHarness::at('10:00:00'));
    }

    public function testAHealthyConsumerCredential(): void
    {
        $credential = $this->db->credential('microsoft');
        $credential->setSecretExpiresAt(new DateTimeImmutable('2027-06-30 00:00:00'));
        $this->db->em->flush();
        $this->outcome($credential, '09:00:00', SocialCredentialOutcome::success());

        $reports = $this->reports(new SocialCredentialHealthReporter($this->db->registry, $this->clock, 'admin_social_login_edit'));

        self::assertCount(1, $reports);
        $report = $reports[0];
        self::assertSame('auth-kit', $report->kit);
        self::assertSame('social.microsoft.' . $credential->getId(), $report->key);
        self::assertSame('microsoft', $report->provider);
        self::assertSame(CredentialKind::ClientSecret, $report->kind);
        self::assertNull($report->tenantKey);
        self::assertSame(CredentialSource::Db, $report->source);
        self::assertSame(CredentialStatus::Ok, $report->status);
        self::assertSame('Microsoft sign-in · client secret · client id …1a2b', $report->label);
        self::assertSame('2027-06-30T00:00:00+00:00', $report->expiresAt?->format('c'));
        self::assertSame(ExpirySource::Typed, $report->expirySource);
        self::assertSame('2026-12-27T09:00:00+00:00', $report->lastSuccessAt?->format('c'));
        self::assertNull($report->lastFailureAt);
        self::assertNull($report->revokedAt);
        self::assertSame('admin_social_login_edit', $report->manageRoute);
        self::assertSame(['provider' => 'microsoft'], $report->manageRouteParameters);
    }

    public function testStatuses(): void
    {
        $never     = $this->db->credential('google');
        $stale     = $this->db->credential('github');
        $expiring  = $this->db->credential('gitlab');
        $past      = $this->db->credential('linkedin');
        $expired   = $this->db->credential('microsoft');
        $failing   = $this->db->credential('slack');
        $quota     = $this->db->credential('quota-app', issuer: 'https://sso.example.com');
        $flaky     = $this->db->credential('flaky-app');
        $revoked   = $this->db->credential('entra-app', issuer: 'https://login.microsoftonline.com/t/v2.0');
        $recovered = $this->db->credential('recovered-app');

        $this->outcome($stale, '2026-12-19 09:00:00', SocialCredentialOutcome::success());
        $expiring->setSecretExpiresAt(new DateTimeImmutable('2027-01-20'), ExpirySource::Provider);
        $past->setSecretExpiresAt(new DateTimeImmutable('2026-12-01'));
        $this->db->em->flush();
        $this->outcome($expiring, '09:00:00', SocialCredentialOutcome::success());
        $this->outcome($past, '09:00:00', SocialCredentialOutcome::success());
        $this->outcome($expired, '09:00:00', SocialCredentialOutcome::success());
        $this->outcome($expired, '09:30:00', TokenEndpointOutcomes::failure(401, ['error' => 'invalid_client', 'error_codes' => [7000222]]));
        $this->outcome($failing, '09:30:00', TokenEndpointOutcomes::failure(400, ['error' => 'invalid_client']));
        $this->outcome($quota, '09:30:00', TokenEndpointOutcomes::failure(429, []));
        $this->outcome($flaky, '09:00:00', SocialCredentialOutcome::success());
        $this->outcome($flaky, '09:30:00', TokenEndpointOutcomes::transport());
        $this->outcome($revoked, '09:30:00', TokenEndpointOutcomes::failure(400, ['error_codes' => [7000112]]));
        $this->outcome($recovered, '09:30:00', TokenEndpointOutcomes::failure(400, ['error' => 'invalid_client']));
        $this->outcome($recovered, '09:31:00', SocialCredentialOutcome::success());

        $byKey = [];
        foreach ($this->reports(new SocialCredentialHealthReporter($this->db->registry, $this->clock)) as $report) {
            $byKey[$report->key] = $report;
        }
        $report = static fn (SocialLoginCredential $credential): CredentialHealthReport => $byKey[sprintf('social.%s.%d', $credential->getProvider(), $credential->getId())];

        self::assertSame(CredentialStatus::Unknown, $report($never)->status, 'never used');
        self::assertSame(CredentialStatus::Unknown, $report($stale)->status, 'last success more than 7 days ago');
        self::assertSame(CredentialStatus::Warning, $report($expiring)->status, 'expires within 30 days');
        self::assertSame(ExpirySource::Provider, $report($expiring)->expirySource);
        self::assertSame(CredentialStatus::Expired, $report($past)->status, 'expiry date passed');
        self::assertSame(CredentialStatus::Expired, $report($expired)->status, 'the provider said expired');
        self::assertSame(FailureCategory::Expired, $report($expired)->lastFailureCategory);
        self::assertSame('4xx', $report($expired)->lastFailureStatusClass);
        self::assertSame('AADSTS7000222', $report($expired)->lastFailureCode);
        self::assertTrue($report($expired)->lastOutcomeFailed());
        self::assertSame(CredentialStatus::Failing, $report($failing)->status);
        self::assertSame(CredentialStatus::Failing, $report($quota)->status);
        self::assertSame('oidc', $report($quota)->provider);
        self::assertSame(CredentialStatus::Warning, $report($flaky)->status, 'one transport failure');
        self::assertSame(CredentialStatus::Revoked, $report($revoked)->status);
        self::assertSame('microsoft', $report($revoked)->provider);
        self::assertSame('2026-12-27T09:30:00+00:00', $report($revoked)->revokedAt?->format('c'));
        self::assertSame(CredentialStatus::Ok, $report($recovered)->status);
        self::assertFalse($report($recovered)->lastOutcomeFailed());
        self::assertNull($report($never)->manageRoute);
    }

    public function testSourceNoneDisabledRowsAndEnterpriseLabels(): void
    {
        $empty = $this->db->credential('google', secret: '');
        $this->db->credential('github', enabled: false);
        $enterprise = $this->db->credential('acme', clientId: '11111111-2222-3333-4444-555555559f3e');
        $enterprise->setEnterpriseSso(true);
        $this->db->credential('apple', clientId: 'com.example.web');
        $this->db->em->flush();
        $this->outcome($empty, '09:00:00', TokenEndpointOutcomes::failure(400, ['error_codes' => [7000112]]));

        $reports = $this->reports(new SocialCredentialHealthReporter($this->db->registry, $this->clock, 'app_credential_edit', 'id'));

        self::assertCount(3, $reports, 'disabled credentials are not reported');
        self::assertSame(CredentialSource::None, $reports[0]->source);
        self::assertSame(CredentialStatus::Unknown, $reports[0]->status);
        self::assertNull($reports[0]->lastFailureAt, 'no outcome without a secret');
        self::assertNull($reports[0]->revokedAt);
        self::assertSame(['id' => $empty->getId()], $reports[0]->manageRouteParameters);
        self::assertSame('OAuth SSO · client secret', $reports[1]->label, 'no client id fragment for an enterprise application');
        self::assertSame('social.sso.' . $enterprise->getId(), $reports[1]->key, 'an enterprise SSO key never carries the host\'s provider slug');
        self::assertSame(CredentialKind::PrivateKey, $reports[2]->kind);
        self::assertSame('Apple sign-in · private key', $reports[2]->label, 'a fragment that is not 4 letters or digits is left out');

        // Without a configured parameter: the provider slug, and the row id for an enterprise SSO credential.
        $auto = $this->reports(new SocialCredentialHealthReporter($this->db->registry, $this->clock, 'app_credential_edit'));
        self::assertSame(['provider' => 'google'], $auto[0]->manageRouteParameters);
        self::assertSame(['id' => $enterprise->getId()], $auto[1]->manageRouteParameters);
        $forced = $this->reports(new SocialCredentialHealthReporter($this->db->registry, $this->clock, 'app_credential_edit', 'provider'));
        self::assertSame(['provider' => 'acme'], $forced[1]->manageRouteParameters);
    }

    public function testValuesWrittenOutsideAuthKitNeverBreakTheReport(): void
    {
        $odd = $this->db->credential('Acme@Corp');
        $this->db->em->getConnection()->executeStatement(
            "UPDATE auth_kit_social_credential SET secret_expires_at = '2027-01-01 00:00:00', secret_expiry_source = 'guessed', last_failure_at = '2026-12-27 09:00:00', last_failure_category = 'cosmic', last_failure_status_class = '401', last_failure_code = 'the secret is xoxb-1', last_success_at = 'not a date' WHERE id = ?",
            [$odd->getId()],
        );

        $reports = $this->reports(new SocialCredentialHealthReporter($this->db->registry, $this->clock, 'admin_social_login_edit'));

        $report = $reports[0];
        self::assertSame('social.custom.' . $odd->getId(), $report->key);
        self::assertNull($report->expiresAt, 'an expiry without a known source is dropped');
        self::assertNull($report->lastSuccessAt);
        self::assertSame(FailureCategory::Other, $report->lastFailureCategory);
        self::assertNull($report->lastFailureStatusClass);
        self::assertNull($report->lastFailureCode);
        self::assertSame(CredentialStatus::Warning, $report->status);
        self::assertNull($report->manageRoute, 'a provider slug the contract refuses as a route parameter drops the route');
        self::assertStringNotContainsString('example.com', (string) json_encode($reports), 'the host-typed label never appears');
    }

    public function testOneQueryNoSecretAndNothingKeptBetweenCalls(): void
    {
        $credential = $this->db->credential('google', secret: 'super-secret-value');
        $reporter   = new SocialCredentialHealthReporter($this->db->registry, $this->clock);
        self::assertInstanceOf(CredentialHealthReporterInterface::class, $reporter);
        self::assertSame('auth-kit', $reporter->kit());

        $this->db->queries = [];
        $first             = $this->reports($reporter);
        /** @var list<string> $queries the reporter's queries (filled by the harness's query log) */
        $queries = $this->db->queries;
        self::assertCount(1, $queries);
        self::assertStringStartsWith('SELECT ', $queries[0]);
        self::assertStringNotContainsString('super-secret-value', (string) json_encode($first));

        $this->outcome($credential, '09:59:00', SocialCredentialOutcome::success());
        $second = $this->reports($reporter);
        self::assertNull($first[0]->lastSuccessAt);
        self::assertNotNull($second[0]->lastSuccessAt, 'every call reads the store again');
        self::assertTrue((new ReflectionClass($reporter))->isReadOnly());
        self::assertTrue((new ReflectionClass(SocialCredentialOutcomeRecorder::class))->isReadOnly());
    }

    public function testAnUnmappedEntityReportsNothing(): void
    {
        self::assertSame([], $this->reports(new SocialCredentialHealthReporter(new SqliteManagerRegistry(['default' => []]))));
    }

    /**
     * @return list<CredentialHealthReport>
     */
    private function reports(SocialCredentialHealthReporter $reporter): array
    {
        return iterator_to_array($reporter->report(), false);
    }

    private function outcome(SocialLoginCredential $credential, string $time, ?SocialCredentialOutcome $outcome): void
    {
        $at = strlen($time) > 8 ? new DateTimeImmutable($time) : CredentialHealthHarness::at($time);
        (new SocialCredentialOutcomeRecorder($this->db->registry, new MockClock($at)))->record($credential, $outcome);
    }
}

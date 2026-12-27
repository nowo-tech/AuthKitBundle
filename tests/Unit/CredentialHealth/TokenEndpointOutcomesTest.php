<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\Tests\Unit\CredentialHealth;

use Nowo\AuthKitBundle\CredentialHealth\SocialCredentialOutcome;
use Nowo\AuthKitBundle\CredentialHealth\TokenEndpointOutcomes;
use Nowo\CredentialHealthContract\FailureCategory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * 2.16.0: the token endpoint answers AuthKit classifies (category, status class, allow-listed code; never the text).
 */
final class TokenEndpointOutcomesTest extends TestCase
{
    /**
     * @return iterable<string, array{int, array<mixed>, FailureCategory, string|null, string|null}>
     */
    public static function answers(): iterable
    {
        $entra = static fn (int $code, string $error = 'invalid_client'): array => ['error' => $error, 'error_description' => 'AADSTS' . $code . ': a message with an app id 00000000-0000-0000-0000-000000000000.', 'error_codes' => [$code]];

        yield 'entra secret expired' => [401, $entra(7000222), FailureCategory::Expired, '4xx', 'AADSTS7000222'];
        yield 'entra app disabled' => [400, $entra(7000112, 'unauthorized_client'), FailureCategory::Revoked, '4xx', 'AADSTS7000112'];
        yield 'entra invalid secret' => [401, $entra(7000215), FailureCategory::Auth, '4xx', 'AADSTS7000215'];
        yield 'entra app not found' => [400, $entra(700016, 'unauthorized_client'), FailureCategory::Other, '4xx', 'AADSTS700016'];
        yield 'entra code in description' => [401, ['error' => 'invalid_client', 'error_description' => 'AADSTS7000222: expired.'], FailureCategory::Expired, '4xx', 'AADSTS7000222'];
        yield 'entra client code over invalid_grant' => [401, $entra(7000215, 'invalid_grant'), FailureCategory::Auth, '4xx', 'AADSTS7000215'];
        yield 'invalid_client' => [400, ['error' => 'invalid_client'], FailureCategory::Auth, '4xx', 'invalid_client'];
        yield 'unauthorized_client' => [400, ['error' => 'unauthorized_client'], FailureCategory::Auth, '4xx', 'unauthorized_client'];
        yield 'bare 401' => [401, [], FailureCategory::Other, '4xx', null];
        yield 'rate limited' => [429, ['error' => 'slow_down'], FailureCategory::Quota, '4xx', null];
        yield 'server error' => [503, [], FailureCategory::Transport, '5xx', null];
        yield 'temporarily unavailable' => [400, ['error' => 'temporarily_unavailable'], FailureCategory::Transport, '4xx', 'temporarily_unavailable'];
        yield 'unknown code on a 401 not kept' => [401, ['error' => 'the secret is hunter2'], FailureCategory::Other, '4xx', null];
        yield 'error_codes not int' => [400, ['error' => 'invalid_client', 'error_codes' => ['x'], 'error_description' => 7], FailureCategory::Auth, '4xx', 'invalid_client'];
    }

    /**
     * @param array<mixed> $data
     */
    #[DataProvider('answers')]
    public function testAnswers(int $status, array $data, FailureCategory $category, ?string $statusClass, ?string $code): void
    {
        $outcome = TokenEndpointOutcomes::failure($status, $data);

        self::assertNotNull($outcome);
        self::assertFalse($outcome->success);
        self::assertSame($category, $outcome->category);
        self::assertSame($statusClass, $outcome->statusClass);
        self::assertSame($code, $outcome->code);
        self::assertSame($category === FailureCategory::Expired || $category === FailureCategory::Revoked, $outcome->isTerminal());
    }

    /**
     * @return iterable<string, array{int, array<mixed>}>
     */
    public static function callerErrors(): iterable
    {
        yield 'invalid_grant (a bad or used code)' => [400, ['error' => 'invalid_grant']];
        yield 'invalid_grant with an Entra user code' => [400, ['error' => 'invalid_grant', 'error_description' => 'AADSTS70008: the code expired.', 'error_codes' => [70008]]];
        yield 'invalid_request (a bad PKCE verifier or redirect URI)' => [400, ['error' => 'invalid_request']];
        yield 'invalid_scope' => [400, ['error' => 'invalid_scope']];
        yield 'invalid_grant on a 401' => [401, ['error' => 'invalid_grant']];
        yield 'GitHub bad_verification_code (200)' => [200, ['error' => 'bad_verification_code', 'error_description' => 'The code passed is incorrect or expired.']];
        yield 'Slack invalid_code (200)' => [200, ['ok' => false, 'error' => 'invalid_code']];
        yield 'an unknown error' => [400, ['error' => 'the secret is hunter2']];
        yield 'an unknown Entra code' => [400, ['error' => 'access_denied', 'error_codes' => [50126]]];
        yield 'no token on 200' => [200, ['token_type' => 'bearer']];
        yield 'not JSON on a 400' => [400, []];
        yield 'impossible status' => [0, []];
    }

    /**
     * @param array<mixed> $data
     */
    #[DataProvider('callerErrors')]
    public function testAnAnswerAboutTheCallersRequestIsNotACredentialOutcome(int $status, array $data): void
    {
        self::assertNull(TokenEndpointOutcomes::failure($status, $data));
    }

    public function testTransportAndSuccess(): void
    {
        $transport = TokenEndpointOutcomes::transport();
        self::assertSame(FailureCategory::Transport, $transport->category);
        self::assertSame('none', $transport->statusClass);
        self::assertNull($transport->code);

        $success = SocialCredentialOutcome::success();
        self::assertTrue($success->success);
        self::assertNull($success->category);
        self::assertFalse($success->isTerminal());
    }

    public function testAFailureDropsAMalformedStatusClassAndAnUnlistedCode(): void
    {
        $outcome = SocialCredentialOutcome::failure(FailureCategory::Auth, '401', 'xoxb-123');

        self::assertNull($outcome->statusClass);
        self::assertNull($outcome->code);
    }
}

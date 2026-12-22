<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\QrLogin;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

use function hash;
use function is_string;
use function mb_substr;
use function preg_match;
use function preg_replace;
use function str_contains;
use function trim;

/**
 * The approximate place of the computer of a QR challenge (2.15.0, {@see ChallengePlaceResolverInterface}): resolved when
 * the challenge is created (the phone's request has another address) and kept in the cache pool until the challenge
 * ends, so no address is stored and the challenge table is unchanged. A lost entry only leaves the line out.
 *
 * Stateless (worker safe).
 */
final readonly class QrLoginChallengePlaces
{
    private const MAX_LENGTH = 80;

    public function __construct(
        private CacheItemPoolInterface $cache,
        private ChallengePlaceResolverInterface $resolver = new NullChallengePlaceResolver(),
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * Resolves and keeps the place of a new challenge. Never fails: a sign-in does not depend on it.
     */
    public function remember(string $challengeId, ?string $ip, int $ttl): void
    {
        if ($ip === null || $ip === '') {
            return;
        }
        try {
            $place = self::clean($this->resolver->place($ip), $ip);
            if ($place !== null) {
                $item = $this->cache->getItem(self::key($challengeId));
                $item->set($place);
                $item->expiresAfter($ttl);
                $this->cache->save($item);
            }
        } catch (Throwable $e) {
            // The class only: a resolver's message may carry the address.
            $this->logger->warning('The place of a QR sign-in could not be resolved.', ['exception_class' => $e::class]);
        }
    }

    public function of(string $challengeId): ?string
    {
        $item  = $this->cache->getItem(self::key($challengeId));
        $place = $item->isHit() ? $item->get() : null;

        return is_string($place) ? $place : null;
    }

    /**
     * One short line without control or direction characters; null for an empty text and for one with an IP address in it.
     */
    private static function clean(?string $place, string $ip): ?string
    {
        $place = trim((string) preg_replace('/[\p{C}\s]+/u', ' ', $place ?? ''));
        if ($place === '' || str_contains($place, $ip) || preg_match('/\d{1,3}(?:[.-]\d{1,3}){3}|::|[0-9a-f]{1,4}:[0-9a-f:]*:/i', $place) === 1) {
            return null;
        }

        return mb_substr($place, 0, self::MAX_LENGTH);
    }

    private static function key(string $challengeId): string
    {
        return 'nowo_auth_kit_qr_place_' . hash('sha256', $challengeId);
    }
}

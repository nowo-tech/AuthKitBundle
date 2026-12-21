<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use DateInterval;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Lock\LockFactory;

use function bin2hex;
use function hash_equals;
use function hash_hmac;
use function is_array;
use function is_int;
use function is_string;
use function max;
use function random_bytes;
use function random_int;
use function sprintf;
use function str_pad;

use const STR_PAD_LEFT;

/**
 * Store of the live phone verification codes (2.12.0): one per account and purpose, bound to the session that asked
 * for it and to the exact number it was sent to.
 *
 * - The code is 6 digits from `random_int()` (CSPRNG). Only an HMAC-SHA256 of it (keyed by `phone_verification.hash_secret`,
 *   salted with a random id per code) is stored, with HMACs of the number and of the session binding: the pool never
 *   holds a code, a number or a session id.
 * - A code is accepted until its TTL ends, for `max_attempts` wrong tries (then it dies), once (single use), and
 *   compared with `hash_equals()`. A new code replaces the live one (one live code per account and purpose); a resend
 *   cooldown applies between two sends.
 * - Every read-modify-write of an account's code runs under a lock (symfony/lock, required): two concurrent checks of
 *   the same code (double submit) verify it once, and parallel wrong guesses never exceed `max_attempts`. Use a
 *   shared pool and lock store when several hosts serve the instance.
 *
 * - 2.15.0: the wrong codes of a QR challenge are also counted per challenge, over every code sent for it and every
 *   account that tries it, under the challenge's own lock (always taken before the account's): parallel submissions and
 *   resends never give more than `max` tries.
 *
 * Stateless service (FrankenPHP worker mode, kernel reset false): every value lives in the pool.
 */
final readonly class PhoneVerificationCodes
{
    /** Digits of a code. */
    public const DIGITS = 6;

    private const KEY_PREFIX = 'nowo_auth_kit_phone_code_';

    private const LOCK_TTL = 10.0;

    private const CHALLENGE_PREFIX = 'nowo_auth_kit_phone_challenge_';

    /** Seconds the wrong codes of a challenge are remembered (a challenge lives 180 seconds at most). */
    private const CHALLENGE_TTL = 3600;

    public function __construct(
        private CacheItemPoolInterface $cache,
        private LockFactory $locks,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Issues a new code for the account and purpose (replacing the live one), unless the resend cooldown runs.
     *
     * @param string $secret HMAC key (`phone_verification.hash_secret`)
     * @param string $subject stable account key (see {@see self::subject()})
     * @param string $number the E.164 number the code is sent to
     * @param string $binding the session (and, for a step-up, challenge) the code is bound to
     * @param int $ttl seconds the code is accepted
     * @param int $maxAttempts wrong codes accepted before it dies
     * @param int $cooldown seconds between two sends
     */
    public function issue(string $secret, string $subject, PhoneVerificationPurpose $purpose, string $number, string $binding, int $ttl, int $maxAttempts, int $cooldown): PhoneVerificationIssue
    {
        $key = $this->key($secret, $subject, $purpose);

        return $this->locked($key, function () use ($secret, $key, $number, $binding, $ttl, $maxAttempts, $cooldown): PhoneVerificationIssue {
            $now  = $this->clock->now()->getTimestamp();
            $item = $this->cache->getItem($key);
            $live = $item->isHit() ? $item->get() : null;
            if (is_array($live) && is_int($live['sent'] ?? null) && $now < $live['sent'] + $cooldown) {
                return new PhoneVerificationIssue(null, null, $live['sent'] + $cooldown - $now);
            }

            $id   = bin2hex(random_bytes(16));
            $code = str_pad((string) random_int(0, 10 ** self::DIGITS - 1), self::DIGITS, '0', STR_PAD_LEFT);
            $this->store($item, [
                'id'       => $id,
                'code'     => $this->mac($secret, 'code', $id . "\0" . $code),
                'number'   => $this->mac($secret, 'number', $number),
                'binding'  => $this->mac($secret, 'binding', $binding),
                'attempts' => 0,
                'max'      => max(1, $maxAttempts),
                'expires'  => $now + $ttl,
                'sent'     => $now,
                'until'    => $now + $cooldown,
            ], $now);

            return new PhoneVerificationIssue($code, $this->clock->now()->add(new DateInterval(sprintf('PT%dS', $ttl))));
        });
    }

    /**
     * Checks a code. A match consumes it; a wrong code counts one attempt (the last one kills it); a code of another
     * session or of a changed number is never accepted.
     *
     * @param array{remaining?: int} $details receives the attempts left after an {@see PhoneVerificationCheck::Invalid} answer
     */
    public function check(string $secret, string $subject, PhoneVerificationPurpose $purpose, string $number, string $binding, string $code, array &$details = []): PhoneVerificationCheck
    {
        $key = $this->key($secret, $subject, $purpose);

        return $this->locked($key, function () use ($secret, $key, $number, $binding, $code, &$details): PhoneVerificationCheck {
            $item = $this->cache->getItem($key);
            $live = $item->isHit() ? $item->get() : null;
            if (!self::isLive($live, $this->clock->now()->getTimestamp()) || !hash_equals($live['binding'], $this->mac($secret, 'binding', $binding))) {
                // Another session's code is left untouched (never counted, never revealed).
                return PhoneVerificationCheck::Missing;
            }
            if (!hash_equals($live['number'], $this->mac($secret, 'number', $number))) {
                $this->kill($item, $live);

                return PhoneVerificationCheck::NumberChanged;
            }

            ++$live['attempts'];
            if (hash_equals($live['code'], $this->mac($secret, 'code', $live['id'] . "\0" . $code))) {
                $this->kill($item, $live);

                return PhoneVerificationCheck::Verified;
            }
            if ($live['attempts'] >= $live['max']) {
                $this->kill($item, $live);

                return PhoneVerificationCheck::Exhausted;
            }
            $this->store($item, $live, $this->clock->now()->getTimestamp());
            $details['remaining'] = $live['max'] - $live['attempts'];

            return PhoneVerificationCheck::Invalid;
        });
    }

    /**
     * 2.15.0: {@see self::check()} for a QR challenge that accepts `$max` wrong codes in all, whatever the number of codes
     * sent for it. The last wrong one, and every later try, answers {@see PhoneVerificationCheck::Exhausted}.
     *
     * @param string $challengeId the challenge the wrong codes are counted for
     * @param int $max wrong codes accepted for the challenge
     * @param array{remaining?: int} $details receives the attempts left after an {@see PhoneVerificationCheck::Invalid} answer
     */
    public function checkForChallenge(string $secret, string $subject, PhoneVerificationPurpose $purpose, string $number, string $binding, string $code, string $challengeId, int $max, array &$details = []): PhoneVerificationCheck
    {
        $key = self::CHALLENGE_PREFIX . $this->mac($secret, 'challenge', $challengeId);

        return $this->locked($key, function () use ($secret, $subject, $purpose, $number, $binding, $code, $key, $max, &$details): PhoneVerificationCheck {
            $item   = $this->cache->getItem($key);
            $stored = $item->isHit() ? $item->get() : null;
            $failed = is_int($stored) ? $stored : 0;
            if ($failed >= $max) {
                return PhoneVerificationCheck::Exhausted;
            }
            $result = $this->check($secret, $subject, $purpose, $number, $binding, $code, $details);
            if ($result !== PhoneVerificationCheck::Invalid && $result !== PhoneVerificationCheck::Exhausted) {
                return $result;
            }
            $item->set(++$failed);
            $item->expiresAfter(self::CHALLENGE_TTL);
            $this->cache->save($item);
            if ($failed >= $max) {
                unset($details['remaining']);

                return PhoneVerificationCheck::Exhausted;
            }
            if ($result === PhoneVerificationCheck::Invalid) {
                $details['remaining'] = min($details['remaining'] ?? $max, $max - $failed);
            }

            return $result;
        });
    }

    /**
     * Seconds left of the resend cooldown of the account and purpose (0: a code may be sent). A read without the lock:
     * {@see self::issue()} still enforces the cooldown under it.
     */
    public function cooldownRemaining(string $secret, string $subject, PhoneVerificationPurpose $purpose, int $cooldown): int
    {
        $item = $this->cache->getItem($this->key($secret, $subject, $purpose));
        $live = $item->isHit() ? $item->get() : null;
        $sent = is_array($live) ? ($live['sent'] ?? null) : null;

        return is_int($sent) ? max(0, $sent + $cooldown - $this->clock->now()->getTimestamp()) : 0;
    }

    /**
     * Whether the account has a live code of this purpose for this session (the page then shows the code field).
     */
    public function hasLive(string $secret, string $subject, PhoneVerificationPurpose $purpose, string $binding): bool
    {
        $item = $this->cache->getItem($this->key($secret, $subject, $purpose));
        $live = $item->isHit() ? $item->get() : null;

        return self::isLive($live, $this->clock->now()->getTimestamp()) && hash_equals($live['binding'], $this->mac($secret, 'binding', $binding));
    }

    /**
     * Kills the account's live code of this purpose and keeps its send time (the cooldown still applies): a code the
     * notifier refused to deliver.
     */
    public function invalidate(string $secret, string $subject, PhoneVerificationPurpose $purpose): void
    {
        $key = $this->key($secret, $subject, $purpose);
        $this->locked($key, function () use ($key): void {
            $item = $this->cache->getItem($key);
            $live = $item->isHit() ? $item->get() : null;
            if (is_array($live)) {
                $this->kill($item, $live);
            }
        });
    }

    /**
     * Drops the account's code of this purpose and its cooldown (number cleared, sign-in approved or denied).
     */
    public function discard(string $secret, string $subject, PhoneVerificationPurpose $purpose): void
    {
        $key = $this->key($secret, $subject, $purpose);
        $this->locked($key, fn (): bool => $this->cache->deleteItem($key));
    }

    /**
     * The stable, non-reversible account key of the codes and limits: an HMAC of the user class and id (or identifier).
     */
    public static function subject(string $secret, string $userClass, string $id): string
    {
        return hash_hmac('sha256', 'subject' . "\0" . $userClass . "\0" . $id, $secret);
    }

    /**
     * A dead code keeps its send time only, until its resend cooldown ends (then the item is gone).
     *
     * @param array<string, mixed> $live
     */
    private function kill(CacheItemInterface $item, array $live): void
    {
        $sent  = is_int($live['sent'] ?? null) ? $live['sent'] : 0;
        $until = is_int($live['until'] ?? null) ? $live['until'] : $sent;
        $this->store($item, ['sent' => $sent, 'until' => $until], $this->clock->now()->getTimestamp());
    }

    /**
     * Saves an item with its deadline (audit ZKN-L-2): the pool does not keep an item's expiry when it is saved again,
     * so every save sets it: the code's end or the cooldown's end, whichever is later. An item past both is deleted.
     *
     * @param array<string, mixed> $payload
     */
    private function store(CacheItemInterface $item, array $payload, int $now): void
    {
        $expires = is_int($payload['expires'] ?? null) ? $payload['expires'] : 0;
        $until   = is_int($payload['until'] ?? null) ? $payload['until'] : 0;
        $left    = max($expires, $until) - $now;
        if ($left <= 0) {
            $this->cache->deleteItem($item->getKey());

            return;
        }
        $item->set($payload);
        $item->expiresAfter($left);
        $this->cache->save($item);
    }

    /**
     * @phpstan-assert-if-true array{id: string, code: string, number: string, binding: string, attempts: int, max: int, expires: int, sent: int} $live
     */
    private static function isLive(mixed $live, int $now): bool
    {
        return is_array($live)
            && is_string($live['id'] ?? null) && is_string($live['code'] ?? null) && is_string($live['number'] ?? null) && is_string($live['binding'] ?? null)
            && is_int($live['attempts'] ?? null) && is_int($live['max'] ?? null) && is_int($live['expires'] ?? null) && is_int($live['sent'] ?? null)
            && $live['expires'] > $now && $live['attempts'] < $live['max'];
    }

    private function key(string $secret, string $subject, PhoneVerificationPurpose $purpose): string
    {
        return self::KEY_PREFIX . $this->mac($secret, 'key', $purpose->value . "\0" . $subject);
    }

    private function mac(string $secret, string $context, string $value): string
    {
        return hash_hmac('sha256', $context . "\0" . $value, $secret);
    }

    /**
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    private function locked(string $key, callable $work): mixed
    {
        $lock = $this->locks->createLock($key, self::LOCK_TTL);
        $lock->acquire(true);
        try {
            return $work();
        } finally {
            $lock->release();
        }
    }
}

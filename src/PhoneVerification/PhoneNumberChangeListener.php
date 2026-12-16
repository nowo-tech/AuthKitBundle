<?php

declare(strict_types=1);

namespace Nowo\AuthKitBundle\PhoneVerification;

use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Nowo\AuthKitBundle\PhoneVerification\Event\PhoneVerificationClearedEvent;
use Nowo\AuthKitBundle\Port\AuthUserRefs;
use Nowo\AuthKitBundle\Profile\ProfileRegistry;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\ResetInterface;

use function array_key_exists;
use function is_array;
use function is_string;

/**
 * Re-verification on a number change (2.12.0): when a flush changes the `qr_login.phone_field` of an account of a
 * profile with `phone_verification.enabled`, its `qr_login.phone_verified_field` is cleared in the same flush, whatever
 * code changed the number (profile form, admin, import) and whatever else the flush sets on it. Both fields must be
 * mapped Doctrine fields of the user entity (property names).
 *
 * Audit ZKN-M-1 / ZKN-L-1: the cleared field is always part of the UPDATE that writes the new number, even when this
 * request's copy of the account already holds null (it may predate a verification another request just wrote), and a
 * value the same flush puts in the verified field is overwritten (a form that binds it cannot carry the flag over to
 * the new number). AuthKit itself writes a verification with a conditional statement on the number the code was sent
 * to ({@see PhoneVerificationRecorder}), never in a number-changing flush. A seed that needs a verified number sets the
 * number first and the verified field in a later flush. DQL / DBAL bulk updates of the number are not seen: such
 * writers call {@see PhoneVerificationManager::clear()} or reset the column themselves.
 *
 * A {@see PhoneVerificationClearedEvent} (reason `number_changed`) per account is dispatched after the flush. The
 * pending list is dropped at the start of every flush and after it, and on `kernel.reset` (worker safe).
 */
final class PhoneNumberChangeListener implements ResetInterface
{
    /** @var list<PhoneVerificationClearedEvent> cleared in the current flush, dispatched after it */
    private array $pending = [];

    public function __construct(
        private readonly ProfileRegistry $profiles,
        private readonly ?EventDispatcherInterface $dispatcher = null,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        // @igor-ignore - Per-flush buffer, emptied at the start and the end of every flush and on kernel.reset.
        $this->pending = [];
        $manager       = $args->getObjectManager();
        $unitOfWork    = $manager->getUnitOfWork();
        foreach ($unitOfWork->getScheduledEntityUpdates() as $entity) {
            foreach ($this->profiles->all() as $profile) {
                if (!$profile->phoneVerificationEnabled() || !$entity instanceof $profile->userClass) {
                    continue;
                }
                $phoneField    = $profile->qrLogin['phone_field'] ?? 'phone';
                $verifiedField = $profile->qrLogin['phone_verified_field'] ?? 'phoneVerifiedAt';
                $changes       = $unitOfWork->getEntityChangeSet($entity);
                if (!is_string($phoneField) || !is_string($verifiedField) || !array_key_exists($phoneField, $changes)) {
                    continue;
                }
                $change = $changes[$phoneField];
                $old    = is_array($change) ? ($change[0] ?? null) : null;
                $new    = is_array($change) ? ($change[1] ?? null) : null;
                if (PhoneNumberMask::normalize(is_string($old) ? $old : null) === PhoneNumberMask::normalize(is_string($new) ? $new : null)) {
                    continue;
                }

                // Whether the account was verified as far as this request knows (the event is for a known clear only):
                // the value before this flush (the original data already holds the flushed values here).
                $original = array_key_exists($verifiedField, $changes) && is_array($changes[$verifiedField])
                    ? ($changes[$verifiedField][0] ?? null)
                    : ($unitOfWork->getOriginalEntityData($entity)[$verifiedField] ?? null);
                $verified = $original !== null;
                // The mapped field is written through the Doctrine metadata (the flushed entity, no setter needed),
                // and always written: the row may hold a verification this request's copy does not show.
                $metadata = $manager->getClassMetadata($entity::class);
                $metadata->setFieldValue($entity, $verifiedField, null);
                $unitOfWork->recomputeSingleEntityChangeSet($metadata, $entity);
                $unitOfWork->propertyChanged($entity, $verifiedField, $original, null);
                if (!$verified) {
                    break;
                }
                $masked = PhoneNumberMask::mask(is_string($new) ? $new : null);
                $this->logger->info('Phone verification cleared: the number changed.', ['profile' => $profile->name, 'to' => $masked]);
                // @igor-ignore - Per-flush buffer (see above).
                $this->pending[] = new PhoneVerificationClearedEvent($profile->name, AuthUserRefs::fromUser($entity), $masked, PhoneVerificationClearedEvent::REASON_NUMBER_CHANGED);

                break;
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        $pending = $this->pending;
        // @igor-ignore - Per-flush buffer (see onFlush()).
        $this->pending = [];
        foreach ($pending as $event) {
            $this->dispatcher?->dispatch($event);
        }
    }

    public function reset(): void
    {
        $this->pending = [];
    }
}

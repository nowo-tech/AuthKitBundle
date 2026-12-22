# Implementation plan: 012 QR approvals

- `QrLoginApproveController`: session check after the approve token, then the attempt limit, then the existing steps.
  `Reauthentication::saveTarget()` keeps the approve address in the session; `Reauthentication::request()` lets the
  sign-in pages show the form to a full session that is too old.
- `QrLoginChallengeManager`: new code format in the existing column (no migration, table prefixes and custom mappings
  unaffected), age on the injected clock, place through `QrLoginChallengePlaces` (cache pool, lifetime of the challenge).
- `PhoneVerificationThrottle`: ordered windows; keys of the QR approvals prefixed, keys of the verification unchanged.
- `PhoneVerificationCodes::checkForChallenge()`: counter of the challenge under its own lock, then the account lock
  (always in that order).
- `QrLoginSmsStepUp`: condition of the request, per-profile locator of mode providers.

Constitution check: stateless services (REQ-RUNTIME-003), framework-free ports (REQ-ARCH-001 rule 3), fail closed,
additive configuration.

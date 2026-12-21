# Feature Specification: full sign-in and code comparison for QR approvals

**Feature Branch**: `012-qr-approval` (`feat/2.15.0-qr-approval`)  
**Status**: Implemented (target v2.15.0, unreleased)  
**Package**: `nowo-tech/auth-kit-bundle`  
**Data**: no schema change (`auth_kit_qr_login_challenge.public_code` holds the new code format)  
**Origin**: host request *QR approval, SMS limits and a run-time SMS mode*, design [`docs/QR-LOGIN.md`](../../docs/QR-LOGIN.md)

---

## Summary

Approving a QR sign-in needs a full sign-in on the phone. The person compares a short code, the time and optionally the
place of the request before approving. SMS send limits stop at the first refusal and are counted apart for phone
verification and QR approvals; wrong codes are counted for the whole sign-in request. A host may decide at run time when
an approval asks for an SMS code. No public signature changes: new constructor arguments and parameters are optional and
last.

## Requirements

- **FR-001** Showing the approve page, asking for a code and approving need `IS_AUTHENTICATED_FULLY`. A remembered
  session goes to the sign-in page and returns; the approve token travels in the session only. A pending second step and
  an impersonated session get 403. Denying needs a signed-in session and the approve token.
- **FR-002** `qr_login.approve_recent_sign_in` (0 = off) limits the age of the sign-in with the same rule as
  `phone_verification.recent_sign_in` (`Security\RecentSignIn`).
- **FR-003** Both pages show the same random code (two groups of three, no look-alikes, unique among stored
  challenges). It is never a credential, never derived from the id or the token, never accepted as input.
- **FR-004** The approve page shows the time of the request and, through `ChallengePlaceResolverInterface`, an
  approximate place. No address is stored or shown; a missing or failing resolver leaves the line out.
- **FR-005** Send limits are asked in the order account, address, number and stop at the first refusal. QR approvals
  have separate counters and optional `rate_limit.step_up_*` limits.
- **FR-006** `sms_step_up.max_attempts` wrong codes deny the challenge, over every code sent for it, also under parallel
  submissions.
- **FR-007** `approve_rate_limit` counts submissions, not page views nor wrong approve tokens: the id alone never blocks
  the person with the token.
- **FR-008** `sms_step_up.mode_provider` answers `always`, `untrusted_device`, `never` or `null` (configuration) on every
  request; an unknown answer or an exception means `always`.
- **FR-009** Overridden templates keep working; new variables are documented; the texts exist in the seven locales.
- **FR-010** With MFA, `IS_AUTHENTICATED_FULLY` and `IS_AUTHENTICATED_REMEMBERED` refuse a pending second step on every
  route; `IS_AUTHENTICATED` stays true; a host decorator of the trust resolver keeps its rules for other tokens.
- **FR-011** A QR sign-in is not a recent sign-in. "Sign in again" opens the sign-in form for a signed-in session, and the
  password reset is reachable from there.
- **FR-012** The approve token works only at the address of the profile that created the challenge.

## Success criteria

- **SC-001** Kernel tests cover the three requests for remembered, pending and impersonated sessions: nothing is sent or
  approved.
- **SC-002** One wrong code, a new code and two more wrong codes deny a challenge with `max_attempts: 3`.
- **SC-003** Four parallel processes never pass a send limit or the maximum of a challenge.
- **SC-004** Without the new options nothing changes but FR-001, FR-003 to FR-007 and FR-010 to FR-012.

# Public Course Share Links — Design

## Goal

Allow an administrator to grant anonymous, read-only access to a private course through an unguessable, revocable link. The ordinary course routes remain authenticated.

## Chosen approach

Use a persistent, cryptographically random course share token. A course is private unless its public-share setting is enabled and its token is presented in a public route.

## Data model and migration

Add these fields to `courses`:

- `public_access_enabled`: integer/boolean, non-null, default `0`.
- `public_access_token`: nullable, unique string storing a 64-character hexadecimal token.

Schema setup must define the fields for new installations. The migration/bootstrap path must also add the fields for existing SQLite, MySQL, and PostgreSQL installations without removing course data. A unique index protects token uniqueness.

Tokens are generated with `random_bytes(32)` and hex encoded. Enabling public access creates a token if one does not exist. Rotating access always creates a new token. Disabling access prevents token use immediately; the token may be retained until the next rotation but is never accepted while access is disabled.

## Public routes and authorization

Public URLs use `/share/{token}` as their base. Course and activity routes retain the token in their path, for example `/share/{token}/activity/{id}/view`.

Every public handler must:

1. Resolve a course only where `public_access_enabled = 1` and the supplied token exactly matches the stored token.
2. Return a generic 404 for an invalid, disabled, or rotated token.
3. Resolve an activity only after confirming that its `course_id` matches the token’s course.

The normal authenticated course and activity routes are unchanged and continue to require login. Direct authenticated activity, SCORM, IMS CP, H5P, and LTI endpoints do not become public merely because a course has a share link.

## Guest course experience

Public routes render the complete course structure available to an anonymous visitor. Public activity links stay within the share route so the authorization boundary is preserved.

Guest access is read-only:

- No completion, grade, quiz attempt, SCORM track, or H5P xAPI record is created.
- Guest pages do not call authenticated tracking APIs.
- LTI launches remain unavailable to guests because a secure LTI launch requires an authenticated learner identity; the guest page explains that sign-in is required.

Existing access conditions still apply. Date conditions are evaluated normally. Cohort, profile, completion, and grade conditions cannot be met by an anonymous visitor and therefore remain restricted or hidden according to each condition’s visibility setting. A dedicated anonymous-access evaluation path must enforce these rules rather than treating a missing user as unrestricted.

## Administration

The existing course editor gains a public-sharing section that preserves the current admin styling:

- An unchecked-by-default “Enable public share link” control.
- When enabled, a read-only share URL with a Copy button.
- A Rotate link button with a confirmation prompt.
- A Disable link action with a confirmation prompt.

The course table shows a concise state indicator: `Private` or `Link enabled`. Link URLs are generated from the current host/scheme at render time, not persisted as environment-specific values.

Only authenticated administrators may read or modify sharing state. All state-changing API requests retain CSRF protection.

## Errors and safety

- Invalid, inactive, rotated, or mismatched links produce 404 without disclosing whether a course exists.
- A token can never authorize an activity from another course.
- Disabling a link takes effect immediately; rotating invalidates all prior copies.
- User-specific access conditions never accidentally pass for a guest.

## Tests

Automated coverage will demonstrate:

1. New courses are private by default.
2. Enabling sharing creates a strong token and public resolution accepts it.
3. Disabled, invalid, and rotated tokens are rejected.
4. A token cannot open another course’s activity.
5. Anonymous availability evaluates date rules and denies user-specific conditions.
6. Guest activity access does not invoke completion or tracking writes.
7. Admin endpoints continue to require admin authentication and CSRF validation.

## Scope

This feature adds link-based guest viewing only. It does not add self-enrolment, user provisioning, public course discovery, password-protected links, analytics, or anonymous learner tracking.

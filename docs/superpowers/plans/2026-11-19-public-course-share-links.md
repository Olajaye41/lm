# Public Course Share Links Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let an administrator securely share a private course through a revocable anonymous, read-only link.

**Architecture:** Store an opt-in flag and a random token on each course, validate that pair on every `/share/{token}` route, and render guest-specific course/activity views that never write tracking data. Extend the existing availability tree with an explicit guest evaluator so date restrictions still work while account-dependent restrictions remain unavailable.

**Tech Stack:** PHP 8.2+, PDO (SQLite/MySQL/PostgreSQL), existing custom router, Bootstrap 5, Font Awesome, PHP assertion test runner.

## Global Constraints

- Existing authenticated routes stay authenticated; a public token never authorizes their existing URL forms.
- Tokens use `bin2hex(random_bytes(32))`; do not use course IDs or deterministic values.
- Invalid, disabled, rotated, or cross-course token usage returns 404 without disclosing course state.
- Guest access is content-only: it creates no completion, grade, quiz, SCORM, or H5P records.
- Date restrictions are evaluated for guests; cohort, profile, completion, and grade restrictions fail for guests.
- LTI launches require sign-in and must not synthesize a learner identity.
- Preserve the existing admin visual language; do not redesign the UI.
- This checkout has no Git repository, so do not run commit commands.

---

## File structure

| File | Responsibility |
| --- | --- |
| `src/Migrations/Schema.php` | Defines public-share columns and idempotently upgrades existing databases. |
| `src/Models/Course.php` | Exposes share fields and token-scoped course lookup. |
| `src/Availability/AvailabilityTree.php` | Evaluates restrictions for an anonymous visitor without treating them as unrestricted. |
| `src/Hierarchy/CourseTreeBuilder.php` | Requests the guest availability evaluator when rendering a public course. |
| `src/CourseFormats/*.php` | Passes the explicit guest-rendering flag through every existing course format. |
| `src/Controllers/PublicCourseController.php` | Validates share tokens and renders public course/activity endpoints. |
| `public/index.php` | Registers token-bearing public routes before dispatch. |
| `views/public_course.php` | Shows course content with guest-safe navigation and no progress controls. |
| `views/public_activity_view.php` | Shows supported activity content without tracking or authenticated API calls. |
| `views/public_h5p_player.php`, `views/public_scorm_player.php`, `views/public_imscp_viewer.php` | Renders interactive public content without persistence or authenticated endpoints. |
| `src/Controllers/AdminController.php` | Persists enabled state and handles token rotation. |
| `views/admin.php` | Adds the public-link course controls and admin-only copy/rotate/disable actions. |
| `tests/public_course_share_test.php` | Regression coverage for token and guest-restriction behavior. |
| `tests/verify.php` | Runs the new test file as part of the existing verification command. |

### Task 1: Add test harness, share state, and safe schema upgrade

**Files:**

- Create: `tests/public_course_share_test.php`
- Modify: `src/Migrations/Schema.php`
- Modify: `src/Models/Course.php`
- Modify: `tests/verify.php`

**Interfaces:**

- Produces `Course::findByPublicAccessToken(string $token): ?Course`.
- Produces `Course::createPublicAccessToken(): string`.
- Produces `Course::$public_access_enabled` and `Course::$public_access_token`.

- [ ] **Step 1: Write the failing test**

Create `tests/public_course_share_test.php` using an in-memory PDO connection set through `Database::setInstance($pdo)`. Create tables, insert one course, and assert the following desired API:

```php
$course = Course::find(1);
assert($course->public_access_enabled === 0);
assert($course->public_access_token === null);

$token = Course::createPublicAccessToken();
assert(preg_match('/^[a-f0-9]{64}$/', $token) === 1);
assert($token !== Course::createPublicAccessToken());

$pdo->prepare('UPDATE courses SET public_access_enabled = 1, public_access_token = ? WHERE id = 1')
    ->execute([$token]);
assert(Course::findByPublicAccessToken($token)?->id === 1);

$pdo->prepare('UPDATE courses SET public_access_enabled = 0 WHERE id = 1')->execute();
assert(Course::findByPublicAccessToken($token) === null);
```

At the bottom of `tests/verify.php`, require the new file after the existing verification assertions.

- [ ] **Step 2: Run the test to verify it fails**

Run: `php tests/public_course_share_test.php`

Expected: failure because the schema lacks `public_access_enabled` and `Course::createPublicAccessToken()` does not exist.

- [ ] **Step 3: Write the minimal schema and model implementation**

In the `courses` table definition, add:

```sql
public_access_enabled INT NOT NULL DEFAULT 0,
public_access_token VARCHAR(64) DEFAULT NULL,
UNIQUE (public_access_token),
```

After `CREATE TABLE IF NOT EXISTS`, add a `Schema::ensureCoursePublicAccessColumns(PDO $db, string $driver): void` helper. It must inspect existing columns with `PRAGMA table_info(courses)` for SQLite, `information_schema.columns` for PostgreSQL, and `information_schema.columns` scoped to `DATABASE()` for MySQL; add only missing columns with the matching `ALTER TABLE`; then create the unique token index only if it does not already exist. Call it from `createTables()` after the schema SQL.

Extend `Course` as follows:

```php
public int $public_access_enabled;
public ?string $public_access_token;

// in __construct
$this->public_access_enabled = (int)($data['public_access_enabled'] ?? 0);
$this->public_access_token = $data['public_access_token'] ?: null;

public static function createPublicAccessToken(): string
{
    return bin2hex(random_bytes(32));
}

public static function findByPublicAccessToken(string $token): ?self
{
    $db = Database::getConnection();
    $stmt = $db->prepare(
        'SELECT * FROM courses WHERE public_access_enabled = 1 AND public_access_token = ? LIMIT 1'
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    return $row ? new self($row) : null;
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `php tests/public_course_share_test.php`

Expected: PASS, including disabled-token rejection and two distinct 64-character token values.

- [ ] **Step 5: Run the full existing verification suite**

Run: `php tests/verify.php`

Expected: all existing checks plus the public-share checks pass.

### Task 2: Enforce guest availability and prevent cross-course activity access

**Files:**

- Modify: `tests/public_course_share_test.php`
- Modify: `src/Availability/AvailabilityTree.php`
- Modify: `src/Hierarchy/CourseTreeBuilder.php`
- Modify: `src/CourseFormats/CourseFormatInterface.php`
- Modify: `src/CourseFormats/TopicsFormat.php`
- Modify: `src/CourseFormats/WeeksFormat.php`
- Modify: `src/CourseFormats/SocialFormat.php`
- Modify: `src/CourseFormats/SingleActivityFormat.php`
- Modify: `src/Models/Activity.php`

**Interfaces:**

- Consumes `Course::findByPublicAccessToken()` from Task 1.
- Produces `AvailabilityTree::evaluateForGuest(): AvailabilityResult`.
- Produces `Activity::findInCourse(int $activityId, int $courseId): ?Activity`.
- Extends `CourseTreeBuilder::buildTree()` with a `bool $guestAccess = false` parameter.
- Extends `CourseFormatInterface::formatCourse()` and all format implementations with a `bool $guestAccess = false` parameter.

- [ ] **Step 1: Write failing guest-restriction tests**

Append tests that build availability JSON and assert the public behavior:

```php
$future = time() + 3600;
assert(AvailabilityTree::fromJson(json_encode([
    'op' => '&', 'c' => [['type' => 'date', 'd' => '>=', 't' => $future], 'showc' => [true],
]))->evaluateForGuest()->isAvailable === false);

assert(AvailabilityTree::fromJson(json_encode([
    'op' => '&', 'c' => [['type' => 'cohort', 'id' => 1]], 'showc' => [true],
]))->evaluateForGuest()->isAvailable === false);
```

Insert a second course and an activity in that course. Assert `Activity::findInCourse($otherActivityId, 1) === null`.

- [ ] **Step 2: Run the test to verify it fails**

Run: `php tests/public_course_share_test.php`

Expected: failure because `evaluateForGuest()` and `findInCourse()` do not exist.

- [ ] **Step 3: Implement the guest evaluator and scoped activity lookup**

Add a guest evaluator to `AvailabilityTree` that recursively applies the stored boolean operator and visibility flags. Date conditions use the existing timestamp logic; any `ConditionInterface` other than `DateCondition` returns `false` and uses its generic restriction description. Do not construct a fake `User` and do not read/write `course_completions`.

Add this lookup to `Activity`:

```php
public static function findInCourse(int $id, int $courseId): ?self
{
    $db = Database::getConnection();
    $stmt = $db->prepare('SELECT * FROM course_modules WHERE id = ? AND course_id = ? LIMIT 1');
    $stmt->execute([$id, $courseId]);
    $row = $stmt->fetch();
    return $row ? new self($row) : null;
}
```

Extend `CourseTreeBuilder::buildTree(Course $course, ?User $user = null, ?int $focusedSectionNum = null, bool $guestAccess = false)` and its recursive helper to use `evaluateForGuest()` whenever `$guestAccess` is true. Keep authenticated behavior unchanged. For guests, set completion counts and status to zero without calling `Completion`.

Change the shared format method signature to `formatCourse(Course $course, ?User $user = null, bool $guestAccess = false): array` in the interface and all four implementations. Each format passes `$guestAccess` as the fourth argument to `CourseTreeBuilder::buildTree()`; the existing authenticated calls retain their current behavior because the default is `false`.

- [ ] **Step 4: Run the focused test to verify it passes**

Run: `php tests/public_course_share_test.php`

Expected: PASS; future dates, cohort rules, completion rules, grade rules, and profile rules are unavailable to guests while passed date rules remain available.

- [ ] **Step 5: Run the complete verification suite**

Run: `php tests/verify.php`

Expected: PASS with no change to authenticated course-format output.

### Task 3: Add token-protected guest course and activity routes

**Files:**

- Create: `src/Controllers/PublicCourseController.php`
- Create: `views/public_course.php`
- Create: `views/public_activity_view.php`
- Create: `views/public_h5p_player.php`
- Create: `views/public_scorm_player.php`
- Create: `views/public_imscp_viewer.php`
- Modify: `public/index.php`
- Modify: `tests/public_course_share_test.php`

**Interfaces:**

- Consumes `Course::findByPublicAccessToken()`, `Activity::findInCourse()`, and the guest course tree from Tasks 1–2.
- Produces GET `/share/{token}`, `/share/{token}/activity/{id}/view`, `/share/{token}/h5p/{id}/view`, `/share/{token}/scorm/{id}/player`, and `/share/{token}/imscp/{id}/viewer`.

- [ ] **Step 1: Write failing route/controller tests**

Add controller-level assertions using output buffering for a valid token. Verify the valid course response contains its full name, an invalid token emits HTTP 404, and a valid token plus another course’s activity emits HTTP 404. Add a test fixture with a `page` activity and assert the rendered guest page contains its content but no `toggleActivityCompletion` or `/api/activity/quiz/submit` string.

- [ ] **Step 2: Run the test to verify it fails**

Run: `php tests/public_course_share_test.php`

Expected: failure because `PublicCourseController` and the `/share/` routes are absent.

- [ ] **Step 3: Implement the public controller and templates**

`PublicCourseController` must have a private resolver:

```php
private function resolveCourse(array $params): Course
{
    $course = Course::findByPublicAccessToken((string)($params['token'] ?? ''));
    if (!$course) {
        http_response_code(404);
        echo 'Not found.';
        exit;
    }
    return $course;
}
```

`index()` resolves the course, selects the existing course-format class, calls `formatCourse($course, null, true)` after adding an explicit guest flag to the format interface/classes, and requires `views/public_course.php`.

`viewActivity()` resolves the course first, calls `Activity::findInCourse()`, and returns the same generic 404 on failure. It renders `views/public_activity_view.php` with `$publicShareToken`.

Add `viewH5p()`, `viewScorm()`, and `viewImsCp()` methods with the same resolver and scoped activity lookup. Each confirms the requested module type before rendering the matching public template. The H5P method loads `ContentItem` by the activity's `content_id` and calls `H5PPlayer::buildPlayerPayload($item, null, $activity)`; set a `guestMode` variable so the template never invokes its supplied xAPI endpoint. The SCORM method supplies an empty `$tracks` array and the IMS CP method uses `ImsCpEngine::getPackageStructure($activity)` without invoking `CompletionManager`.

Register the routes in `public/index.php`:

```php
$router->get('/share/{token}', [PublicCourseController::class, 'index']);
$router->get('/share/{token}/activity/{id}/view', [PublicCourseController::class, 'viewActivity']);
$router->get('/share/{token}/h5p/{id}/view', [PublicCourseController::class, 'viewH5p']);
$router->get('/share/{token}/scorm/{id}/player', [PublicCourseController::class, 'viewScorm']);
$router->get('/share/{token}/imscp/{id}/viewer', [PublicCourseController::class, 'viewImsCp']);
```

The guest templates may reuse escaped content and presentation from the existing views, but must use only `/share/{token}/...` activity links, display a clear “Guest access — progress is not saved” notice, omit completion progress and buttons, omit authenticated navigation, and never call an authenticated API. Public H5P, SCORM, and IMS CP templates keep their interactive/read-only content but replace persistence with local feedback. Render LTI as a sign-in-required notice because a secure LTI launch needs an authenticated learner identity.

- [ ] **Step 4: Run the route/controller test to verify it passes**

Run: `php tests/public_course_share_test.php`

Expected: valid token renders only its course; invalid and cross-course URLs result in 404; public H5P, SCORM, and IMS CP routes render only matching module types; guest output exposes no write-tracking UI or URL.

- [ ] **Step 5: Run all tests and perform a local smoke test**

Run: `php tests/verify.php`

Expected: PASS.

Start the local PHP server using the project’s configured document root, enable a share link in the next task, and confirm the token URL works in a logged-out browser session.

### Task 4: Add secure admin link controls and APIs

**Files:**

- Modify: `src/Controllers/AdminController.php`
- Modify: `public/index.php`
- Modify: `views/admin.php`
- Modify: `tests/public_course_share_test.php`

**Interfaces:**

- Consumes `Course::createPublicAccessToken()` and public-share columns from Task 1.
- Produces POST `/api/admin/courses/public-access` accepting `{id, action, _csrf}` where action is `enable`, `disable`, or `rotate`.

- [ ] **Step 1: Write failing admin-action tests**

Add tests for the intended state transitions against a course fixture:

```php
// enable: enabled=1 and a 64-character token exists
// rotate: enabled stays 1 and the token changes
// disable: enabled=0 and findByPublicAccessToken(oldToken) returns null
```

Also test that an unsupported action is rejected with a 400 response and that a token generated by rotating course 1 cannot resolve course 2.

- [ ] **Step 2: Run the test to verify it fails**

Run: `php tests/public_course_share_test.php`

Expected: failure because the public-access action endpoint and transition logic do not exist.

- [ ] **Step 3: Implement CSRF-protected admin actions**

Add `AdminController::setCoursePublicAccess()` that calls `requireAdmin()` and `verifyCsrf()`, decodes JSON input, validates a positive course ID and one of the three literal actions, and loads the course. Use one prepared update per action:

```php
// enable
UPDATE courses SET public_access_enabled = 1,
    public_access_token = COALESCE(public_access_token, ?) WHERE id = ?

// rotate
UPDATE courses SET public_access_enabled = 1, public_access_token = ? WHERE id = ?

// disable
UPDATE courses SET public_access_enabled = 0 WHERE id = ?
```

Generate the `?` value using `Course::createPublicAccessToken()`. After each update, return the fresh database row through the existing admin course JSON response shape. Register:

```php
$router->post('/api/admin/courses/public-access', [AdminController::class, 'setCoursePublicAccess']);
```

In `views/admin.php`, add a Public access column in the course table. Add a public-sharing group to the course modal with a checkbox, read-only URL field, Copy, Rotate, and Disable buttons. Build the URL client-side as ``${window.location.origin}/share/${token}``; never persist it. Each action calls the endpoint with `getCsrfHeader()`, prompts with `window.confirm()` before rotation/disable, reloads admin data, and shows the existing toast. Keep token values within the authenticated admin payload only.

- [ ] **Step 4: Run tests to verify the actions pass**

Run: `php tests/public_course_share_test.php`

Expected: PASS for enable, rotate, disable, invalid action rejection, and old-token invalidation.

- [ ] **Step 5: Run full verification and manual admin smoke test**

Run: `php tests/verify.php`

Expected: PASS.

In an administrator browser session: enable a link, copy it, open it logged out, rotate it and verify the old link becomes 404, then disable it and verify the new link becomes 404.

### Task 5: Verify no guest-side state changes and document limitations

**Files:**

- Modify: `tests/public_course_share_test.php`
- Modify: `README.md`

**Interfaces:**

- Consumes all public routes and views from Tasks 1–4.
- Produces documented behavior for public guest access.

- [ ] **Step 1: Write failing non-tracking tests**

Add a before/after count assertion around guest course and page-activity rendering:

```php
$before = (int)$pdo->query('SELECT COUNT(*) FROM course_completions')->fetchColumn();
// render guest course and a guest page activity
$after = (int)$pdo->query('SELECT COUNT(*) FROM course_completions')->fetchColumn();
assert($after === $before);
```

Also assert every public activity and player markup does not reference `/api/activity/complete`, `/api/activity/quiz/submit`, `/api/scorm/commit`, or `/api/h5p/xapi`.

- [ ] **Step 2: Run the test to verify it fails**

Run: `php tests/public_course_share_test.php`

Expected: failure until guest templates omit all tracking behaviors.

- [ ] **Step 3: Make the minimal guest-template fixes and add documentation**

Remove any tracking scripts, completion widgets, and authenticated player links from the guest templates. In `README.md`, add a short “Public course share links” section covering enabling, copying, rotating, disabling, anonymous restriction behavior, read-only status, and the LTI/sign-in limitation.

- [ ] **Step 4: Run focused and full verification**

Run: `php tests/public_course_share_test.php`

Expected: PASS.

Run: `php tests/verify.php`

Expected: PASS with no PHP warnings or notices.

- [ ] **Step 5: Final browser verification**

At 375px, 768px, and 1280px, open a valid shared course while logged out. Verify the share notice, available items, restricted-item behavior, guest activity links, 404 behavior after rotation/disable, and the absence of progress or sign-out controls.

## Self-review

- Spec coverage: Tasks 1–5 cover schema upgrade, secure enable/rotate/disable lifecycle, route authorization, cross-course protection, guest restrictions, no tracking, admin controls, tests, and documentation.
- Unresolved-marker scan: no unresolved implementation markers or deferred steps are present.
- Type consistency: public token lookup is `Course::findByPublicAccessToken`, activity lookup is `Activity::findInCourse`, and the guest availability API is `AvailabilityTree::evaluateForGuest` throughout.

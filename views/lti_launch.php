<?php
require __DIR__ . '/layout/header.php';
/** @var array $launchData */
/** @var App\Models\Activity $activity */
/** @var App\Models\User $user */
/** @var App\Models\Course $course */

$isAdmin = \App\Auth::isAdmin();
?>

<div class="activity-page-header">
    <div class="breadcrumb">
        <a href="/?course_id=<?= $course->id ?>">← Back to Course</a>
    </div>
    <div class="header-main">
        <span class="activity-type-badge">External Tool</span>
        <h1><?= htmlspecialchars($activity->name) ?></h1>
    </div>
    <p class="activity-description">
        This activity runs in a secure external tool. Your progress is sent back to the course automatically.
    </p>
</div>

<div class="lti-launch-wrapper">
    <div class="lti-launch-card">
        <p>Click the button below to open the tool. It will load in the frame beneath.</p>
        <form method="POST" action="/lti/tool-emulator" target="lti_frame" id="lti-launch-form">
            <input type="hidden" name="id_token" value="<?= htmlspecialchars($launchData['id_token']) ?>">
            <input type="hidden" name="state" value="<?= htmlspecialchars($launchData['state']) ?>">
            <button type="submit" class="btn btn-primary btn-lg">
                Launch Tool
            </button>
        </form>
    </div>

    <iframe name="lti_frame" class="lti-frame-container" src="about:blank"></iframe>
</div>

<?php if ($isAdmin): ?>
<!-- Admin: LTI technical details -->
<details class="lti-admin-details mt-4">
    <summary class="text-muted small">LTI 1.3 Technical Details (admin only)</summary>
    <div class="p-3 bg-light rounded-3 border mt-2">
        <h6 class="fw-semibold">id_token (RS256 JWT)</h6>
        <pre class="small text-break"><?= htmlspecialchars($launchData['id_token']) ?></pre>

        <h6 class="fw-semibold mt-3">Decoded Claims</h6>
        <pre class="small"><?= htmlspecialchars(json_encode($launchData['payload_claims'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre>

        <div class="d-flex gap-2 mt-3">
            <a href="/lti/jwks" target="_blank" class="btn btn-sm btn-outline-secondary">JWKS Endpoint</a>
            <a href="/api/lti/nrps/courses/<?= $course->id ?>/memberships" target="_blank" class="btn btn-sm btn-outline-secondary">Course Roster (NRPS)</a>
        </div>
    </div>
</details>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>

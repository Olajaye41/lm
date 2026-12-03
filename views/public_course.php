<?php
/** @var App\Models\Course $currentCourse */
/** @var array $courseData */
/** @var string $publicShareToken */

$renderPublicSections = function (array $sections, string $token) use (&$renderPublicSections): void {
    foreach ($sections as $node) {
        if ($node['hidden']) {
            continue;
        }
        $section = $node['section'];
        ?>
        <section class="card mb-3" id="section-<?= (int)$section->id ?>">
            <div class="card-body">
                <h2 class="h4"><?= htmlspecialchars($section->name) ?></h2>
                <?php if ($section->summary): ?><p><?= htmlspecialchars($section->summary) ?></p><?php endif; ?>
                <?php if (!$node['availability']->isAvailable): ?>
                    <div class="alert alert-warning mb-3">This section is restricted for guest visitors.</div>
                <?php else: ?>
                <?php foreach ($node['modules'] as $module):
                    if ($module['hidden']) { continue; }
                    $activity = $module['activity'];
                    $href = match ($activity->modname) {
                        'h5pactivity' => "/share/{$token}/h5p/{$activity->id}/view",
                        'scorm' => "/share/{$token}/scorm/{$activity->id}/player",
                        'imscp' => "/share/{$token}/imscp/{$activity->id}/viewer",
                        default => "/share/{$token}/activity/{$activity->id}/view",
                    };
                ?>
                    <article class="border-top pt-3 mt-3">
                        <h3 class="h5"><?= htmlspecialchars($activity->name) ?></h3>
                        <?php if ($activity->intro): ?><p class="text-muted"><?= htmlspecialchars($activity->intro) ?></p><?php endif; ?>
                        <?php if (!$module['availability']->isAvailable): ?>
                            <p class="text-warning mb-0">Restricted for guest visitors.</p>
                        <?php elseif ($activity->modname === 'lti'): ?>
                            <p class="text-muted mb-0">This external tool requires sign-in.</p>
                        <?php else: ?>
                            <a class="btn btn-outline-primary btn-sm" href="<?= htmlspecialchars($href) ?>">Open activity</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
                <?php $renderPublicSections($node['subsections'], $token); ?>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#063321">
    <title><?= htmlspecialchars($currentCourse->fullname) ?> | Mane LMS</title>
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
    <link rel="icon" type="image/png" sizes="512x512" href="/assets/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/apple-touch-icon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/moodle-boost.css">
    <link rel="stylesheet" href="/css/mane-brand.css">
</head>
<body>
    <main class="container py-4 py-md-5" style="max-width: 960px">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="mane-public-brand">
                <img src="/assets/unstoppable-mane-logo.png" alt="Unstoppable Mane" class="mane-brand-logo">
                <span>Mane LMS</span>
            </span>
        </div>
        <div class="alert alert-info">Guest access — progress is not saved.</div>
        <header class="mb-4">
            <p class="text-uppercase text-muted small mb-1"><?= htmlspecialchars($currentCourse->shortname) ?></p>
            <h1><?= htmlspecialchars($currentCourse->fullname) ?></h1>
            <?php if ($currentCourse->summary): ?><p class="lead"><?= htmlspecialchars($currentCourse->summary) ?></p><?php endif; ?>
        </header>
        <?php $renderPublicSections($courseData['sections'], $publicShareToken); ?>
    </main>
</body>
</html>

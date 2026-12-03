<?php
/** @var App\Models\Course $currentCourse */
/** @var App\Models\Activity $activity */
/** @var array $package */
/** @var string $publicShareToken */
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#063321"><title><?= htmlspecialchars($activity->name) ?> | Mane LMS</title><link rel="icon" type="image/svg+xml" href="/assets/favicon.svg"><link rel="icon" type="image/png" sizes="512x512" href="/assets/favicon.png"><link rel="apple-touch-icon" sizes="180x180" href="/assets/apple-touch-icon.png"><link rel="shortcut icon" href="/favicon.ico"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="/css/moodle-boost.css"><link rel="stylesheet" href="/css/mane-brand.css"></head>
<body><main class="container py-4" style="max-width:960px"><div class="d-flex align-items-center justify-content-between mb-3"><a class="mane-public-brand" href="/share/<?= htmlspecialchars($publicShareToken) ?>"><img src="/assets/unstoppable-mane-logo.png" alt="Unstoppable Mane" class="mane-brand-logo"><span>Mane LMS</span></a><a href="/share/<?= htmlspecialchars($publicShareToken) ?>">← Back to course</a></div><div class="alert alert-info">Guest access — progress is not saved.</div><h1 class="h3"><?= htmlspecialchars($package['title'] ?? $activity->name) ?></h1>
<?php foreach (($package['items'] ?? []) as $item): ?><section class="card card-body mb-3"><h2 class="h5"><?= htmlspecialchars($item['title'] ?? '') ?></h2><?= \App\Security\PublicHtmlSanitizer::sanitize($item['content'] ?? '') ?></section><?php endforeach; ?>
</main></body></html>

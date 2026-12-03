<?php
/** @var App\Models\Course $currentCourse */
/** @var App\Models\Activity $activity */
/** @var array $package */
/** @var string $publicShareToken */
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= htmlspecialchars($activity->name) ?> | Mane LMS</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><main class="container py-4" style="max-width:960px"><p><a href="/share/<?= htmlspecialchars($publicShareToken) ?>">← Back to course</a></p><div class="alert alert-info">Guest access — progress is not saved.</div><h1 class="h3"><?= htmlspecialchars($package['title'] ?? $activity->name) ?></h1>
<?php foreach (($package['items'] ?? []) as $item): ?><section class="card card-body mb-3"><h2 class="h5"><?= htmlspecialchars($item['title'] ?? '') ?></h2><?= \App\Security\PublicHtmlSanitizer::sanitize($item['content'] ?? '') ?></section><?php endforeach; ?>
</main></body></html>

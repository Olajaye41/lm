<?php
/** @var App\Models\Course $currentCourse */
/** @var App\Models\Activity $activity */
/** @var string $publicShareToken */
$questions = $activity->extra_data['questions'] ?? [];
$nonce = \App\Middleware\SecurityHeadersMiddleware::getNonce();
$publicContent = \App\Security\PublicHtmlSanitizer::sanitize($activity->extra_data['content'] ?? '');
$resourceUrl = (string)($activity->extra_data['url'] ?? '');
$resourceScheme = strtolower((string)parse_url($resourceUrl, PHP_URL_SCHEME));
$safeResourceUrl = str_starts_with($resourceUrl, '/') || in_array($resourceScheme, ['http', 'https'], true) ? $resourceUrl : '';
$youtubeUrl = (string)($activity->extra_data['youtube_url'] ?? '');
$youtubeHost = strtolower((string)parse_url($youtubeUrl, PHP_URL_HOST));
$safeYoutubeUrl = str_starts_with($youtubeUrl, 'https://') && in_array($youtubeHost, ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com'], true) ? $youtubeUrl : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#063321">
    <title><?= htmlspecialchars($activity->name) ?> | Mane LMS</title>
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
    <link rel="icon" type="image/png" sizes="512x512" href="/assets/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/apple-touch-icon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/moodle-boost.css">
    <link rel="stylesheet" href="/css/mane-brand.css">
</head>
<body>
    <main class="container py-4" style="max-width: 960px">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <a class="mane-public-brand" href="/share/<?= htmlspecialchars($publicShareToken) ?>">
                <img src="/assets/unstoppable-mane-logo.png" alt="Unstoppable Mane" class="mane-brand-logo">
                <span>Mane LMS</span>
            </a>
            <a href="/share/<?= htmlspecialchars($publicShareToken) ?>">← Back to <?= htmlspecialchars($currentCourse->shortname) ?></a>
        </div>
        <div class="alert alert-info">Guest access — progress and answers are not saved.</div>
        <h1><?= htmlspecialchars($activity->name) ?></h1>
        <?php if ($activity->intro): ?><p class="lead"><?= htmlspecialchars($activity->intro) ?></p><?php endif; ?>
        <?php if ($activity->modname === 'page' || ($activity->modname === 'resource' && !empty($activity->extra_data['content']))): ?>
            <div class="card card-body"><?= $publicContent ?></div>
        <?php elseif (($activity->modname === 'url' || $activity->modname === 'resource') && $safeYoutubeUrl !== ''): ?>
            <div class="ratio ratio-16x9"><iframe src="<?= htmlspecialchars($safeYoutubeUrl) ?>" title="<?= htmlspecialchars($activity->name) ?>" allowfullscreen></iframe></div>
        <?php elseif ($activity->modname === 'resource' && $safeResourceUrl !== ''): ?>
            <a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="<?= htmlspecialchars($safeResourceUrl) ?>">Open resource</a>
        <?php elseif ($activity->modname === 'quiz'): ?>
            <p class="text-muted">Your score is shown on this device only and is not recorded.</p>
            <?php if (empty($questions)): ?>
                <p class="text-muted">This quiz has no questions yet.</p>
            <?php else: ?>
                <form id="guest-quiz-form">
                    <?php foreach ($questions as $index => $question): ?>
                        <fieldset class="card card-body mb-3">
                            <legend class="h5"><?= ($index + 1) ?>. <?= htmlspecialchars($question['q'] ?? '') ?></legend>
                            <?php foreach (($question['opts'] ?? []) as $optionIndex => $option): ?>
                                <label class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="guest_q_<?= (int)$index ?>" value="<?= (int)$optionIndex ?>" required>
                                    <span class="form-check-label"><?= htmlspecialchars($option) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-primary">Check answers</button>
                </form>
                <div id="guest-quiz-result" class="alert mt-3" hidden></div>
                <script nonce="<?= htmlspecialchars($nonce) ?>">
                    document.getElementById('guest-quiz-form').addEventListener('submit', async function (event) {
                        event.preventDefault();
                        const answers = {};
                        this.querySelectorAll('fieldset').forEach((question, index) => {
                            answers[index] = Number(question.querySelector('input:checked').value);
                        });
                        const response = await fetch('/share/<?= htmlspecialchars($publicShareToken) ?>/activity/<?= (int)$activity->id ?>/grade', {
                            method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({answers})
                        });
                        const result = document.getElementById('guest-quiz-result');
                        if (!response.ok) {
                            result.hidden = false;
                            result.className = 'alert alert-danger mt-3';
                            result.textContent = 'The quiz could not be graded. Please try again.';
                            return;
                        }
                        const data = await response.json();
                        result.hidden = false;
                        result.className = `alert mt-3 ${data.passed ? 'alert-success' : 'alert-warning'}`;
                        result.textContent = `Your score: ${data.score_percent}% (${data.correct}/${data.total} correct). This result was not saved.`;
                    });
                </script>
            <?php endif; ?>
        <?php else: ?>
            <p class="text-muted">This activity is available after sign-in.</p>
        <?php endif; ?>
    </main>
</body>
</html>

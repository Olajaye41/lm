<?php
/** @var App\Models\Course $currentCourse */
/** @var App\Models\Activity $activity */
/** @var string $publicShareToken */
$launchUrl = (string)($activity->extra_data['launch_url'] ?? '');
$launchScheme = strtolower((string)parse_url($launchUrl, PHP_URL_SCHEME));
$safeLaunchUrl = str_starts_with($launchUrl, '/') || in_array($launchScheme, ['http', 'https'], true) ? $launchUrl : '';
$questions = (array)($activity->extra_data['questions'] ?? []);
$nonce = \App\Middleware\SecurityHeadersMiddleware::getNonce();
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
<main class="container py-4" style="max-width:960px">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <a class="mane-public-brand" href="/share/<?= htmlspecialchars($publicShareToken) ?>">
            <img src="/assets/unstoppable-mane-logo.png" alt="Unstoppable Mane" class="mane-brand-logo">
            <span>Mane LMS</span>
        </a>
        <a href="/share/<?= htmlspecialchars($publicShareToken) ?>">&larr; Back to course</a>
    </div>
    <div class="alert alert-info">Guest access &mdash; progress and answers are not saved.</div>
    <h1 class="h3"><?= htmlspecialchars($activity->name) ?></h1>
    <?php if ($safeLaunchUrl !== ''): ?>
        <iframe src="<?= htmlspecialchars($safeLaunchUrl) ?>" title="<?= htmlspecialchars($activity->name) ?>" class="w-100 border rounded" style="min-height:500px"></iframe>
    <?php elseif ($questions): ?>
        <p>Complete the questions below. Your result is displayed locally and is not recorded.</p>
        <form id="guest-scorm-form">
            <?php foreach ($questions as $index => $question): ?>
                <fieldset class="card card-body mb-3">
                    <legend class="h5"><?= $index + 1 ?>. <?= htmlspecialchars((string)($question['q'] ?? '')) ?></legend>
                    <?php foreach ((array)($question['opts'] ?? []) as $optionIndex => $option): ?>
                        <label class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="guest_scorm_q_<?= (int)$index ?>" value="<?= (int)$optionIndex ?>" required>
                            <span class="form-check-label"><?= htmlspecialchars((string)$option) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <button class="btn btn-primary" type="submit">Check answers</button>
        </form>
        <div id="guest-scorm-result" class="alert mt-3" hidden></div>
        <script nonce="<?= htmlspecialchars($nonce) ?>">
            document.getElementById('guest-scorm-form').addEventListener('submit', async function (event) {
                event.preventDefault();
                const answers = {};
                this.querySelectorAll('fieldset').forEach((question, index) => {
                    answers[index] = Number(question.querySelector('input:checked').value);
                });
                const result = document.getElementById('guest-scorm-result');
                try {
                    const response = await fetch('/share/<?= htmlspecialchars($publicShareToken) ?>/scorm/<?= (int)$activity->id ?>/grade', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({answers})
                    });
                    if (!response.ok) throw new Error('Grade request failed');
                    const data = await response.json();
                    result.className = `alert mt-3 ${data.passed ? 'alert-success' : 'alert-warning'}`;
                    result.textContent = `Your score: ${data.score_percent}% (${data.correct}/${data.total} correct). This result was not saved.`;
                } catch (error) {
                    result.className = 'alert alert-danger mt-3';
                    result.textContent = 'The activity could not be graded. Please try again.';
                }
                result.hidden = false;
            });
        </script>
    <?php else: ?>
        <p><?= htmlspecialchars($activity->intro ?: 'This SCORM activity has no launch package or questions configured.') ?></p>
    <?php endif; ?>
</main>
</body>
</html>

<?php
/** @var App\Models\Course $currentCourse */
/** @var App\Models\Activity $activity */
/** @var array $playerPayload */
/** @var string $publicShareToken */
$nonce = \App\Middleware\SecurityHeadersMiddleware::getNonce();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#063321">
    <title><?= htmlspecialchars($playerPayload['title']) ?> | Mane LMS</title>
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
    <link rel="icon" type="image/png" sizes="512x512" href="/assets/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/apple-touch-icon.png">
    <link rel="shortcut icon" href="/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/moodle-boost.css">
    <link rel="stylesheet" href="/css/mane-brand.css">
</head>
<body>
    <main class="container py-4" style="max-width: 900px">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <a class="mane-public-brand" href="/share/<?= htmlspecialchars($publicShareToken) ?>">
                <img src="/assets/unstoppable-mane-logo.png" alt="Unstoppable Mane" class="mane-brand-logo">
                <span>Mane LMS</span>
            </a>
            <a href="/share/<?= htmlspecialchars($publicShareToken) ?>">← Back to <?= htmlspecialchars($currentCourse->shortname) ?></a>
        </div>
        <div class="alert alert-info">Guest access — progress is not saved.</div>
        <h1 class="h3"><?= htmlspecialchars($playerPayload['title']) ?></h1>
        <div id="h5p-stage" class="card card-body"></div>
    </main>
    <script nonce="<?= htmlspecialchars($nonce) ?>">
        const H5P_DATA = <?= json_encode($playerPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const stage = document.getElementById('h5p-stage');
        const escapeHtml = value => String(value || '').replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
        if (H5P_DATA.library === 'H5P.Flashcards') {
            const cards = H5P_DATA.params.cards || [];
            let index = 0;
            const showCard = () => {
                const card = cards[index];
                if (!card) { stage.innerHTML = '<p class="mb-0">You have reached the end of this activity.</p>'; return; }
                stage.innerHTML = `<p class="text-muted">Card ${index + 1} of ${cards.length}</p><h2 class="h4">${escapeHtml(card.question)}</h2><button class="btn btn-outline-primary" id="show-answer">Show answer</button><div id="answer" class="mt-3" hidden>${escapeHtml(card.answer)}</div><button class="btn btn-primary mt-3" id="next-card" hidden>Next card</button>`;
                document.getElementById('show-answer').onclick = () => { document.getElementById('answer').hidden = false; document.getElementById('next-card').hidden = false; };
                document.getElementById('next-card').onclick = () => { index++; showCard(); };
            };
            showCard();
        } else {
            stage.innerHTML = '<p class="mb-0">This interactive activity is available to explore, but guest results are not saved.</p>';
        }
    </script>
</body>
</html>

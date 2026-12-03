<?php
require __DIR__ . '/layout/header.php';
/** @var App\Models\Activity $activity */
/** @var App\Models\Course $course */
/** @var App\Models\User $user */

$modLabels = [
    'url'         => 'Video',
    'h5pactivity' => 'H5P',
    'scorm'       => 'SCORM',
    'lti'         => 'LTI 1.3',
    'imscp'       => 'IMS Content Package',
    'quiz'        => 'Quiz',
    'resource'    => 'Resource',
    'page'        => 'Page',
];
$modLabel = $modLabels[$activity->modname] ?? ucfirst($activity->modname);

$comp = \App\Models\Completion::getForUserAndModule($user->id, $activity->id);
?>

<div class="activity-page-header">
    <div class="breadcrumb">
        <a href="/?course_id=<?= $course->id ?>">← Back to <?= htmlspecialchars($course->shortname) ?></a>
    </div>
    <div class="header-main">
        <span class="activity-type-badge"><?= htmlspecialchars($modLabel) ?></span>
        <h1><?= htmlspecialchars($activity->name) ?></h1>
    </div>
    <?php if (!empty($activity->intro)): ?>
        <p class="activity-description"><?= htmlspecialchars($activity->intro) ?></p>
    <?php endif; ?>
</div>

<div class="activity-content-box">
    <?php if ($activity->modname === 'url'):
        $youtubeUrl = $activity->extra_data['youtube_url'] ?? null;
        $allowFullscreen = !empty($activity->extra_data['allow_fullscreen']);
    ?>
        <?php if ($youtubeUrl): ?>
            <div class="ratio ratio-16x9 mb-4 rounded-3 overflow-hidden shadow-sm border">
                <iframe src="<?= htmlspecialchars($youtubeUrl) ?>"
                        title="<?= htmlspecialchars($activity->name) ?>"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        <?= $allowFullscreen ? 'allowfullscreen' : '' ?>></iframe>
            </div>
        <?php else: ?>
            <p class="text-muted">No video URL configured for this activity.</p>
        <?php endif; ?>

    <?php elseif ($activity->modname === 'h5pactivity'):
        $contentId = $activity->extra_data['content_id'] ?? 1;
    ?>
        <div class="embedded-h5p-container">
            <iframe src="/contentbank/<?= $contentId ?>/view?activity_id=<?= $activity->id ?>" class="h5p-embed-frame"></iframe>
        </div>

    <?php elseif ($activity->modname === 'scorm'): ?>
        <div class="scorm-notice-box">
            <h3>SCORM E-Learning Module</h3>
            <p>This module uses the SCORM standard. Your progress is tracked automatically as you work through the content.</p>
            <a href="/scorm/<?= $activity->id ?>/player" class="btn btn-primary btn-lg">
                ▶ Launch SCORM Module
            </a>
        </div>

    <?php elseif ($activity->modname === 'lti'): ?>
        <div class="lti-notice-box">
            <h3>External Tool</h3>
            <p>This activity launches in a secure external tool. Your progress will be sent back to the course automatically.</p>
            <a href="/lti/launch/<?= $activity->id ?>" class="btn btn-warning btn-lg">
                Launch Tool
            </a>
        </div>

    <?php elseif ($activity->modname === 'imscp'): ?>
        <div class="imscp-notice-box">
            <h3>Content Package</h3>
            <p>This is an IMS-compliant content package. Use the table of contents to navigate between sections.</p>
            <a href="/imscp/<?= $activity->id ?>/viewer" class="btn btn-secondary btn-lg">
                📖 Open Content Package
            </a>
        </div>

    <?php elseif ($activity->modname === 'quiz'):
        $questions    = $activity->extra_data['questions'] ?? [];
        $timeLimit    = $activity->extra_data['time_limit'] ?? null;
        $maxAttempts  = $activity->extra_data['max_attempts'] ?? null;
        $alreadyPassed = $comp && $comp->completion_state === \App\Models\Completion::STATE_COMPLETE_PASS;
        $currentGrade  = $comp?->grade;
    ?>
        <div class="quiz-container">
            <!-- Quiz metadata strip -->
            <div class="quiz-info-card mb-4 p-3 border rounded-3 bg-light d-flex flex-wrap gap-4">
                <div>
                    <div class="small text-muted fw-semibold text-uppercase mb-1">Passing grade</div>
                    <div class="fw-bold fs-5"><?= $activity->passinggrade ?>%</div>
                </div>
                <?php if ($currentGrade !== null): ?>
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase mb-1">Your score</div>
                        <div class="fw-bold fs-5 <?= $alreadyPassed ? 'text-success' : 'text-danger' ?>">
                            <?= $currentGrade ?>%
                            <?= $alreadyPassed ? '<i class="fa-solid fa-check-circle ms-1"></i>' : '' ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($timeLimit): ?>
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase mb-1">Time limit</div>
                        <div class="fw-bold"><?= (int)($timeLimit / 60) ?> min</div>
                    </div>
                <?php endif; ?>
                <?php if ($maxAttempts): ?>
                    <div>
                        <div class="small text-muted fw-semibold text-uppercase mb-1">Max attempts</div>
                        <div class="fw-bold"><?= (int)$maxAttempts ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (empty($questions)): ?>
                <p class="text-muted">No questions have been added to this quiz yet.</p>

            <?php else: ?>
                <?php if ($alreadyPassed): ?>
                    <div class="alert alert-success mb-3">
                        <i class="fa-solid fa-circle-check me-2"></i>
                        <strong>Quiz passed!</strong> You scored <?= $currentGrade ?>%. You may retake below.
                    </div>
                <?php endif; ?>

                <form id="quiz-form">
                    <?php foreach ($questions as $i => $q): ?>
                        <div class="question-block mb-4 p-3 border rounded-3">
                            <p class="fw-semibold mb-3"><?= ($i + 1) ?>. <?= htmlspecialchars($q['q']) ?></p>
                            <?php foreach (($q['opts'] ?? []) as $j => $opt): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio"
                                           name="q_<?= $i ?>" id="q<?= $i ?>_o<?= $j ?>"
                                           value="<?= $j ?>" required>
                                    <label class="form-check-label" for="q<?= $i ?>_o<?= $j ?>">
                                        <?= htmlspecialchars($opt) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <div id="quiz-validation-msg" class="text-danger small mb-2" hidden>Please answer all questions before submitting.</div>
                    <button type="submit" class="btn btn-primary" id="quiz-submit-btn">Submit Quiz</button>
                </form>

                <div id="quiz-results" hidden class="mt-4">
                    <div id="quiz-summary" class="alert mb-3"></div>
                    <div id="quiz-breakdown"></div>
                    <button class="btn btn-outline-secondary btn-sm mt-2" id="quiz-retake-btn">Retake Quiz</button>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($activity->modname === 'page'): ?>
        <div class="generic-content-view">
            <?php if (!empty($activity->extra_data['content'])): ?>
                <div class="video-description-content card p-4 bg-white shadow-sm border-0 mb-3">
                    <?= $activity->extra_data['content'] /* admin-authored HTML page content */ ?>
                </div>
            <?php else: ?>
                <p class="text-muted">This page has no content yet.</p>
            <?php endif; ?>
        </div>

    <?php elseif ($activity->modname === 'resource'): ?>
        <div class="generic-content-view">
            <?php if (!empty($activity->extra_data['youtube_url'])): ?>
                <div class="ratio ratio-16x9 mb-4 rounded-3 overflow-hidden shadow-sm border">
                    <iframe src="<?= htmlspecialchars($activity->extra_data['youtube_url']) ?>"
                            title="<?= htmlspecialchars($activity->name) ?>"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen></iframe>
                </div>
            <?php elseif (!empty($activity->extra_data['url'])): ?>
                <a href="<?= htmlspecialchars($activity->extra_data['url']) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary">
                    <i class="fa-solid fa-external-link me-1"></i> Open Resource
                </a>
            <?php elseif (!empty($activity->extra_data['content'])): ?>
                <div class="card p-4"><?= $activity->extra_data['content'] ?></div>
            <?php else: ?>
                <p class="text-muted">No resource content configured.</p>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <div class="generic-content-view">
            <p class="text-muted">Activity type <code><?= htmlspecialchars($activity->modname) ?></code> has no dedicated view.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Completion panel -->
<?php if ($activity->completion > 0): ?>
<div class="activity-completion-panel mt-4">
    <?php
        $isComplete = $comp && in_array($comp->completion_state, [
            \App\Models\Completion::STATE_COMPLETE,
            \App\Models\Completion::STATE_COMPLETE_PASS
        ]);
    ?>

    <?php if ($activity->completion === 1): ?>
        <!-- Manual completion -->
        <div class="completion-panel-inner <?= $isComplete ? 'is-complete' : '' ?>">
            <div class="completion-status-label">
                <?php if ($isComplete): ?>
                    <i class="fa-solid fa-circle-check text-success me-2"></i>
                    <strong>Completed</strong>
                <?php else: ?>
                    <i class="fa-regular fa-circle me-2 text-muted"></i>
                    <span class="text-muted">Not yet completed</span>
                <?php endif; ?>
            </div>
            <button id="completion-btn"
                    class="btn <?= $isComplete ? 'btn-outline-secondary' : 'btn-success' ?> btn-sm"
                    data-cm-id="<?= $activity->id ?>">
                <?= $isComplete ? 'Mark as not done' : 'Mark as done' ?>
            </button>
        </div>
    <?php elseif ($activity->completion === 2): ?>
        <!-- Automatic completion — show criteria status -->
        <div class="completion-panel-inner <?= $isComplete ? 'is-complete' : '' ?>">
            <div class="completion-status-label">
                <?php if ($isComplete): ?>
                    <i class="fa-solid fa-circle-check text-success me-2"></i>
                    <strong>Completed</strong>
                <?php else: ?>
                    <i class="fa-regular fa-clock me-2 text-muted"></i>
                    <span class="text-muted">Completion tracked automatically</span>
                <?php endif; ?>
            </div>
            <div class="completion-criteria-list">
                <?php if ($activity->completionview): ?>
                    <span class="criterion <?= ($comp?->viewed) ? 'met' : '' ?>">
                        <?= ($comp?->viewed) ? '✓' : '○' ?> View this activity
                    </span>
                <?php endif; ?>
                <?php if ($activity->completiongrade): ?>
                    <span class="criterion <?= ($comp?->completion_state === \App\Models\Completion::STATE_COMPLETE_PASS) ? 'met' : '' ?>">
                        <?= ($comp?->completion_state === \App\Models\Completion::STATE_COMPLETE_PASS) ? '✓' : '○' ?>
                        Achieve a passing grade (≥ <?= $activity->passinggrade ?>%)
                        <?php if ($comp?->grade !== null): ?>
                            <span class="badge bg-light text-dark border ms-1"><?= $comp->grade ?>%</span>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script nonce="<?= $nonce ?>">
// Manual completion toggle
function toggleActivityCompletion(cmId) {
    const btn = document.getElementById('completion-btn');
    btn.disabled = true;
    btn.textContent = 'Saving…';

    fetch('/api/activity/complete', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        },
        body: JSON.stringify({ cm_id: cmId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            window.location.reload();
        } else {
            btn.disabled = false;
            btn.textContent = 'Mark as done';
            showActivityError(data.error || 'Could not update completion. Please try again.');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.textContent = 'Mark as done';
        showActivityError('Network error. Please try again.');
    });
}

function showActivityError(msg) {
    let el = document.getElementById('activity-error-msg');
    if (!el) {
        el = document.createElement('p');
        el.id = 'activity-error-msg';
        el.className = 'text-danger small mt-2';
        document.querySelector('.activity-completion-panel')?.appendChild(el);
    }
    el.textContent = msg;
}

document.getElementById('completion-btn')?.addEventListener('click', event => {
    toggleActivityCompletion(Number(event.currentTarget.dataset.cmId));
});

// Quiz submission
(function initQuiz() {
    const form = document.getElementById('quiz-form');
    if (!form) return;

    const TOTAL_Q = <?= count($activity->extra_data['questions'] ?? []) ?>;
    const CSRF    = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        document.getElementById('quiz-validation-msg').hidden = true;

        const answers = {};
        let allAnswered = true;
        for (let i = 0; i < TOTAL_Q; i++) {
            const sel = form.querySelector(`input[name="q_${i}"]:checked`);
            if (!sel) { allAnswered = false; break; }
            answers[i] = parseInt(sel.value, 10);
        }

        if (!allAnswered) {
            document.getElementById('quiz-validation-msg').hidden = false;
            return;
        }

        const btn = document.getElementById('quiz-submit-btn');
        btn.disabled = true;
        btn.textContent = 'Submitting…';

        try {
            const res = await fetch('/api/activity/quiz/submit', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ cm_id: <?= (int)$activity->id ?>, answers })
            }).then(r => r.json());

            if (res.status !== 'success') {
                showActivityError(res.error || 'Submission failed.');
                btn.disabled = false;
                btn.textContent = 'Submit Quiz';
                return;
            }

            // Show results
            form.hidden = true;
            const resultsEl = document.getElementById('quiz-results');
            resultsEl.hidden = false;

            const summaryEl = document.getElementById('quiz-summary');
            summaryEl.className = 'alert ' + (res.passed ? 'alert-success' : 'alert-warning');
            summaryEl.innerHTML = `
                <strong>${res.passed ? 'Passed ✓' : 'Not passed'}</strong> —
                You scored <strong>${res.score_percent}%</strong>
                (${res.correct}/${res.total} correct).
                Passing grade: <?= (int)$activity->passinggrade ?>%.
            `;

            const breakdownEl = document.getElementById('quiz-breakdown');
            breakdownEl.innerHTML = (res.results || []).map((r, i) => `
                <div class="p-3 mb-2 rounded-3 border ${r.is_correct ? 'border-success bg-success bg-opacity-10' : 'border-danger bg-danger bg-opacity-10'}">
                    <div class="fw-semibold mb-1">${i + 1}. ${escHtml(r.question)}</div>
                    ${r.is_correct
                        ? `<div class="text-success small">✓ Correct</div>`
                        : `<div class="text-danger small">✗ Incorrect — correct answer: <em>${escHtml(r.correct_text)}</em></div>`
                    }
                </div>
            `).join('');

            // Reload completion panel after short delay so the grade is visible
            setTimeout(() => window.location.reload(), 3000);

        } catch (err) {
            showActivityError('Network error. Please try again.');
            btn.disabled = false;
            btn.textContent = 'Submit Quiz';
        }
    });

    document.getElementById('quiz-retake-btn')?.addEventListener('click', () => {
        document.getElementById('quiz-results').hidden = true;
        form.hidden = false;
        form.reset();
        document.getElementById('quiz-submit-btn').disabled = false;
        document.getElementById('quiz-submit-btn').textContent = 'Submit Quiz';
    });

    function escHtml(str) {
        return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();
</script>

<?php require __DIR__ . '/layout/footer.php'; ?>

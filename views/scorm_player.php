<?php
require __DIR__ . '/layout/header.php';
/** @var App\Models\Activity $activity */
/** @var App\Models\User $user */
/** @var array $tracks */
/** @var string $version */

$lessonStatus = $tracks['cmi.core.lesson_status'] ?? $tracks['cmi.completion_status'] ?? 'not attempted';
$score        = $tracks['cmi.core.score.raw'] ?? $tracks['cmi.score.raw'] ?? null;
$questions    = $activity->extra_data['questions'] ?? [];
$launchUrl    = $activity->extra_data['launch_url'] ?? null;
?>

<div class="player-topbar">
    <div class="topbar-left">
        <a href="/?course_id=<?= $activity->course_id ?>" class="btn btn-sm btn-outline-secondary">← Back to Course</a>
        <h2><?= htmlspecialchars($activity->name) ?></h2>
    </div>
    <div class="topbar-right">
        <span class="badge bg-primary">SCORM <?= $version === '2004' ? '2004' : '1.2' ?></span>
    </div>
</div>

<div class="scorm-stage-full">
    <div class="sco-interactive-module">
        <div class="sco-header">
            <h3><?= htmlspecialchars($activity->name) ?></h3>
            <?php if (!empty($activity->intro)): ?>
                <p class="text-muted mb-0"><?= htmlspecialchars($activity->intro) ?></p>
            <?php endif; ?>
        </div>

        <div class="sco-body">
            <?php if ($lessonStatus && $lessonStatus !== 'not attempted'): ?>
                <div class="alert alert-info mt-0 mb-4">
                    <strong>Previous attempt:</strong>
                    Status: <?= htmlspecialchars(ucfirst($lessonStatus)) ?>
                    <?php if ($score !== null): ?> &mdash; Score: <?= htmlspecialchars($score) ?>%<?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($launchUrl): ?>
                <!-- Real SCORM package: embed via iframe -->
                <iframe src="<?= htmlspecialchars($launchUrl) ?>"
                        id="sco-frame"
                        style="width:100%;min-height:500px;border:1px solid #dee2e6;border-radius:6px;"
                        allow="fullscreen"
                        title="<?= htmlspecialchars($activity->name) ?>"></iframe>

                <div class="sco-actions mt-3">
                    <button class="btn btn-outline-secondary" data-sco-action="complete">Mark as Viewed &amp; Complete</button>
                </div>

            <?php elseif (!empty($questions)): ?>
                <!-- Questions from extra_data -->
                <p>Work through the questions below. Your score is recorded automatically via the SCORM API.</p>
                <div id="sco-questions"></div>
                <div class="sco-actions mt-3">
                    <button class="btn btn-primary" id="btn-submit-sco" data-sco-action="submit">Submit Answers</button>
                </div>

            <?php else: ?>
                <!-- No package, no questions — view-and-complete interface -->
                <p><?= htmlspecialchars($activity->intro ?: 'Work through this module and mark it complete when finished.') ?></p>
                <div class="sco-actions mt-3">
                    <button class="btn btn-primary" data-sco-action="complete">Mark Module Complete</button>
                </div>
            <?php endif; ?>

            <div id="sco-feedback" class="sco-feedback mt-3" style="display:none;"></div>
        </div>
    </div>
</div>

<script src="/js/scorm-api.js"></script>
<script nonce="<?= $nonce ?>">
    window.SCORM_CONTEXT = {
        userId: <?= (int)$user->id ?>,
        cmId: <?= (int)$activity->id ?>,
        version: '<?= $version ?>',
        initialTracks: <?= json_encode($tracks) ?>
    };

    window.SCO_QUESTIONS = <?= json_encode(array_map(function($q) {
        return [
            'q'    => $q['q'] ?? '',
            'opts' => array_values($q['opts'] ?? []),
            'a'    => (int)($q['a'] ?? 0),
        ];
    }, $questions)) ?>;

    initScormApi(window.SCORM_CONTEXT);

    // Render configurable questions
    (function renderQuestions() {
        const container = document.getElementById('sco-questions');
        if (!container) return;
        if (!window.SCO_QUESTIONS.length) return;

        container.innerHTML = window.SCO_QUESTIONS.map((q, i) => `
            <div class="sco-exercise-card mb-3">
                <h4>Q${i + 1}. ${escSco(q.q)}</h4>
                <div class="quiz-options">
                    ${q.opts.map((opt, j) => `
                        <label class="radio-label">
                            <input type="radio" name="sco_q_${i}" value="${j}"> ${escSco(opt)}
                        </label>
                    `).join('')}
                </div>
            </div>
        `).join('');
    })();

    function escSco(str) {
        return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function handleScoSubmit() {
        const qs = window.SCO_QUESTIONS;
        let correct = 0;
        let allAnswered = true;

        qs.forEach((q, i) => {
            const sel = document.querySelector(`input[name="sco_q_${i}"]:checked`);
            if (!sel) { allAnswered = false; return; }
            if (parseInt(sel.value) === q.a) correct++;
        });

        if (!allAnswered) {
            showScoFeedback('Please answer all questions before submitting.', 'danger');
            return;
        }

        const score = qs.length > 0 ? Math.round((correct / qs.length) * 100) : 100;
        const status = score >= (<?= (int)($activity->passinggrade ?? 70) ?>) ? 'passed' : 'failed';

        showScoFeedback(
            `You answered ${correct} of ${qs.length} correctly — Score: ${score}%. ${status === 'passed' ? 'Passed! ✓' : 'Not passed.'}`,
            status === 'passed' ? 'success' : 'danger'
        );

        scormRecord(status, String(score));
        document.getElementById('btn-submit-sco').disabled = true;
    }

    function handleScoCompleteOnly() {
        showScoFeedback('Module marked as complete.', 'info');
        if (window.SCORM_CONTEXT.version === '2004') {
            window.API_1484_11.SetValue('cmi.completion_status', 'completed');
            window.API_1484_11.Commit('');
        } else {
            window.API.LMSSetValue('cmi.core.lesson_status', 'completed');
            window.API.LMSCommit('');
        }
    }

    function scormRecord(status, score) {
        if (window.SCORM_CONTEXT.version === '2004') {
            window.API_1484_11.SetValue('cmi.completion_status', 'completed');
            window.API_1484_11.SetValue('cmi.success_status', status === 'passed' ? 'passed' : 'failed');
            window.API_1484_11.SetValue('cmi.score.raw', score);
            window.API_1484_11.Commit('');
        } else {
            window.API.LMSSetValue('cmi.core.lesson_status', status);
            window.API.LMSSetValue('cmi.core.score.raw', score);
            window.API.LMSCommit('');
        }
    }

    function showScoFeedback(msg, type) {
        const el = document.getElementById('sco-feedback');
        el.style.display = 'block';
        el.className = 'alert alert-' + (type === 'danger' ? 'danger' : type === 'success' ? 'success' : 'info');
        el.textContent = msg;
    }

    document.querySelector('.sco-actions')?.addEventListener('click', event => {
        const action = event.target.closest('[data-sco-action]')?.dataset.scoAction;
        if (action === 'submit') handleScoSubmit();
        if (action === 'complete') handleScoCompleteOnly();
    });
</script>

<?php require __DIR__ . '/layout/footer.php'; ?>

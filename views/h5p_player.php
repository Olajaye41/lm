<?php $nonce = \App\Middleware\SecurityHeadersMiddleware::getNonce(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= !empty($guestMode) ? '' : \App\Auth::getCsrfToken() ?>">
    <title><?= htmlspecialchars($playerPayload['title']) ?> - H5P Player</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/mane-brand.css">
    <style>
        body { margin: 0; background: #f4f8f5; font-family: system-ui, -apple-system, sans-serif; }

        .h5p-player-container {
            max-width: 900px;
            margin: 0 auto;
            background: #ffffff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 0 0 1px rgba(3, 31, 20, 0.08);
        }
        .h5p-top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 1.25rem;
            background: #063321;
            color: #ffffff;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .h5p-logo-badge { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; }
        .h5p-badge-icon { font-size: 1.1rem; }
        .h5p-lib-tag {
            background: rgba(192, 154, 80, 0.25);
            color: #f4f8f5;
            padding: 0.15rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .h5p-user-tag { font-size: 0.85rem; opacity: 0.85; }
        .h5p-content-body {
            flex: 1;
            padding: 1.5rem 2rem;
            min-height: 400px;
        }
        .h5p-footer-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 1.25rem;
            background: #f4f8f5;
            border-top: 1px solid #d4e2da;
            font-size: 0.8rem;
        }
        .xapi-indicator { color: #063321; font-weight: 600; }
        .xapi-indicator.sending { color: #f59e0b; }
        .xapi-indicator.success { color: #059669; }
        .xapi-indicator.danger  { color: #dc2626; }
        .h5p-score-display { color: #6c757d; }

        /* Flashcard */
        .flashcard-wrapper { max-width: 560px; margin: 0 auto; }
        .card-progress { font-size: 0.8rem; color: #6c757d; margin-bottom: 0.75rem; }
        .flashcard {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 12px;
            padding: 1.75rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .card-q { font-size: 1.15rem; font-weight: 600; margin-bottom: 1.25rem; }
        .card-a { font-size: 1rem; color: #374151; margin-bottom: 1.25rem; }
        .card-actions { display: flex; gap: 0.75rem; }
        .h5p-result-card { text-align: center; padding: 2.5rem 1.5rem; }
        .h5p-result-card h2 { font-size: 1.5rem; font-weight: 700; margin-bottom: 0.75rem; }

        /* Branching scenario */
        .scenario-node-card {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            overflow: hidden;
        }
        .scenario-header { background: #f8f9fa; padding: 1rem 1.25rem; border-bottom: 1px solid #dee2e6; }
        .scenario-badge {
            display: inline-block;
            background: #e8f0ec;
            color: #063321;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.4rem;
        }
        .scenario-header h3 { font-size: 1.1rem; font-weight: 700; margin: 0; }
        .scenario-body { padding: 1.25rem; color: #374151; }
        .scenario-choices { padding: 1rem 1.25rem; display: flex; flex-direction: column; gap: 0.5rem; }
        .scenario-choice { text-align: left; }
        .scenario-end-box { background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 1rem; text-align: center; }

        /* Interactive video */
        .interactive-video-card { border: 1px solid #dee2e6; border-radius: 10px; overflow: hidden; }
        .video-container { position: relative; background: #000; }
        .interaction-checkpoint {
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.75);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .checkpoint-modal {
            background: #ffffff;
            border-radius: 10px;
            padding: 1.75rem;
            max-width: 420px;
            width: 90%;
        }
        .checkpoint-modal h3 { font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem; }
        .video-meta-box { padding: 1.25rem; }
        .video-meta-box h4 { font-size: 1rem; font-weight: 700; margin-bottom: 0.4rem; }
    </style>
</head>
<body>
    <div class="h5p-player-container" id="h5p-container">
        <div class="h5p-top-header">
            <div class="h5p-logo-badge">
                <span class="h5p-badge-icon">⚡</span>
                <span>H5P Core Player</span>
                <span class="h5p-lib-tag"><?= htmlspecialchars($playerPayload['library']) ?></span>
            </div>
            <div class="h5p-user-tag">
                User: <strong><?= htmlspecialchars($playerPayload['user']['name'] ?? 'Guest') ?></strong>
            </div>
        </div>

        <div class="h5p-content-body" id="h5p-stage">
            <!-- Dynamic interactive widget will be rendered here via JS -->
        </div>

        <div class="h5p-footer-bar">
            <span class="xapi-indicator" id="xapi-status"><?= !empty($guestMode) ? 'Guest mode — scores are not saved' : 'xAPI Listener Active' ?></span>
            <span class="h5p-score-display" id="h5p-live-score">Score: 0%</span>
        </div>
    </div>

    <script nonce="<?= $nonce ?>">
        const H5P_DATA = <?= json_encode($playerPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const GUEST_MODE = <?= !empty($guestMode) ? 'true' : 'false' ?>;

        function escapeH5p(value) {
            const element = document.createElement('div');
            element.textContent = String(value ?? '');
            return element.innerHTML;
        }

        function sendXapiStatement(scorePercent, verb = 'completed') {
            const statusEl = document.getElementById('xapi-status');
            if (GUEST_MODE) {
                statusEl.innerText = `Guest score: ${scorePercent}% (not saved)`;
                statusEl.className = 'xapi-indicator success';
                document.getElementById('h5p-live-score').innerText = `Score: ${scorePercent}%`;
                return;
            }
            statusEl.innerText = 'Transmitting xAPI statement...';
            statusEl.className = 'xapi-indicator sending';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || window.CSRF_TOKEN || '';
            const payload = {
                activity_id: H5P_DATA.activityId,
                statement: {
                    actor: { mbox: H5P_DATA.user ? H5P_DATA.user.email : 'guest@example.com' },
                    verb: { id: 'http://adlnet.gov/expapi/verbs/' + verb },
                    object: { id: 'urn:h5p:content:' + H5P_DATA.contentId },
                    result: {
                        score: {
                            raw: scorePercent,
                            max: 100,
                            scaled: (scorePercent / 100)
                        },
                        completion: true,
                        success: (scorePercent >= (H5P_DATA.passingGrade ?? 70))
                    }
                },
                _csrf: csrfToken
            };

            fetch('/api/h5p/xapi', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                statusEl.innerText = `xAPI Saved: Grade recorded (${data.score_percent}%)`;
                statusEl.className = 'xapi-indicator success';
                document.getElementById('h5p-live-score').innerText = `Score: ${data.score_percent}%`;
            })
            .catch(err => {
                statusEl.innerText = 'xAPI Transmission Error';
                statusEl.className = 'xapi-indicator danger';
            });
        }

        // Render H5P Widgets
        document.addEventListener('DOMContentLoaded', () => {
            const stage = document.getElementById('h5p-stage');
            const lib = H5P_DATA.library;
            const params = H5P_DATA.params;

            if (lib === 'H5P.Flashcards') {
                renderFlashcards(stage, params);
            } else if (lib === 'H5P.BranchingScenario') {
                renderBranchingScenario(stage, params);
            } else if (lib === 'H5P.InteractiveVideo') {
                renderInteractiveVideo(stage, params);
            } else {
                stage.innerHTML = `<div class="p-4">Interactive Content: ${escapeH5p(H5P_DATA.title)}</div>`;
            }
        });

        // 1. FLASHCARDS RENDERER
        function renderFlashcards(container, params) {
            let currentIndex = 0;
            let score = 0;
            const cards = params.cards || [];
            if (cards.length === 0) {
                container.innerHTML = '<div class="p-4 text-muted">No flashcards have been added to this activity yet.</div>';
                return;
            }

            function updateCard() {
                if (currentIndex >= cards.length) {
                    const finalPercent = Math.round((score / cards.length) * 100);
                    container.innerHTML = `
                        <div class="h5p-result-card">
                            <h2>🎉 Flashcards Completed!</h2>
                            <p>You scored <strong>${score} out of ${cards.length}</strong> (${finalPercent}%).</p>
                            <button class="btn btn-primary" id="btn-retry-flashcards">Retry Flashcards</button>
                        </div>
                    `;
                    document.getElementById('btn-retry-flashcards').addEventListener('click', () => location.reload());
                    sendXapiStatement(finalPercent, 'completed');
                    return;
                }

                const card = cards[currentIndex];
                container.innerHTML = `
                    <div class="flashcard-wrapper">
                        <div class="card-progress">Card ${currentIndex + 1} of ${cards.length}</div>
                        <div class="flashcard" id="current-card">
                            <div class="card-front">
                                <div class="card-q">${escapeH5p(card.question)}</div>
                                <button class="btn btn-outline-secondary btn-sm" id="btn-flip">Turn Card / Show Answer</button>
                            </div>
                            <div class="card-back" id="card-back" style="display:none;">
                                <div class="card-a">${escapeH5p(card.answer)}</div>
                                <div class="card-actions">
                                    <button class="btn btn-success btn-sm" id="btn-correct">I knew it (Correct)</button>
                                    <button class="btn btn-danger btn-sm" id="btn-incorrect">Did not know</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                document.getElementById('btn-flip').onclick = () => {
                    document.getElementById('card-back').style.display = 'block';
                    document.getElementById('btn-flip').style.display = 'none';
                };

                document.getElementById('btn-correct').onclick = () => {
                    score++;
                    currentIndex++;
                    updateCard();
                };

                document.getElementById('btn-incorrect').onclick = () => {
                    currentIndex++;
                    updateCard();
                };
            }

            updateCard();
        }

        // 2. BRANCHING SCENARIO RENDERER
        function renderBranchingScenario(container, params) {
            const nodes = params.nodes || [];
            if (nodes.length === 0) {
                container.innerHTML = '<div class="p-4 text-muted">No scenario steps have been added to this activity yet.</div>';
                return;
            }
            let currentNodeId = 'start';
            let accumulatedScore = 0;

            function showNode(nodeId) {
                const node = nodes.find(n => n.id === nodeId);
                if (!node) return;

                let choicesHtml = '';
                if (node.choices && node.choices.length > 0) {
                    choicesHtml = node.choices.map((c, idx) => `
                        <button class="btn btn-primary w-100 scenario-choice" data-choice-index="${idx}">
                            ➔ ${escapeH5p(c.text)}
                        </button>
                    `).join('');
                } else {
                    const finalScore = Math.min(accumulatedScore, 100);
                    choicesHtml = `
                        <div class="scenario-end-box">
                            <p><strong>Scenario Concluded.</strong> Final Path Score: <strong>${finalScore}%</strong></p>
                            <button class="btn btn-warning" id="btn-restart-scenario">Restart Scenario</button>
                        </div>
                    `;
                    sendXapiStatement(finalScore, 'completed');
                }

                container.innerHTML = `
                    <div class="scenario-node-card">
                        <div class="scenario-header">
                            <span class="scenario-badge">Decision Stage</span>
                            <h3>${escapeH5p(node.title)}</h3>
                        </div>
                        <div class="scenario-body">${escapeH5p(node.text)}</div>
                        <div class="scenario-choices">${choicesHtml}</div>
                    </div>
                `;

                const selectChoice = (choiceIndex) => {
                    const choice = node.choices[choiceIndex];
                    accumulatedScore += (choice.score || 0);
                    showNode(choice.next);
                };
                container.querySelectorAll('.scenario-choice').forEach(button => {
                    button.addEventListener('click', () => selectChoice(Number(button.dataset.choiceIndex)));
                });
                document.getElementById('btn-restart-scenario')?.addEventListener('click', () => location.reload());
            }

            showNode(currentNodeId);
        }

        // 3. INTERACTIVE VIDEO RENDERER
        function renderInteractiveVideo(container, params) {
            const interactions = params.interactions || [];
            let currentInteraction = 0;
            let correctCount = 0;

            const hasCheckpoints = interactions.length > 0;
            const checkpointBtn = hasCheckpoints
                ? `<button class="btn btn-sm btn-outline-secondary" id="btn-trigger-checkpoint">Trigger Checkpoint (${interactions.length} total)</button>`
                : `<button class="btn btn-primary" id="btn-video-complete">Mark Complete</button>`;

            container.innerHTML = `
                <div class="interactive-video-card">
                    <div class="video-container">
                        <video id="h5p-video" controls width="100%" poster="">
                            <source src="${escapeH5p(params.video_url || '')}" type="video/mp4">
                            Your browser does not support HTML5 video.
                        </video>
                        <div class="interaction-checkpoint" id="video-overlay" style="display:none;"></div>
                    </div>
                    <div class="video-meta-box">
                        <h4>${escapeH5p(params.title || H5P_DATA.title)}</h4>
                        <p>Watch the video. Interactive checkpoint assessments will pause playback automatically.</p>
                        ${checkpointBtn}
                    </div>
                </div>
            `;

            const triggerNextCheckpoint = () => {
                const overlay = document.getElementById('video-overlay');
                if (currentInteraction >= interactions.length) {
                    const finalScore = interactions.length > 0 ? Math.round((correctCount / interactions.length) * 100) : 100;
                    overlay.style.display = 'block';
                    overlay.innerHTML = `
                        <div class="checkpoint-modal">
                            <h3>All Checkpoints Complete</h3>
                            <p>You answered <strong>${correctCount} of ${interactions.length}</strong> correctly (${finalScore}%).</p>
                            <button class="btn btn-primary w-100" id="btn-submit-video-score">Submit & Continue</button>
                        </div>
                    `;
                    document.getElementById('btn-submit-video-score').addEventListener('click', () => {
                        overlay.style.display = 'none';
                        sendXapiStatement(finalScore, 'completed');
                    });
                    return;
                }

                const ix = interactions[currentInteraction];
                const opts = (ix.options || []).map((opt, i) => `
                    <button class="btn btn-primary w-100 video-answer" data-option-index="${i}">${escapeH5p(opt)}</button>
                `).join('');

                overlay.style.display = 'block';
                overlay.innerHTML = `
                    <div class="checkpoint-modal">
                        <h3>${escapeH5p(ix.title || ('Checkpoint ' + (currentInteraction + 1) + ' of ' + interactions.length))}</h3>
                        <p>${escapeH5p(ix.question)}</p>
                        ${opts}
                    </div>
                `;
                overlay.querySelectorAll('.video-answer').forEach(button => {
                    button.addEventListener('click', () => answerVideoQ(Number(button.dataset.optionIndex)));
                });
            };

            const answerVideoQ = (choiceIndex) => {
                const ix = interactions[currentInteraction];
                if (choiceIndex === ix.correct) correctCount++;
                currentInteraction++;
                document.getElementById('video-overlay').style.display = 'none';
                if (currentInteraction >= interactions.length) {
                    const finalScore = Math.round((correctCount / interactions.length) * 100);
                    sendXapiStatement(finalScore, 'completed');
                }
            };

            document.getElementById('btn-trigger-checkpoint')?.addEventListener('click', triggerNextCheckpoint);
            document.getElementById('btn-video-complete')?.addEventListener('click', () => sendXapiStatement(100, 'completed'));
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

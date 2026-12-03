<?php $nonce = \App\Middleware\SecurityHeadersMiddleware::getNonce(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LTI 1.3 Tool Emulator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #0f1117; color: #e2e8f0; font-family: system-ui, -apple-system, sans-serif; margin: 0; padding: 1.5rem; }
        .tool-container { max-width: 760px; margin: 0 auto; }
        .tool-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.25rem; }
        .tool-badge { display: flex; align-items: center; gap: 0.5rem; }
        .tool-badge h3 { font-size: 1rem; font-weight: 700; margin: 0; }
        .tool-welcome-callout { background: #1a1d27; border: 1px solid #2d3344; border-radius: 8px; padding: 0.9rem 1.1rem; margin-bottom: 1.25rem; font-size: 0.9rem; }
        .tool-welcome-callout p { margin: 0 0 0.3rem; }
        .tool-lab-exercise { background: #1a1d27; border: 1px solid #2d3344; border-radius: 10px; padding: 1.5rem; }
        .tool-lab-exercise h4 { font-size: 1rem; font-weight: 700; margin-bottom: 0.5rem; }
        .terminal-mock { background: #0a0a0a; border-radius: 8px; overflow: hidden; margin: 1rem 0; font-family: 'Consolas', monospace; font-size: 0.8rem; }
        .terminal-bar { background: #1f2937; color: #9ca3af; padding: 0.4rem 0.75rem; font-size: 0.75rem; }
        .terminal-content { padding: 0.75rem; color: #22c55e; line-height: 1.6; white-space: pre-line; }
        .ags-grade-return-card { background: #252836; border: 1px solid #2d3344; border-radius: 8px; padding: 1.1rem; margin-top: 1.25rem; }
        .ags-grade-return-card h4 { font-size: 0.95rem; font-weight: 700; margin-bottom: 0.4rem; }
        .ags-form-row { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-top: 0.75rem; }
        .ags-form-row label { font-size: 0.875rem; color: #94a3b8; }
        .form-input { background: #1a1d27; border: 1px solid #3d4456; color: #e2e8f0; border-radius: 6px; padding: 0.35rem 0.6rem; }
        .ags-response { margin-top: 0.75rem; padding: 0.6rem 0.9rem; border-radius: 6px; font-size: 0.875rem; }
        .ags-response.info    { background: #172554; color: #93c5fd; }
        .ags-response.success { background: #052e16; color: #86efac; }
        .ags-response.danger  { background: #2d0a12; color: #fda4af; }
        .badge-success { background: #059669; color: #fff; padding: 0.25rem 0.6rem; border-radius: 4px; font-size: 0.75rem; font-weight: 700; }
    </style>
</head>
<body>
    <div class="tool-container">
        <?php if (empty($tokenData)): ?>
            <div class="alert alert-danger">
                <h3>⚠️ Missing or Invalid LTI Launch Token</h3>
                <p>No valid LTI 1.3 <code>id_token</code> was supplied in this request.</p>
            </div>
        <?php else: 
            $p = $tokenData['payload'];
            $ags = $p['https://purl.imsglobal.org/spec/lti-ags/claim/endpoint'] ?? [];
            $resourceLink = $p['https://purl.imsglobal.org/spec/lti/claim/resource_link'] ?? [];
            $cmId = (int)preg_replace('/^link_/', '', $resourceLink['id'] ?? '0');
            $taskTitle = htmlspecialchars($resourceLink['title'] ?? 'Virtual Lab Task');
            $taskDescription = htmlspecialchars($resourceLink['description'] ?? 'Complete the lab exercise below to earn credit in the LMS gradebook.');
            $userId = (int)($p['sub'] ?? 1);
        ?>
            <div class="tool-header">
                <div class="tool-badge">
                    <span>☁️</span>
                    <h3>Cloud Sandbox Virtual Lab (External Tool Provider)</h3>
                </div>
                <span class="badge badge-success">LTI 1.3 Session Authenticated</span>
            </div>

            <div class="tool-welcome-callout">
                <p>Welcome, <strong><?= htmlspecialchars($p['name'] ?? 'User') ?></strong> (<?= htmlspecialchars($p['email'] ?? '') ?>)!</p>
                <p class="text-sm">Course: <strong><?= htmlspecialchars($p['https://purl.imsglobal.org/spec/lti/claim/context']['title'] ?? '') ?></strong> | Role: <?= htmlspecialchars($p['https://purl.imsglobal.org/spec/lti/claim/roles'][0] ?? '') ?></p>
            </div>

            <div class="tool-lab-exercise">
                <h4>Virtual Lab Task: <?= $taskTitle ?></h4>
                <p><?= $taskDescription ?></p>

                <div class="terminal-mock">
                    <div class="terminal-bar">bash - sandbox@node-01:~</div>
                    <div class="terminal-content">
                        $ kubectl get pods -n streaming<br>
                        NAME READY STATUS RESTARTS AGE<br>
                        kafka-broker-0 1/1 Running 0 4m<br>
                        kafka-broker-1 1/1 Running 0 4m<br>
                        kafka-broker-2 1/1 Running 0 4m<br>
                        $ ./benchmark-throughput.sh --partitions=12<br>
                        Benchmark finished: 154,200 msg/sec. Latency p99: 1.4ms.
                    </div>
                </div>

                <div class="ags-grade-return-card">
                    <h4>📡 LTI Advantage Assignment & Grade Service (AGS)</h4>
                    <p>Transmit lab grade directly to the LMS Gradebook via AGS REST API:</p>

                    <div class="ags-form-row">
                        <label>Lab Performance Score (0 - 100):</label>
                        <input type="number" id="ags-score-val" value="95" min="0" max="100" class="form-input" style="width: 100px;">
                        <button class="btn btn-primary" id="ags-submit-button"
                                data-cm-id="<?= $cmId ?>" data-user-id="<?= $userId ?>">
                            Submit Score via AGS
                        </button>
                    </div>

                    <div id="ags-response-box" class="ags-response" style="display:none;"></div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script nonce="<?= $nonce ?>">
        function submitAgsGrade(cmId, userId) {
            const score = parseFloat(document.getElementById('ags-score-val').value) || 0;
            const respBox = document.getElementById('ags-response-box');
            respBox.style.display = 'block';
            respBox.className = 'ags-response info';
            respBox.innerText = 'Calling LMS AGS endpoint /api/lti/ags/scores...';

            fetch('/api/lti/ags/scores', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    cm_id: cmId,
                    user_id: userId,
                    scoreGiven: score,
                    scoreMaximum: 100,
                    comment: 'Successfully executed cluster benchmark in virtual lab.'
                })
            })
            .then(res => res.json())
            .then(data => {
                respBox.className = 'ags-response success';
                respBox.innerHTML = `<strong>✓ AGS Score Accepted!</strong> Recorded ${data.score_percent}% in LMS gradebook. Course completion and prerequisites updated.`;
            })
            .catch(err => {
                respBox.className = 'ags-response danger';
                respBox.innerText = 'Error submitting score via AGS.';
            });
        }

        document.getElementById('ags-submit-button')?.addEventListener('click', event => {
            submitAgsGrade(
                Number(event.currentTarget.dataset.cmId),
                Number(event.currentTarget.dataset.userId)
            );
        });
    </script>
</body>
</html>

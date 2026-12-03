<?php
declare(strict_types=1);

function extractJsFunction(string $source, string $name): string
{
    $start = strpos($source, "function {$name}(");
    if ($start === false) throw new RuntimeException("Missing JavaScript function: {$name}");
    $brace = strpos($source, '{', $start);
    $depth = 0;
    for ($i = $brace, $length = strlen($source); $i < $length; $i++) {
        if ($source[$i] === '{') $depth++;
        if ($source[$i] === '}' && --$depth === 0) return substr($source, $start, $i - $start + 1);
    }
    throw new RuntimeException("Unclosed JavaScript function: {$name}");
}

$source = file_get_contents(__DIR__ . '/../views/admin.php');
$functions = '';
foreach (['escapeHtml', 'renderConditions', 'serializeConditions', 'loadConditions', 'onCompletionChange', 'onModtypeChange', 'addQuizQuestion', 'quizOptionHtml', 'collectQuizData'] as $name) {
    $functions .= extractJsFunction($source, $name) . "\n";
}
?><!doctype html>
<html lang="en">
<meta charset="utf-8">
<title>Quiz editor browser regression test</title>
<body>
<div id="quiz-questions-list"></div>
<div id="activity-conditions-list"></div>
<input id="activity-availability">
<select id="activity-modname"><option value="quiz" selected>Quiz</option></select>
<select id="activity-completion"><option value="0" selected>None</option><option value="2">Automatic</option></select>
<input type="checkbox" id="activity-completionview">
<input type="checkbox" id="activity-completiongrade">
<div id="completion-criteria-group"></div><div id="passing-grade-row"></div>
<div id="youtube-url-group"></div><div id="page-content-group"></div><div id="resource-group"></div>
<div id="h5p-group"></div><div id="scorm-group"></div><div id="lti-group"></div><div id="imscp-group"></div><div id="quiz-group"></div>
<pre id="result">RUNNING</pre>
<script>
const state = { activities: [], cohorts: [] };
const conditionState = { section: [], activity: [] };
const conditionRoots = { section: { op: '&' }, activity: { op: '&' } };
const MOD_GROUPS = { url:'youtube-url-group', page:'page-content-group', resource:'resource-group', h5pactivity:'h5p-group', scorm:'scorm-group', lti:'lti-group', imscp:'imscp-group', quiz:'quiz-group' };
let quizQuestionCount = 0;
<?= $functions ?>

const originalAvailability = JSON.stringify({ op: '|', c: [{ op: '&', c: [{ type: 'date', d: '>=', t: 1 }], showc: [false] }], showc: [false], custom: 'keep' });
addQuizQuestion({ q: 'Line one\nLine two', opts: ['Yes\nNo', 'Maybe'], a: 1 });
loadConditions('activity', originalAvailability);
onModtypeChange(false);
const collected = collectQuizData()[0];
const passed = collected.q === 'Line one\nLine two'
    && collected.opts[0] === 'Yes\nNo'
    && collected.a === 1
    && document.getElementById('activity-availability').value === originalAvailability
    && document.getElementById('activity-completion').value === '0'
    && document.getElementById('activity-completiongrade').checked === false;
document.getElementById('result').textContent = passed ? 'PASS' : JSON.stringify({ collected, availability: document.getElementById('activity-availability').value, completion: document.getElementById('activity-completion').value });
</script>
</body>
</html>

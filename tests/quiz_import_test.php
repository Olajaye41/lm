<?php
spl_autoload_register(function ($class) {
    if (str_starts_with($class, 'App\\')) require __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
});
use App\Learning\QuizImport;
function checkImport($value, $message) { if (!$value) throw new RuntimeException($message); }
$csv = "\xEF\xBB\xBFquestion,option_1,option_2,option_3,correct_answer\r\n\"Which, one?\",First,Second,,2\r\n";
$questions = QuizImport::parse($csv, 'csv');
checkImport($questions === [['q' => 'Which, one?', 'opts' => ['First', 'Second'], 'a' => 1]], 'CSV maps one-based answers and optional trailing options.');
checkImport(QuizImport::parse(json_encode($questions), 'json') === $questions, 'Native question JSON round trips.');
checkImport(QuizImport::parse("question,option_1,option_2,correct_answer\n\"Line one\nLine two\",Yes,No,1", 'csv')[0]['q'] === "Line one\nLine two", 'Quoted multiline CSV is supported.');
foreach ([
    ["question,option_1,option_2,correct_answer\nQ,A,B,3", 'csv'],
    ["question,option_1,option_2,correct_answer\nQ,A,A,1", 'csv'],
    ["question,option_1,option_2,correct_answer\nQ,A,,1", 'csv'],
    ["question,option_1,option_2,correct_answer\n\"Unclosed,A,B,1", 'csv'],
    ['[]', 'json'], ['{}', 'json'], ['{"questions":[]}', 'json'],
    [json_encode([['q'=>'Q','opts'=>['A','B'],'a'=>'0']]), 'json'],
    ['[{"q":"Unsafe\\u0000text","opts":["A","B"],"a":0}]', 'json'],
    [json_encode(array_fill(0,501,['q'=>'Q','opts'=>['A','B'],'a'=>0])), 'json'],
    [str_repeat('x', 1048577), 'csv'],
] as [$input, $format]) {
    try { QuizImport::parse($input, $format); throw new RuntimeException('Invalid import was accepted.'); }
    catch (InvalidArgumentException $expected) {}
}
checkImport(count(QuizImport::parse(file_get_contents(__DIR__.'/../public/templates/quiz-import.csv'), 'csv')) === 2, 'CSV template is valid.');
checkImport(count(QuizImport::parse(file_get_contents(__DIR__.'/../public/templates/quiz-import.json'), 'json')) === 2, 'JSON template is valid.');

class QuizSchemaProbe extends PDO {
    public string $capturedSql = '';
    public function __construct() {}
    public function getAttribute(int $attribute): mixed { return 'mysql'; }
    public function exec(string $statement): int|false {
        $this->capturedSql = $statement;
        throw new RuntimeException('schema captured');
    }
}
$schemaProbe = new QuizSchemaProbe();
try { \App\Migrations\Schema::createTables($schemaProbe); }
catch (RuntimeException $error) { checkImport($error->getMessage() === 'schema captured', 'Unexpected schema probe failure.'); }
checkImport(str_contains($schemaProbe->capturedSql, "extra_data MEDIUMTEXT DEFAULT '{}'"), 'MySQL stores large quiz payloads in MEDIUMTEXT.');

// Exercise real authorization, CSRF and save-time validation without HTTP or production data.
class QuizResponse extends RuntimeException {
    public function __construct(public array $data, public int $status) { parent::__construct('Response'); }
}
class QuizTestController extends \App\Controllers\AdminController {
    protected function jsonResponse(array $data, int $status = 200): void { throw new QuizResponse($data, $status); }
}
function callQuizEndpoint(callable $action, int $expected): array {
    try { $action(); throw new RuntimeException('Expected endpoint response.'); }
    catch (QuizResponse $result) { checkImport($result->status === $expected, 'Unexpected HTTP status: '.$result->status); return $result->data; }
}
ini_set('session.save_path', sys_get_temp_dir());
\App\Auth::init();
$_SERVER['REQUEST_URI'] = '/api/admin/quizzes/import-preview';
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
\App\Database::setInstance($db);
\App\Migrations\Schema::createTables($db);
$db->exec("INSERT INTO users (id,username,fullname,email) VALUES (1,'student','Student','student@example.test'),(2,'admin','Admin','admin@example.test')");
$controller = new QuizTestController();
$_SESSION['user_id'] = 1;
callQuizEndpoint(fn() => $controller->previewQuizImport(), 403);
$_SESSION['user_id'] = 2;
callQuizEndpoint(fn() => $controller->previewQuizImport(), 403);
$_POST = ['_csrf'=>$_SESSION['csrf_token'], 'name'=>'Quiz', 'modname'=>'quiz', 'course_id'=>1, 'section_id'=>1,
    'extra_data'=>json_encode(['questions'=>[['q'=>'Q','opts'=>['A','B'],'a'=>9]]])];
callQuizEndpoint(fn() => $controller->saveActivity(), 422);
checkImport((int)$db->query('SELECT COUNT(*) FROM course_modules')->fetchColumn() === 0, 'Invalid quiz writes nothing.');
$_POST['extra_data'] = json_encode(['questions'=>$questions]);
$created = callQuizEndpoint(fn() => $controller->saveActivity(), 200);
$stored = json_decode($db->query('SELECT extra_data FROM course_modules')->fetchColumn(), true);
checkImport($stored['questions'] === $questions, 'Validated imports persist with the correct answer mapping.');

// Updating an activity through an editor that omits visibility must not publish it.
$db->exec('UPDATE course_modules SET visible = 0 WHERE id = '.(int)$created['id']);
$_POST['id'] = $created['id'];
unset($_POST['visible']);
callQuizEndpoint(fn() => $controller->saveActivity(), 200);
checkImport((int)$db->query('SELECT visible FROM course_modules WHERE id = '.(int)$created['id'])->fetchColumn() === 0, 'Editing preserves hidden visibility when visible is omitted.');

// Replayed creates from the same editor request must return the original row.
unset($_POST['id']);
$_POST['name'] = 'Idempotent quiz';
$_POST['request_key'] = 'quiz-import-test-request-1';
$firstReplay = callQuizEndpoint(fn() => $controller->saveActivity(), 200);
$secondReplay = callQuizEndpoint(fn() => $controller->saveActivity(), 200);
checkImport($firstReplay['id'] === $secondReplay['id'], 'A repeated create returns the original activity.');
checkImport((int)$db->query("SELECT COUNT(*) FROM course_modules WHERE name = 'Idempotent quiz'")->fetchColumn() === 1, 'A repeated create writes only one activity.');
session_destroy();
echo "Quiz import tests passed.\n";

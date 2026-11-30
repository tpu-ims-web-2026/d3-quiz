<?php
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if (!$user || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$pdo = db();
$quizId = (int)($_POST['quiz_id'] ?? 0);
$userAnswers = $_POST['answers'] ?? [];

$stmt = $pdo->prepare("SELECT id, correct_option FROM questions WHERE quiz_id = ?");
$stmt->execute([$quizId]);
$questions = $stmt->fetchAll();

$total = count($questions);
$score = 0;

foreach ($questions as $q) {
    $qid = $q['id'];
    if (isset($userAnswers[$qid]) && $userAnswers[$qid] === $q['correct_option']) {
        $score++;
    }
}

$title = "Quiz Result";
require_once __DIR__ . '/includes/header.php';
?>

<h1>Quiz Completed!</h1>
<p>Your Score: <strong><?= $score ?> / <?= $total ?></strong></p>
<a href="index.php">Back to Quizzes</a>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

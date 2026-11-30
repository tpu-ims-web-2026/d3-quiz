<?php
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$pdo = db();
$quizId = (int)($_GET['quiz_id'] ?? 0);
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $questionText = trim($_POST['question_text'] ?? '');
    $optA = trim($_POST['option_a'] ?? '');
    $optB = trim($_POST['option_b'] ?? '');
    $optC = trim($_POST['option_c'] ?? '');
    $optD = trim($_POST['option_d'] ?? '');
    $correct = $_POST['correct_option'] ?? 'a';

    if ($questionText !== '' && $optA !== '' && $optB !== '' && $optC !== '' && $optD !== '') {
        $stmt = $pdo->prepare("INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$quizId, $questionText, $optA, $optB, $optC, $optD, $correct]);
        $message = "Question added!";
    }
}

$title = "Add Questions";
require_once __DIR__ . '/includes/header.php';
?>

<h1>Add Question to Quiz #<?= $quizId ?></h1>
<?php if ($message): ?><p style="color:green;"><?= htmlspecialchars($message) ?></p><?php endif; ?>

<form method="post">
    <label>Question Text</label><br>
    <input type="text" name="question_text" required style="width:100%;"><br><br>

    <label>Option A</label><br>
    <input type="text" name="option_a" required><br><br>

    <label>Option B</label><br>
    <input type="text" name="option_b" required><br><br>

    <label>Option C</label><br>
    <input type="text" name="option_c" required><br><br>

    <label>Option D</label><br>
    <input type="text" name="option_d" required><br><br>

    <label>Correct Answer</label><br>
    <select name="correct_option">
        <option value="a">Option A</option>
        <option value="b">Option B</option>
        <option value="c">Option C</option>
        <option value="d">Option D</option>
    </select><br><br>

    <button type="submit">Add Question</button>
    <a href="index.php">Finish & Go Home</a>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

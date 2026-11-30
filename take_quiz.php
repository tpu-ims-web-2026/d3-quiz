<?php
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if (!$user) {
    header('Location: login.php');
    exit;
}

$pdo = db();
$quizId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
$stmt->execute([$quizId]);
$quiz = $stmt->fetch();

$title = "Take Quiz";
require_once __DIR__ . '/includes/header.php';

if (!$quiz) {
    echo "<p>Quiz not found.</p>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$qStmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
$qStmt->execute([$quizId]);
$questions = $qStmt->fetchAll();
?>

<h1><?= htmlspecialchars($quiz['title']) ?></h1>
<p><?= htmlspecialchars($quiz['description']) ?></p>

<form method="post" action="result.php">
    <input type="hidden" name="quiz_id" value="<?= $quizId ?>">
    <?php foreach ($questions as $index => $q): ?>
        <div style="margin-bottom: 20px;">
            <p><strong><?= ($index + 1) . ". " . htmlspecialchars($q['question_text']) ?></strong></p>
            <label><input type="radio" name="answers[<?= $q['id'] ?>]" value="a" required> <?= htmlspecialchars($q['option_a']) ?></label><br>
            <label><input type="radio" name="answers[<?= $q['id'] ?>]" value="b"> <?= htmlspecialchars($q['option_b']) ?></label><br>
            <label><input type="radio" name="answers[<?= $q['id'] ?>]" value="c"> <?= htmlspecialchars($q['option_c']) ?></label><br>
            <label><input type="radio" name="answers[<?= $q['id'] ?>]" value="d"> <?= htmlspecialchars($q['option_d']) ?></label>
        </div>
    <?php endforeach; ?>
    <button type="submit">Submit Quiz</button>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

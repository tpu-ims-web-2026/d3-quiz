<?php
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quizTitle = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($quizTitle !== '') {
        $stmt = $pdo->prepare("INSERT INTO quizzes (title, description, created_by) VALUES (?, ?, ?)");
        $stmt->execute([$quizTitle, $description, $user['id']]);
        $newQuizId = $pdo->lastInsertId();
        header("Location: add_questions.php?quiz_id=" . $newQuizId);
        exit;
    }
}

$title = "Create Quiz";
require_once __DIR__ . '/includes/header.php';
?>

<h1>Create a New Quiz</h1>
<form method="post">
    <label>Quiz Title</label><br>
    <input type="text" name="title" required><br><br>

    <label>Description</label><br>
    <textarea name="description" rows="3"></textarea><br><br>

    <button type="submit">Save & Add Questions</button>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>s
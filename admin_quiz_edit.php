<?php
require_once 'includes/auth.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$s = db()->prepare('SELECT * FROM quizzes WHERE id = ?');
$s->execute([$id]);
$quiz = $s->fetch();
if (!$quiz) { http_response_code(404); exit('Quiz not found.'); }

$errors = [];
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $t = trim($_POST['title'] ?? '');
        $d = trim($_POST['description'] ?? '');
        if ($t === '' || mb_strlen($t) > 120) $errors[] = 'Enter a title (max 120 characters).';
        if (mb_strlen($d) > 300)              $errors[] = 'Description is too long (max 300 characters).';
        if (!$errors) {
            $s = db()->prepare('UPDATE quizzes SET title = ?, description = ? WHERE id = ?');
            $s->execute([$t, $d, $id]);
            $quiz['title'] = $t;
            $quiz['description'] = $d;
            $saved = true;
        }
    } elseif ($action === 'delete_question') {
        $s = db()->prepare('DELETE FROM questions WHERE id = ? AND quiz_id = ?');
        $s->execute([(int)($_POST['question_id'] ?? 0), $id]);
        header('Location: admin_quiz_edit.php?id=' . $id);
        exit;
    }
}

$s = db()->prepare('SELECT id, question_text, correct_option FROM questions WHERE quiz_id = ? ORDER BY id');
$s->execute([$id]);
$questions = $s->fetchAll();

$title = 'Edit quiz';
include 'includes/header.php';
?>
<a class="back" href="admin_quizzes.php">&larr; All quizzes</a>
<h1>Edit quiz</h1>

<?php foreach ($errors as $err): ?><div class="msg error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
<?php if ($saved): ?><div class="msg ok">Quiz saved.</div><?php endif; ?>
<form class="card" method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="save">
  <label for="title">Title</label>
  <input type="text" id="title" name="title" value="<?= e($quiz['title']) ?>" required>
  <label for="description">Description</label>
  <input type="text" id="description" name="description" value="<?= e($quiz['description']) ?>">
  <button type="submit">Save changes</button>
</form>

<div class="item" style="margin:22px 0 10px">
  <h2 style="margin:0">Questions (<?= count($questions) ?>)</h2>
  <a class="btn" style="margin:0" href="admin_question.php?quiz_id=<?= $id ?>">Add question</a>
</div>

<?php if (!$questions): ?><div class="card muted">No questions yet. Add the first one.</div><?php endif; ?>
<?php foreach ($questions as $i => $q): ?>
  <div class="card item">
    <div>
      <h3><?= ($i + 1) ?>. <?= e($q['question_text']) ?></h3>
      <div class="muted">Correct answer: <?= e(strtoupper($q['correct_option'])) ?></div>
    </div>
    <div class="actions">
      <a class="btn ghost" href="admin_question.php?quiz_id=<?= $id ?>&amp;id=<?= (int)$q['id'] ?>">Edit</a>
      <form class="inline" method="post" onsubmit="return confirm('Delete this question?');">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete_question">
        <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
        <button class="danger" type="submit">Delete</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>

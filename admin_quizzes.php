<?php
require_once 'includes/auth.php';
require_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $t = trim($_POST['title'] ?? '');
        $d = trim($_POST['description'] ?? '');
        if ($t === '' || mb_strlen($t) > 120) $errors[] = 'Enter a title (max 120 characters).';
        if (mb_strlen($d) > 300)              $errors[] = 'Description is too long (max 300 characters).';
        if (!$errors) {
            $s = db()->prepare('INSERT INTO quizzes (title, description, created_by) VALUES (?, ?, ?)');
            $s->execute([$t, $d, current_user()['id']]);
            header('Location: admin_quiz_edit.php?id=' . db()->lastInsertId());
            exit;
        }
    } elseif ($action === 'delete') {
        $s = db()->prepare('DELETE FROM quizzes WHERE id = ?');
        $s->execute([(int)($_POST['id'] ?? 0)]);
        header('Location: admin_quizzes.php');
        exit;
    }
}

$quizzes = db()->query(
    'SELECT q.id, q.title, q.description,
            (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS qcount
     FROM quizzes q ORDER BY q.id DESC'
)->fetchAll();

$title = 'Manage quizzes';
include 'includes/header.php';
?>
<h1>Manage quizzes</h1>
<p class="muted">Create a quiz, then add its questions.</p>

<?php foreach ($errors as $err): ?><div class="msg error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
<form class="card" method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="create">
  <label for="title">New quiz title</label>
  <input type="text" id="title" name="title" required>
  <label for="description">Description (optional)</label>
  <input type="text" id="description" name="description">
  <button type="submit">Create quiz</button>
</form>

<?php if (!$quizzes): ?>
  <div class="card muted">No quizzes yet.</div>
<?php endif; ?>
<?php foreach ($quizzes as $q): ?>
  <div class="card item">
    <div>
      <h3><?= e($q['title']) ?></h3>
      <div class="muted"><?= (int)$q['qcount'] ?> questions</div>
    </div>
    <div class="actions">
      <a class="btn ghost" href="admin_quiz_edit.php?id=<?= (int)$q['id'] ?>">Edit</a>
      <form class="inline" method="post" onsubmit="return confirm('Delete this quiz and all its questions?');">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
        <button class="danger" type="submit">Delete</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>

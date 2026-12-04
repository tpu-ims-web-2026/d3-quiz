<?php
require_once 'includes/auth.php';
require_admin();
$errors = [];
$newTitle = '';
$newDesc  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $newTitle = trim($_POST['title'] ?? '');
        $newDesc  = trim($_POST['description'] ?? '');
        if ($newTitle === '' || mb_strlen($newTitle) > 120) {
            $errors[] = 'Enter a title (max 120 characters).';
        }
        if (mb_strlen($newDesc) > 300) {
            $errors[] = 'Description is too long (max 300 characters).';
        }

        $coverPath = null;
        if (!$errors && isset($_FILES['cover_image'])) {
            $uploadErr = null;
            $coverPath = upload_cover_image($_FILES['cover_image'], $uploadErr);
            if ($uploadErr !== null) {
                $errors[] = $uploadErr;
            }
        }

        if (!$errors) {
            $s = db()->prepare('INSERT INTO quizzes (title, description, cover_image, created_by) VALUES (?, ?, ?, ?)');
            $s->execute([$newTitle, $newDesc, $coverPath, current_user()['id']]);
            header('Location: admin_quiz_edit.php?id=' . db()->lastInsertId());
            exit;
        }
    } elseif ($action === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        $s = db()->prepare('SELECT cover_image FROM quizzes WHERE id = ?');
        $s->execute([$delId]);
        $row = $s->fetch();

        $s = db()->prepare('DELETE FROM quizzes WHERE id = ?');
        $s->execute([$delId]);
        if ($row) {
            delete_cover_image($row['cover_image'] ?? null);
        }
        header('Location: admin_quizzes.php');
        exit;
    }
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT q.id, q.title, q.description, q.cover_image,
               (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS qcount,
               (SELECT COUNT(*) FROM attempts WHERE quiz_id = q.id) AS acount
        FROM quizzes q';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE q.title LIKE ? OR q.description LIKE ?';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY q.id DESC';
$s = db()->prepare($sql);
$s->execute($params);
$quizzes = $s->fetchAll();

$title = 'Manage quizzes';
include 'includes/header.php';
?>
<h1>Manage quizzes</h1>
<p class="muted">Create a quiz, optionally upload a cover image (max 1 MB), then add its questions.</p>

<?php foreach ($errors as $err): ?><div class="msg error" role="alert"><?= e($err) ?></div><?php endforeach; ?>

<form class="card" method="post" enctype="multipart/form-data" data-validate="quiz" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="create">

  <div class="label-row">
    <label for="title">New quiz title</label>
    <span class="char-count" id="title-count">0/120</span>
  </div>
  <input type="text" id="title" name="title" value="<?= e($newTitle) ?>" maxlength="120" data-char-target="title-count" data-maxlength="120" required>

  <div class="label-row">
    <label for="description">Description (optional)</label>
    <span class="char-count" id="desc-count">0/300</span>
  </div>
  <input type="text" id="description" name="description" value="<?= e($newDesc) ?>" maxlength="300" data-char-target="desc-count" data-maxlength="300">

  <label for="cover_image">Cover image (optional, JPG/PNG/GIF/WEBP, max 1 MB)</label>
  <input type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="cover-preview" data-error-target="cover-error">
  <div id="cover-error" class="field-error" data-keep="1"></div>
  <img id="cover-preview" class="cover-preview" alt="Selected cover preview">

  <button type="submit">Create quiz</button>
</form>

<form class="card search-bar" method="get" action="admin_quizzes.php">
  <input type="text" id="live-filter" name="q" value="<?= e($search) ?>" placeholder="Search quizzes..." aria-label="Search quizzes">
  <button type="submit">Search</button>
  <?php if ($search !== ''): ?>
    <a class="btn ghost" href="admin_quizzes.php">Reset</a>
  <?php endif; ?>
</form>

<?php if (!$quizzes): ?>
  <div class="card muted">No quizzes yet.</div>
<?php endif; ?>
<div id="live-filter-empty" class="card muted is-hidden">No quizzes match your filter.</div>

<?php foreach ($quizzes as $q): ?>
  <div class="card item quiz-item" data-search="<?= e($q['title'] . ' ' . $q['description']) ?>">
    <div class="item-main">
      <?php if (!empty($q['cover_image']) && is_file(__DIR__ . '/' . $q['cover_image'])): ?>
        <img class="cover-thumb" src="<?= e($q['cover_image']) ?>" alt="<?= e($q['title']) ?> cover">
      <?php endif; ?>
      <div>
        <h3><?= e($q['title']) ?></h3>
        <div class="muted"><?= (int)$q['qcount'] ?> questions &middot; <?= (int)$q['acount'] ?> attempts</div>
      </div>
    </div>
    <div class="actions">
      <a class="btn ghost" href="admin_quiz_edit.php?id=<?= (int)$q['id'] ?>">Edit</a>
      <form class="inline" method="post" data-confirm="Delete this quiz and all its questions?">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
        <button class="danger" type="submit">Delete</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>

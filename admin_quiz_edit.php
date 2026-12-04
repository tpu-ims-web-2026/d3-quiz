<?php
require_once 'includes/auth.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$s = db()->prepare('SELECT * FROM quizzes WHERE id = ?');
$s->execute([$id]);
$quiz = $s->fetch();
if (!$quiz) {
    http_response_code(404);
    exit('Quiz not found.');
}

$errors = [];
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $t = trim($_POST['title'] ?? '');
        $d = trim($_POST['description'] ?? '');
        $removeCover = isset($_POST['remove_cover']) && $_POST['remove_cover'] === '1';

        if ($t === '' || mb_strlen($t) > 120) {
            $errors[] = 'Enter a title (max 120 characters).';
        }
        if (mb_strlen($d) > 300) {
            $errors[] = 'Description is too long (max 300 characters).';
        }

        $newCover = $quiz['cover_image'];
        if (!$errors && isset($_FILES['cover_image']) && ($_FILES['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadErr = null;
            $uploaded = upload_cover_image($_FILES['cover_image'], $uploadErr);
            if ($uploadErr !== null) {
                $errors[] = $uploadErr;
            } else {
                $newCover = $uploaded;
            }
        } elseif (!$errors && $removeCover) {
            $newCover = null;
        }

        if (!$errors) {
            $oldCover = $quiz['cover_image'];
            $s = db()->prepare('UPDATE quizzes SET title = ?, description = ?, cover_image = ? WHERE id = ?');
            $s->execute([$t, $d, $newCover, $id]);
            if ($oldCover && $oldCover !== $newCover) {
                delete_cover_image($oldCover);
            }
            $quiz['title'] = $t;
            $quiz['description'] = $d;
            $quiz['cover_image'] = $newCover;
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

<form class="card" method="post" enctype="multipart/form-data" data-validate="quiz" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="save">

  <div class="label-row">
    <label for="title">Title</label>
    <span class="char-count" id="title-count">0/120</span>
  </div>
  <input type="text" id="title" name="title" value="<?= e($quiz['title']) ?>" maxlength="120" data-char-target="title-count" data-maxlength="120" required>

  <div class="label-row">
    <label for="description">Description</label>
    <span class="char-count" id="desc-count">0/300</span>
  </div>
  <input type="text" id="description" name="description" value="<?= e($quiz['description']) ?>" maxlength="300" data-char-target="desc-count" data-maxlength="300">

  <label for="cover_image">Cover image (JPG/PNG/GIF/WEBP, max 1 MB)</label>
  <?php if (!empty($quiz['cover_image']) && is_file(__DIR__ . '/' . $quiz['cover_image'])): ?>
    <div style="margin-bottom:8px">
      <img class="cover-banner" style="max-width:260px;max-height:160px" src="<?= e($quiz['cover_image']) ?>" alt="Current cover">
      <label class="checkbox-row">
        <input type="checkbox" name="remove_cover" value="1">
        <span>Remove current cover image</span>
      </label>
    </div>
  <?php endif; ?>
  <input type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="cover-preview" data-error-target="cover-error">
  <div id="cover-error" class="field-error" data-keep="1"></div>
  <img id="cover-preview" class="cover-preview" alt="New cover preview">

  <button type="submit">Save changes</button>
</form>

<div class="toolbar" style="margin:22px 0 10px">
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
      <form class="inline" method="post" data-confirm="Delete this question?">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete_question">
        <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
        <button class="danger" type="submit">Delete</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>

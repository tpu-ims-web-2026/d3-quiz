<?php
require_once 'includes/auth.php';
require_admin();

$quiz_id = (int)($_GET['quiz_id'] ?? 0);
$qid     = (int)($_GET['id'] ?? 0);

$s = db()->prepare('SELECT id, title FROM quizzes WHERE id = ?');
$s->execute([$quiz_id]);
$quiz = $s->fetch();
if (!$quiz) {
    http_response_code(404);
    exit('Quiz not found.');
}

$q = [
    'question_text'  => '',
    'option_a'       => '',
    'option_b'       => '',
    'option_c'       => '',
    'option_d'       => '',
    'correct_option' => 'a',
];
if ($qid) {
    $s = db()->prepare('SELECT * FROM questions WHERE id = ? AND quiz_id = ?');
    $s->execute([$qid, $quiz_id]);
    $row = $s->fetch();
    if (!$row) {
        http_response_code(404);
        exit('Question not found.');
    }
    $q = $row;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['question_text', 'option_a', 'option_b', 'option_c', 'option_d'] as $f) {
        $q[$f] = trim($_POST[$f] ?? '');
    }
    $q['correct_option'] = $_POST['correct_option'] ?? '';

    if ($q['question_text'] === '' || mb_strlen($q['question_text']) > 300) {
        $errors[] = 'Enter the question (max 300 characters).';
    }
    foreach (['a', 'b', 'c', 'd'] as $l) {
        $v = $q['option_' . $l];
        if ($v === '' || mb_strlen($v) > 150) {
            $errors[] = 'Option ' . strtoupper($l) . ' is required (max 150 characters).';
        }
    }
    if (!in_array($q['correct_option'], ['a', 'b', 'c', 'd'], true)) {
        $errors[] = 'Choose the correct answer.';
    }

    if (!$errors) {
        $vals = [$q['question_text'], $q['option_a'], $q['option_b'], $q['option_c'], $q['option_d'], $q['correct_option']];
        if ($qid) {
            $s = db()->prepare('UPDATE questions SET question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=? WHERE id=? AND quiz_id=?');
            $s->execute(array_merge($vals, [$qid, $quiz_id]));
        } else {
            $s = db()->prepare('INSERT INTO questions (question_text, option_a, option_b, option_c, option_d, correct_option, quiz_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $s->execute(array_merge($vals, [$quiz_id]));
        }
        header('Location: admin_quiz_edit.php?id=' . $quiz_id);
        exit;
    }
}

$title = $qid ? 'Edit question' : 'Add question';
include 'includes/header.php';
?>
<a class="back" href="admin_quiz_edit.php?id=<?= $quiz_id ?>">&larr; <?= e($quiz['title']) ?></a>
<h1><?= $qid ? 'Edit question' : 'Add question' ?></h1>

<?php foreach ($errors as $err): ?><div class="msg error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
<form class="card" method="post" data-validate="question" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <div class="label-row">
    <label for="question_text">Question</label>
    <span class="char-count" id="question-count">0/300</span>
  </div>
  <input type="text" id="question_text" name="question_text" value="<?= e($q['question_text']) ?>" maxlength="300" data-char-target="question-count" data-maxlength="300" required>

  <label>Options (select the correct one)</label>
  <?php foreach (['a', 'b', 'c', 'd'] as $l): ?>
    <div class="opt-row">
      <input type="radio" name="correct_option" value="<?= $l ?>" <?= $q['correct_option'] === $l ? 'checked' : '' ?> aria-label="Option <?= strtoupper($l) ?> is correct">
      <input type="text" name="option_<?= $l ?>" value="<?= e($q['option_' . $l]) ?>" maxlength="150" placeholder="Option <?= strtoupper($l) ?>" aria-label="Option <?= strtoupper($l) ?>" required>
    </div>
  <?php endforeach; ?>

  <button type="submit"><?= $qid ? 'Save question' : 'Add question' ?></button>
</form>
<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/auth.php';
require_login();

$uid = current_user()['id'];
$id  = (int)($_GET['id'] ?? 0);

$s = db()->prepare('SELECT id, title, description, cover_image FROM quizzes WHERE id = ?');
$s->execute([$id]);
$quiz = $s->fetch();
if (!$quiz) {
    http_response_code(404);
    exit('Quiz not found.');
}

// SIGNATURE RULE (check 1 of 2): a member can take each quiz only once.
$s = db()->prepare('SELECT 1 FROM attempts WHERE user_id = ? AND quiz_id = ?');
$s->execute([$uid, $id]);
if ($s->fetch()) {
    header('Location: result.php?quiz_id=' . $id);
    exit;
}

$s = db()->prepare('SELECT id, question_text, option_a, option_b, option_c, option_d FROM questions WHERE quiz_id = ? ORDER BY id');
$s->execute([$id]);
$questions = $s->fetchAll();
if (!$questions) {
    http_response_code(404);
    exit('This quiz has no questions yet.');
}

$error = '';
$selectedAnswers = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Correct answers are read only on the server and never sent to the browser before submission.
    $s = db()->prepare('SELECT id, correct_option FROM questions WHERE quiz_id = ?');
    $s->execute([$id]);
    $correct = $s->fetchAll(PDO::FETCH_KEY_PAIR);

    $answers = $_POST['answers'] ?? [];
    if (!is_array($answers)) {
        $answers = [];
    }

    $allValid = true;
    $score = 0;
    foreach ($correct as $qid => $right) {
        $chosen = $answers[$qid] ?? '';
        if (!in_array($chosen, ['a', 'b', 'c', 'd'], true)) {
            $allValid = false;
        } else {
            $selectedAnswers[$qid] = $chosen;
            if ($chosen === $right) {
                $score++;
            }
        }
    }

    if (!$allValid) {
        $error = 'Please answer every question before submitting.';
    } else {
        try {
            // SIGNATURE RULE (check 2 of 2): UNIQUE (user_id, quiz_id) in attempts rejects a second attempt.
            $s = db()->prepare('INSERT INTO attempts (user_id, quiz_id, score, total) VALUES (?, ?, ?, ?)');
            $s->execute([$uid, $id, $score, count($correct)]);
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
        }
        header('Location: result.php?quiz_id=' . $id);
        exit;
    }
}

$title = $quiz['title'];
include 'includes/header.php';
?>
<a class="back" href="index.php">&larr; All quizzes</a>
<?php if (!empty($quiz['cover_image']) && is_file(__DIR__ . '/' . $quiz['cover_image'])): ?>
  <img class="cover-banner" src="<?= e($quiz['cover_image']) ?>" alt="<?= e($quiz['title']) ?> cover">
<?php endif; ?>
<h1><?= e($quiz['title']) ?></h1>
<?php if ($quiz['description'] !== ''): ?>
  <p class="muted"><?= e($quiz['description']) ?></p>
<?php endif; ?>
<p class="muted">Answer every question. You cannot retake this quiz.</p>

<?php if ($error): ?><div class="msg error" role="alert"><?= e($error) ?></div><?php endif; ?>

<form method="post" data-validate="take" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <?php foreach ($questions as $i => $q): ?>
    <?php $qid = (int)$q['id']; ?>
    <div class="card q">
      <h3><?= ($i + 1) ?>. <?= e($q['question_text']) ?></h3>
      <?php foreach (['a', 'b', 'c', 'd'] as $l): ?>
        <label class="choice">
          <input type="radio" name="answers[<?= $qid ?>]" value="<?= $l ?>" <?= ($selectedAnswers[$qid] ?? '') === $l ? 'checked' : '' ?> required>
          <span><strong><?= strtoupper($l) ?>.</strong> <?= e($q['option_' . $l]) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <button type="submit">Submit answers</button>
</form>
<?php include 'includes/footer.php'; ?>

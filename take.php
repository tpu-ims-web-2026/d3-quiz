<?php
require_once 'includes/auth.php';
require_login();

$uid = current_user()['id'];
$id  = (int)($_GET['id'] ?? 0);

$s = db()->prepare('SELECT id, title FROM quizzes WHERE id = ?');
$s->execute([$id]);
$quiz = $s->fetch();
if (!$quiz) { http_response_code(404); exit('Quiz not found.'); }

// SIGNATURE RULE (check 1 of 2): a member can take each quiz only once.
$s = db()->prepare('SELECT 1 FROM attempts WHERE user_id = ? AND quiz_id = ?');
$s->execute([$uid, $id]);
if ($s->fetch()) {
    header('Location: result.php?quiz_id=' . $id);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // The correct answers are read here on the server, they are never sent to the browser before submitting.
    $s = db()->prepare('SELECT id, correct_option FROM questions WHERE quiz_id = ?');
    $s->execute([$id]);
    $correct = $s->fetchAll(PDO::FETCH_KEY_PAIR);

    $answers = $_POST['answers'] ?? [];
    $score = 0;
    foreach ($correct as $qid => $right) {
        if (($answers[$qid] ?? '') === $right) $score++;
    }

    try {
        // SIGNATURE RULE (check 2 of 2): the UNIQUE (user_id, quiz_id) key in the attempts table
        // rejects a second attempt even if two requests arrive at the same time.
        $s = db()->prepare('INSERT INTO attempts (user_id, quiz_id, score, total) VALUES (?, ?, ?, ?)');
        $s->execute([$uid, $id, $score, count($correct)]);
    } catch (PDOException $ex) {
        if ($ex->getCode() !== '23000') throw $ex;   // 23000 = duplicate key: already taken
    }
    header('Location: result.php?quiz_id=' . $id);
    exit;
}

$s = db()->prepare('SELECT id, question_text, option_a, option_b, option_c, option_d FROM questions WHERE quiz_id = ? ORDER BY id');
$s->execute([$id]);
$questions = $s->fetchAll();
if (!$questions) { exit('This quiz has no questions yet.'); }

$title = $quiz['title'];
include 'includes/header.php';
?>
<a class="back" href="index.php">&larr; All quizzes</a>
<h1><?= e($quiz['title']) ?></h1>
<p class="muted">Answer every question. You cannot retake this quiz.</p>

<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <?php foreach ($questions as $i => $q): ?>
    <div class="card q">
      <h3><?= ($i + 1) ?>. <?= e($q['question_text']) ?></h3>
      <?php foreach (['a', 'b', 'c', 'd'] as $l): ?>
        <label class="choice">
          <input type="radio" name="answers[<?= (int)$q['id'] ?>]" value="<?= $l ?>" required>
          <span><strong><?= strtoupper($l) ?>.</strong> <?= e($q['option_' . $l]) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <button type="submit" onclick="return confirm('Submit your answers? You cannot retake this quiz.');">Submit answers</button>
</form>
<?php include 'includes/footer.php'; ?>

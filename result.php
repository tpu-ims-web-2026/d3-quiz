<?php
require_once 'includes/auth.php';
require_login();

$uid = current_user()['id'];
$id  = (int)($_GET['quiz_id'] ?? 0);

$s = db()->prepare(
    'SELECT a.score, a.total, a.taken_at, q.title
     FROM attempts a JOIN quizzes q ON q.id = a.quiz_id
     WHERE a.user_id = ? AND a.quiz_id = ?'
);
$s->execute([$uid, $id]);
$attempt = $s->fetch();
if (!$attempt) {                       // no attempt yet: send the user to the quiz
    header('Location: take.php?id=' . $id);
    exit;
}

$s = db()->prepare('SELECT question_text, option_a, option_b, option_c, option_d, correct_option FROM questions WHERE quiz_id = ? ORDER BY id');
$s->execute([$id]);
$questions = $s->fetchAll();

$title = 'Result';
include 'includes/header.php';
?>
<a class="back" href="index.php">&larr; All quizzes</a>
<h1><?= e($attempt['title']) ?></h1>
<div class="card">
  <div class="muted">Your score</div>
  <div class="score"><?= (int)$attempt['score'] ?>/<?= (int)$attempt['total'] ?></div>
    <div class="actions" style="margin-top:12px">
    <a class="btn" href="take.php?id=<?= $id ?>">Retake quiz</a>
    <?php $wrongCount = count($_SESSION['wrong'][$id] ?? []); ?>
    <?php if ($wrongCount > 0): ?>
      <a class="btn" href="take.php?id=<?= $id ?>&retry=1">Retry my wrong answers (<?= $wrongCount ?>)</a>
    <?php endif; ?>
  </div>
  <div class="muted">Taken on <?= e($attempt['taken_at']) ?></div>
</div>

<h2 style="margin:22px 0 10px">Correct answers</h2>
<?php foreach ($questions as $i => $q): ?>
  <div class="card q">
    <h3><?= ($i + 1) ?>. <?= e($q['question_text']) ?></h3>
    <div><strong><?= e(strtoupper($q['correct_option'])) ?>.</strong> <?= e($q['option_' . $q['correct_option']]) ?></div>
  </div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>

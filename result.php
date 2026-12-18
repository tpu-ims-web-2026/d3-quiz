<?php
require_once 'includes/auth.php';
require_login();

$uid = current_user()['id'];
$id  = (int)($_GET['quiz_id'] ?? 0);

$s = db()->prepare(
    'SELECT a.score, a.total, a.taken_at, q.title, q.description
     FROM attempts a
     JOIN quizzes q ON q.id = a.quiz_id
     WHERE a.user_id = ? AND a.quiz_id = ?'
);
$s->execute([$uid, $id]);
$attempt = $s->fetch();
if (!$attempt) {
    header('Location: take.php?id=' . $id);
    exit;
}

$s = db()->prepare('SELECT id, question_text, option_a, option_b, option_c, option_d, correct_option FROM questions WHERE quiz_id = ? ORDER BY id');
$s->execute([$id]);
$questions = $s->fetchAll();

$userAnswers = $_SESSION['last_answers'][$id] ?? [];
$pct = $attempt['total'] > 0 ? round(($attempt['score'] / $attempt['total']) * 100) : 0;
$title = 'Result';
include 'includes/header.php';
?>
<a class="back" href="index.php">&larr; All quizzes</a>
<h1><?= e($attempt['title']) ?></h1>
<div class="card">
  <div class="muted">Your score (<?= (int)$pct ?>%)</div>
  <div class="score"><?= (int)$attempt['score'] ?>/<?= (int)$attempt['total'] ?></div>
  <div class="muted">Taken on <?= e($attempt['taken_at']) ?></div>
  <div class="actions" style="margin-top:12px">
    <a class="btn" href="take.php?id=<?= $id ?>">Retake quiz</a>
  </div>
</div>

<h2>Answer review</h2>
<?php foreach ($questions as $i => $q): ?>
  <?php
    $qid = (int)$q['id'];
    $right = $q['correct_option'];
    $chosen = $userAnswers[$qid] ?? null;
  ?>
  <div class="card q">
    <h3><?= ($i + 1) ?>. <?= e($q['question_text']) ?></h3>
    <?php if ($chosen !== null): ?>
      <?php if ($chosen === $right): ?>
        <div class="msg ok" style="margin-bottom:8px">Your answer: <strong><?= e(strtoupper($chosen)) ?>.</strong> <?= e($q['option_' . $chosen]) ?> &mdash; Correct</div>
      <?php else: ?>
        <div class="msg error" style="margin-bottom:8px">Your answer: <strong><?= e(strtoupper($chosen)) ?>.</strong> <?= e($q['option_' . $chosen]) ?> &mdash; Wrong</div>
      <?php endif; ?>
    <?php endif; ?>
    <div><strong>Correct answer: <?= e(strtoupper($right)) ?>.</strong> <?= e($q['option_' . $right]) ?></div>
  </div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>

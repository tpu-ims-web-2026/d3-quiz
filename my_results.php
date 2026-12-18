<?php
require_once 'includes/auth.php';
require_login();

$uid = current_user()['id'];
$s = db()->prepare(
    'SELECT a.quiz_id, a.score, a.total, a.taken_at, q.title, q.description
     FROM attempts a
     JOIN quizzes q ON q.id = a.quiz_id
     WHERE a.user_id = ?
     ORDER BY a.taken_at DESC'
);
$s->execute([$uid]);
$attempts = $s->fetchAll();

$totalScore = 0;
$totalQuestions = 0;
foreach ($attempts as $row) {
    $totalScore += (int)$row['score'];
    $totalQuestions += (int)$row['total'];
}
$avgPct = $totalQuestions > 0 ? round(($totalScore / $totalQuestions) * 100) : 0;

$title = 'My results';
include 'includes/header.php';
?>
<h1>My results</h1>
<p class="muted">Completed quizzes for <?= e(current_user()['name']) ?>. You can review answers or retake any quiz.</p>

<div class="stats-row">
  <div class="stat-box">
    <div class="muted">Quizzes completed</div>
    <div class="stat-value"><?= count($attempts) ?></div>
  </div>
  <div class="stat-box">
    <div class="muted">Overall accuracy</div>
    <div class="stat-value"><?= (int)$avgPct ?>%</div>
  </div>
</div>

<?php if (!$attempts): ?>
  <div class="card muted">
    You have not completed any quizzes yet. <a href="index.php">Browse quizzes</a>
  </div>
<?php else: ?>
  <?php foreach ($attempts as $a): ?>
    <?php $pct = $a['total'] > 0 ? round(($a['score'] / $a['total']) * 100) : 0; ?>
    <div class="card item">
      <div>
        <h3><?= e($a['title']) ?></h3>
        <div class="muted">Taken on <?= e($a['taken_at']) ?> &middot; <?= (int)$pct ?>%</div>
      </div>
      <div class="actions">
        <span class="badge ok"><?= (int)$a['score'] ?>/<?= (int)$a['total'] ?></span>
        <a class="btn ghost" href="result.php?quiz_id=<?= (int)$a['quiz_id'] ?>">View answers</a>
        <a class="btn" href="take.php?id=<?= (int)$a['quiz_id'] ?>">Retake</a>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>

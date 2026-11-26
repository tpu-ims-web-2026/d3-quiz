<?php
require_once 'includes/auth.php';
$title = 'Home';
$user = current_user();

$quizzes = [];
if ($user) {
    $s = db()->prepare(
        'SELECT q.id, q.title, q.description,
                (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS qcount,
                a.score, a.total
         FROM quizzes q
         LEFT JOIN attempts a ON a.quiz_id = q.id AND a.user_id = ?
         WHERE EXISTS (SELECT 1 FROM questions WHERE quiz_id = q.id)
         ORDER BY q.id DESC'
    );
    $s->execute([$user['id']]);
    $quizzes = $s->fetchAll();
}
include 'includes/header.php';
?>
<h1>Quizzes</h1>
<?php if (!$user): ?>
  <p class="muted">Log in or register to take a quiz.</p>
  <a class="btn" href="login.php">Log in</a>
<?php else: ?>
  <?php if ($user['role'] === 'admin'): ?>
    <a class="btn" href="admin_quizzes.php" style="margin:0 0 16px">Manage quizzes</a>
  <?php endif; ?>
  <p class="muted">You can take each quiz only once.</p>
  <?php if (!$quizzes): ?><div class="card muted">No quizzes available yet.</div><?php endif; ?>
  <?php foreach ($quizzes as $q): ?>
    <div class="card item">
      <div>
        <h3><?= e($q['title']) ?></h3>
        <div class="muted"><?= (int)$q['qcount'] ?> questions<?= $q['description'] !== '' ? ' · ' . e($q['description']) : '' ?></div>
      </div>
      <div class="actions">
        <?php if ($q['score'] !== null): ?>
          <span class="badge">Score: <?= (int)$q['score'] ?>/<?= (int)$q['total'] ?></span>
          <a class="btn ghost" href="result.php?quiz_id=<?= (int)$q['id'] ?>">View result</a>
        <?php else: ?>
          <a class="btn" href="take.php?id=<?= (int)$q['id'] ?>">Take quiz</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>

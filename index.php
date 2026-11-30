<?php
require_once 'includes/auth.php';
$title = 'Home';
include 'includes/header.php';

$user = current_user();
$quizzes = [];

if ($user) {
    $pdo = db();
    $stmt = $pdo->query("SELECT * FROM quizzes ORDER BY id DESC");
    $quizzes = $stmt->fetchAll();
}
?>
<h1>Quizzes</h1>

<?php if (!$user): ?>
  <p class="muted">Log in or register to take a quiz.</p>
  <a class="btn" href="login.php">Log in</a>
<?php else: ?>
  <?php if (($user['role'] ?? '') === 'admin'): ?>
    <p><a class="btn" href="create_quiz.php">+ Yeni Test Oluştur</a></p>
  <?php endif; ?>

  <?php if (count($quizzes) > 0): ?>
    <?php foreach ($quizzes as $quiz): ?>
      <div class="card">
        <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
        <?php if (!empty($quiz['description'])): ?>
          <p class="muted"><?php echo htmlspecialchars($quiz['description']); ?></p>
        <?php endif; ?>
        <a class="btn" href="take_quiz.php?id=<?php echo $quiz['id']; ?>">Sınava Gir</a>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="card muted">Henüz eklenmiş bir test yok.</div>
  <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

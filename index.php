<?php
require_once 'includes/auth.php';
$title = 'Home';
$user = current_user();

$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? 'all';
if (!in_array($status, ['all', 'todo', 'done'], true)) {
    $status = 'all';
}

$quizzes = [];
$publicCount = 0;

if ($user) {
    $sql = 'SELECT q.id, q.title, q.description, q.cover_image,
                   (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS qcount,
                   a.score, a.total
            FROM quizzes q
            LEFT JOIN attempts a ON a.quiz_id = q.id AND a.user_id = ?
            WHERE EXISTS (SELECT 1 FROM questions WHERE quiz_id = q.id)';
    $params = [$user['id']];

    if ($search !== '') {
        $sql .= ' AND (q.title LIKE ? OR q.description LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ($status === 'todo') {
        $sql .= ' AND a.id IS NULL';
    } elseif ($status === 'done') {
        $sql .= ' AND a.id IS NOT NULL';
    }

    $sql .= ' ORDER BY q.id DESC';
    $s = db()->prepare($sql);
    $s->execute($params);
    $quizzes = $s->fetchAll();
} else {
    $publicCount = (int)db()->query(
        'SELECT COUNT(*) FROM quizzes q WHERE EXISTS (SELECT 1 FROM questions WHERE quiz_id = q.id)'
    )->fetchColumn();
}

include 'includes/header.php';
?>
<h1>Quizzes</h1>
<?php if (!$user): ?>
  <div class="card">
    <h3>Welcome to Mark It</h3>
    <p class="muted">Create an account or log in to take quizzes and track your scores.</p>
    <p class="muted"><strong><?= $publicCount ?></strong> <?= $publicCount === 1 ? 'quiz is' : 'quizzes are' ?> currently ready to take.</p>
    <div class="actions">
      <a class="btn" href="login.php">Log in</a>
      <a class="btn ghost" href="register.php">Create account</a>
    </div>
  </div>
<?php else: ?>
  <div class="toolbar">
    <p class="muted" style="margin:0">Pick a quiz to start or retake any completed quiz.</p>
    <?php if ($user['role'] === 'admin'): ?>
      <a class="btn" style="margin:0" href="admin_quizzes.php">Manage quizzes</a>
    <?php endif; ?>
  </div>

  <form class="card search-bar" method="get" action="index.php">
    <input type="text" id="live-filter" name="q" value="<?= e($search) ?>" placeholder="Search quizzes by title or topic..." aria-label="Search quizzes">
    <select name="status" aria-label="Filter by completion status">
      <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All quizzes</option>
      <option value="todo" <?= $status === 'todo' ? 'selected' : '' ?>>Not taken yet</option>
      <option value="done" <?= $status === 'done' ? 'selected' : '' ?>>Completed</option>
    </select>
    <button type="submit">Search</button>
    <?php if ($search !== '' || $status !== 'all'): ?>
      <a class="btn ghost" href="index.php">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (!$quizzes): ?>
    <div class="card muted">No quizzes match your search.</div>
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
          <div class="muted"><?= (int)$q['qcount'] ?> questions<?= $q['description'] !== '' ? ' · ' . e($q['description']) : '' ?></div>
        </div>
      </div>
      <div class="actions">
        <?php if ($q['score'] !== null): ?>
          <span class="badge ok">Score: <?= (int)$q['score'] ?>/<?= (int)$q['total'] ?></span>
          <a class="btn ghost" href="result.php?quiz_id=<?= (int)$q['id'] ?>">View result</a>
          <a class="btn" href="take.php?id=<?= (int)$q['id'] ?>">Retake quiz</a>
        <?php else: ?>
          <a class="btn" href="take.php?id=<?= (int)$q['id'] ?>">Take quiz</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>

<?php
require_once 'includes/auth.php';
require_login();

$uid = current_user()['id'];
$id  = (int)($_GET['id'] ?? 0);
$retry = isset($_GET['retry']); // YENİ

$s = db()->prepare('SELECT id, title, description, cover_image FROM quizzes WHERE id = ?');
$s->execute([$id]);
$quiz = $s->fetch();
if (!$quiz) {
    http_response_code(404);
    exit('Quiz not found.');
}

$s = db()->prepare('SELECT id, question_text, option_a, option_b, option_c, option_d FROM questions WHERE quiz_id = ? ORDER BY id');
$s->execute([$id]);
$questions = $s->fetchAll();
if (!$questions) {
    http_response_code(404);
    exit('This quiz has no questions yet.');
}

// YENİ: retry modunda sadece yanlış yapılan sorular
if ($retry) {
    $wrongIds = $_SESSION['wrong'][$id] ?? [];
    if (!$wrongIds) {
        header('Location: result.php?quiz_id=' . $id);
        exit;
    }
    $questions = array_values(array_filter(
        $questions,
        fn($q) => in_array((int)$q['id'], $wrongIds, true)
    ));
}

$error = '';
$selectedAnswers = [];
$retryResult = null; // YENİ

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $s = db()->prepare('SELECT id, correct_option FROM questions WHERE quiz_id = ?');
    $s->execute([$id]);
    $correct = $s->fetchAll(PDO::FETCH_KEY_PAIR);

    // YENİ: retry modunda sadece yanlış sorular değerlendirilir
    if ($retry) {
        $correct = array_intersect_key($correct, array_flip($_SESSION['wrong'][$id] ?? []));
    }

    $answers = $_POST['answers'] ?? [];
    if (!is_array($answers)) {
        $answers = [];
    }

    $allValid = true;
    $score = 0;
    $wrongNow = []; // YENİ
    foreach ($correct as $qid => $right) {
        $chosen = $answers[$qid] ?? '';
        if (!in_array($chosen, ['a', 'b', 'c', 'd'], true)) {
            $allValid = false;
        } else {
            $selectedAnswers[$qid] = $chosen;
            if ($chosen === $right) {
                $score++;
            } else {
                $wrongNow[] = (int)$qid; // YENİ
            }
        }
    }

    if (!$allValid) {
        $error = 'Please answer every question before submitting.';
    } elseif ($retry) {
        // YENİ: skor DB'ye yazılmaz, sadece kalan yanlışlar güncellenir
        $_SESSION['wrong'][$id] = $wrongNow;
        $retryResult = ['score' => $score, 'total' => count($correct), 'left' => count($wrongNow)];
    } else {
        $s = db()->prepare(
            'INSERT INTO attempts (user_id, quiz_id, score, total)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE score = VALUES(score), total = VALUES(total), taken_at = CURRENT_TIMESTAMP'
        );
        $s->execute([$uid, $id, $score, count($correct)]);
        $_SESSION['last_answers'][$id] = $selectedAnswers;
        $_SESSION['wrong'][$id] = $wrongNow; // YENİ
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
<h1><?= e($quiz['title']) ?><?= $retry ? ' – Retry wrong answers' : '' ?></h1>

<?php if ($retryResult): ?>
  <!-- YENİ: tekrar çözüm sonucu -->
  <div class="card">
    <h2>Retry result: <?= $retryResult['score'] ?> / <?= $retryResult['total'] ?></h2>
    <?php if ($retryResult['left'] > 0): ?>
      <p class="muted"><?= $retryResult['left'] ?> question(s) still wrong.</p>
      <a class="btn" href="take.php?id=<?= $id ?>&retry=1">Retry remaining wrong answers</a>
    <?php else: ?>
      <p class="muted">Great, you got all of them right now!</p>
    <?php endif; ?>
    <a class="btn" href="result.php?quiz_id=<?= $id ?>">Back to result</a>
  </div>
<?php else: ?>
  <?php if ($quiz['description'] !== '' && !$retry): ?>
    <p class="muted"><?= e($quiz['description']) ?></p>
  <?php endif; ?>
  <p class="muted"><?= $retry ? 'Only the questions you got wrong are shown. Your official score will not change.' : 'Answer every question and submit to record your score.' ?></p>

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
    <button type="submit"><?= $retry ? 'Submit retry' : 'Submit answers' ?></button>
  </form>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>

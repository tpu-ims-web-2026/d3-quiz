<?php
require_once 'includes/auth.php';
if (current_user()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($name === '' || mb_strlen($name) > 80) {
        $errors[] = 'Enter your name (max 80 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'This email is already registered. Log in instead.';
        } else {
            $stmt = db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'member']);
            header('Location: login.php?registered=1');
            exit;
        }
    }
}

$title = 'Register';
include 'includes/header.php';
?>
<h1>Create your account</h1>
<p class="muted">Members can take quizzes. Admins create them.</p>
<?php foreach ($errors as $err): ?><div class="msg error" role="alert"><?= e($err) ?></div><?php endforeach; ?>

<form class="card" method="post" data-validate="register" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <div class="label-row">
    <label for="name">Name</label>
    <span class="char-count" id="name-count">0/80</span>
  </div>
  <input type="text" id="name" name="name" value="<?= e($name) ?>" maxlength="80" data-char-target="name-count" data-maxlength="80" required>

  <label for="email">Email</label>
  <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="120" required>

  <label for="password">Password (min. 8 characters)</label>
  <div class="password-wrap">
    <input type="password" id="password" name="password" minlength="8" required>
    <button type="button" data-toggle-password="password">Show</button>
  </div>

  <label for="confirm">Confirm password</label>
  <div class="password-wrap">
    <input type="password" id="confirm" name="confirm" minlength="8" required>
    <button type="button" data-toggle-password="confirm">Show</button>
  </div>

  <button type="submit">Create account</button>
</form>
<p class="muted">Already registered? <a href="login.php">Log in</a></p>
<?php include 'includes/footer.php'; ?>

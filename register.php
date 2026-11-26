<?php
require_once 'includes/auth.php';
$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($name === '' || mb_strlen($name) > 80)           $errors[] = 'Enter your name (max 80 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))      $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8)                           $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)                          $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'This email is already registered. Log in instead.';
        } else {
            $stmt = db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "member")');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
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
<form class="card" method="post" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <label for="name">Name</label>
  <input type="text" id="name" name="name" value="<?= e($name) ?>" required>
  <label for="email">Email</label>
  <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
  <label for="password">Password (min. 8 characters)</label>
  <input type="password" id="password" name="password" required>
  <label for="confirm">Confirm password</label>
  <input type="password" id="confirm" name="confirm" required>
  <button type="submit">Create account</button>
</form>
<p class="muted">Already registered? <a href="login.php">Log in</a></p>
<?php include 'includes/footer.php'; ?>

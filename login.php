<?php
require_once 'includes/auth.php';
if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        $stmt = db()->prepare('SELECT id, name, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if ($row && password_verify($password, $row['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'   => (int)$row['id'],
                'name' => $row['name'],
                'role' => $row['role'],
            ];
            header('Location: index.php');
            exit;
        }
        $error = 'Wrong email or password.';
    }
}

$title = 'Log in';
include 'includes/header.php';
?>
<h1>Log in</h1>
<?php if (isset($_GET['registered'])): ?><div class="msg ok">Account created. You can log in now.</div><?php endif; ?>
<?php if ($error): ?><div class="msg error" role="alert"><?= e($error) ?></div><?php endif; ?>

<form class="card" method="post" data-validate="login" novalidate>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <label for="email">Email</label>
  <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

  <label for="password">Password</label>
  <div class="password-wrap">
    <input type="password" id="password" name="password" required>
    <button type="button" data-toggle-password="password">Show</button>
  </div>

  <button type="submit">Log in</button>
</form>
<p class="muted">No account yet? <a href="register.php">Register</a></p>
<?php include 'includes/footer.php'; ?>

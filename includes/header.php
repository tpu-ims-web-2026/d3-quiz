<?php require_once __DIR__ . '/auth.php'; $user = current_user(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Mark It') ?> – Mark It</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="top">
  <a class="brand" href="index.php"><i></i>Mark It</a>
  <nav>
    <?php if ($user): ?>
      <span class="muted">Hi, <?= e($user['name']) ?></span>
      <?php if ($user['role'] === 'admin'): ?><a href="admin_quizzes.php">Admin</a><?php endif; ?>
      <a href="logout.php">Log out</a>
    <?php else: ?>
      <a href="login.php">Log in</a>
      <a href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main>

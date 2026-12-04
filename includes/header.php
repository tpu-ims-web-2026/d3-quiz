<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Mark It') ?> – Mark It</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="top">
  <a class="brand" href="index.php"><i aria-hidden="true"></i>Mark It</a>
  <nav aria-label="Main navigation">
    <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Quizzes</a>
    <?php if ($user): ?>
      <a href="my_results.php" class="<?= $currentPage === 'my_results.php' ? 'active' : '' ?>">My results</a>
      <?php if ($user['role'] === 'admin'): ?>
        <a href="admin_quizzes.php" class="<?= str_starts_with($currentPage, 'admin_') ? 'active' : '' ?>">Manage</a>
      <?php endif; ?>
      <span class="nav-user">Hi, <?= e($user['name']) ?></span>
      <a href="logout.php">Log out</a>
    <?php else: ?>
      <a href="login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Log in</a>
      <a href="register.php" class="<?= $currentPage === 'register.php' ? 'active' : '' ?>">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main>

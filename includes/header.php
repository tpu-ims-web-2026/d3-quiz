<?php require_once __DIR__ . '/auth.php'; $user = current_user(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Mark It') ?> – Mark It</title>
<style>
:root{--bg:#eef1f8;--card:#fff;--ink:#16213e;--soft:#5b6482;--line:#d5dbea;--blue:#2f5bea;--hl:#ffd93d;--bad:#cf2f68;--ok:#1a8f62}
@media (prefers-color-scheme:dark){:root{--bg:#0f1426;--card:#181f38;--ink:#eef1ff;--soft:#9aa3c7;--line:#2b3458;--blue:#7b9bff;--bad:#ff7aa5;--ok:#4cd39b}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 system-ui,sans-serif}
.top{display:flex;justify-content:space-between;align-items:center;max-width:640px;margin:0 auto;padding:16px}
.top nav{display:flex;gap:14px;align-items:center}
.top a{color:var(--ink)}
.brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:24px;text-decoration:none}
.brand i{width:24px;height:24px;border-radius:50%;border:3px solid var(--ink);background:radial-gradient(circle,var(--ink) 0 45%,transparent 48%)}
main{max-width:640px;margin:0 auto;padding:8px 16px 48px}
h1{font-size:30px;line-height:1.1;margin:8px 0 6px}
.muted{color:var(--soft)}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;margin-bottom:14px}
label{display:block;font-weight:600;margin:12px 0 6px}
input[type=text],input[type=email],input[type=password],textarea,select{width:100%;font:inherit;padding:10px 12px;border-radius:10px;border:1px solid var(--line);background:var(--bg);color:var(--ink)}
button,.btn{display:inline-block;font:600 15px system-ui,sans-serif;border:0;border-radius:10px;padding:11px 18px;margin-top:16px;cursor:pointer;background:var(--blue);color:#fff;text-decoration:none}
:focus-visible{outline:3px solid var(--blue);outline-offset:2px}
.msg{padding:10px 12px;border-radius:10px;margin-bottom:12px;border:1px solid var(--line)}
.msg.error{border-color:var(--bad);color:var(--bad)}
.msg.ok{border-color:var(--ok);color:var(--ok)}
</style>
</head>
<body>
<header class="top">
  <a class="brand" href="index.php"><i></i>Mark It</a>
  <nav>
    <?php if ($user): ?>
      <span class="muted">Hi, <?= e($user['name']) ?></span>
      <a href="logout.php">Log out</a>
    <?php else: ?>
      <a href="login.php">Log in</a>
      <a href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main>

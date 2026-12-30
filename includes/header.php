<?php require_once __DIR__ . '/functions.php'; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? 'Home') . ' | ' . APP_NAME) ?></title>
<link href="<?= e(BASE_URL) ?>assets/vendor/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(BASE_URL) ?>assets/css/style.css" rel="stylesheet">
<link href="<?= e(BASE_URL) ?>assets/css/dashboard.css" rel="stylesheet">
<link href="<?= e(BASE_URL) ?>assets/images/logo.svg" rel="icon">
</head>
<body>
<header class="topbar"><a href="<?= e(BASE_URL) ?>index.php"><span class="sign">P</span> <?= e(APP_NAME) ?></a>
<?php if ($me = current_user()): ?>
<form method="post" action="<?= e(BASE_URL) ?>logout.php" class="account"><?= e($me['name']) ?> <a href="<?= e(BASE_URL) ?>password.php">Change password</a>
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-sm btn-outline-light">Log out</button></form>
<?php endif; ?>
</header>
<div class="shell">
<?php if (current_user()) require __DIR__ . '/sidebar.php'; ?>
<main>
<?php require __DIR__ . '/alerts.php'; ?>

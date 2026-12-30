<?php
require __DIR__ . '/includes/functions.php';
if (current_user()) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $account = query('SELECT user_id, password FROM `USER` WHERE email = ? AND account_status = \'Active\'', [trim((string) ($_POST['email'] ?? ''))])->fetch();
    if ($account && password_verify((string) ($_POST['password'] ?? ''), $account['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $account['user_id'];
        redirect('index.php');
    }
    $error = 'Email or password is incorrect.';
}
$title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="card-box mx-auto" style="max-width:400px">
<h1>Log in</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label class="form-label" for="email">Email</label><input class="form-control mb-3" type="email" id="email" name="email" required autofocus>
<label class="form-label" for="password">Password</label><input class="form-control mb-3" type="password" id="password" name="password" required>
<button class="btn btn-primary w-100">Log in</button>
</form>
<p class="mt-3 mb-0"><a href="register.php">Create a driver account</a> | <a href="forgot.php">Forgot password?</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
require __DIR__ . '/includes/crud.php';
if (current_user()) redirect('index.php');

/* Demo SMS sender: writes to logs/sms.php, which a browser cannot read. Replace with a real SMS gateway to go live. */
function send_sms(string $phone, string $message): void
{
    $file = __DIR__ . '/logs/sms.php';
    if (!is_dir(dirname($file))) mkdir(dirname($file), 0700);
    if (!is_file($file)) file_put_contents($file, "<?php exit; ?>\n");
    file_put_contents($file, date('Y-m-d H:i:s') . " to $phone: $message\n", FILE_APPEND | LOCK_EX);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $otp = $_SESSION['otp'] ?? null;
    if ($action === 'send') {
        if ($otp && time() - $otp['sent'] < 60) {
            flash('danger', 'Wait one minute before asking for another code.');
            redirect('forgot.php');
        }
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $id = query("SELECT user_id FROM `USER` WHERE phone = ? AND account_status = 'Active'", [$phone])->fetchColumn();
        $code = (string) random_int(100000, 999999);
        $_SESSION['otp'] = ['user' => (int) $id, 'hash' => password_hash($code, PASSWORD_DEFAULT), 'sent' => time(), 'tries' => 0];
        if ($id) send_sms($phone, "Your password reset code is $code. It expires in 5 minutes.");
        flash('success', 'If that number is registered, a code has been sent to it.');
    } elseif ($action === 'reset') {
        $password = (string) ($_POST['password'] ?? '');
        if (!$otp || time() - $otp['sent'] > 300 || $otp['tries'] >= 5) {
            unset($_SESSION['otp']);
            flash('danger', 'The code has expired. Request a new one.');
        } elseif (strlen($password) < 4 || $password !== ($_POST['confirm'] ?? '')) {
            flash('danger', 'Passwords must match and have at least 4 characters.');
        } elseif (!$otp['user'] || !password_verify(trim((string) ($_POST['code'] ?? '')), $otp['hash'])) {
            $_SESSION['otp']['tries']++;
            flash('danger', 'That code is not correct.');
        } else {
            query('UPDATE `USER` SET password = ? WHERE user_id = ?', [password_hash($password, PASSWORD_DEFAULT), $otp['user']]);
            unset($_SESSION['otp']);
            flash('success', 'Password changed. Log in with the new password.');
            redirect('login.php');
        }
    }
    redirect('forgot.php');
}
$title = 'Forgot password';
require __DIR__ . '/includes/header.php';
$token = '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
?>
<div class="card-box mx-auto" style="max-width:420px">
<h1>Forgot password</h1>
<form method="post" class="mb-4"><?= $token ?>
<label class="form-label" for="phone">Mobile number</label><input class="form-control mb-2" type="tel" id="phone" name="phone" required>
<button class="btn btn-primary w-100" name="action" value="send">Send code</button>
</form>
<?php if (isset($_SESSION['otp'])): ?>
<form method="post"><?= $token ?>
<label class="form-label" for="code">6-digit code</label><input class="form-control mb-2" id="code" name="code" inputmode="numeric" required>
<label class="form-label" for="password">New password</label><input class="form-control mb-2" type="password" id="password" name="password" required>
<label class="form-label" for="confirm">Confirm password</label><input class="form-control mb-3" type="password" id="confirm" name="confirm" required>
<button class="btn btn-primary w-100" name="action" value="reset">Change password</button>
</form>
<?php endif; ?>
<p class="mt-3 mb-0"><a href="login.php">Back to log in</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

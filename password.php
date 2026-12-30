<?php
require __DIR__ . '/includes/crud.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_action('password.php', function () {
        $id = current_user()['user_id'];
        $hash = query('SELECT password FROM `USER` WHERE user_id = ?', [$id])->fetchColumn();
        $new = (string) ($_POST['new'] ?? '');
        if (!password_verify((string) ($_POST['old'] ?? ''), $hash)) throw new RuntimeException('The current password is incorrect.');
        if (strlen($new) < 4 || $new !== ($_POST['confirm'] ?? '')) throw new RuntimeException('New passwords must match and have at least 4 characters.');
        query('UPDATE `USER` SET password = ? WHERE user_id = ?', [password_hash($new, PASSWORD_DEFAULT), $id]);
        session_regenerate_id(true);
    }, 'Password changed.');
}
$title = 'Change password';
require __DIR__ . '/includes/header.php';
?>
<h1>Change password</h1>
<form method="post" class="row g-2">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<?php foreach (['old' => 'Current password', 'new' => 'New password', 'confirm' => 'Confirm new password'] as $key => $label): ?>
<div class="col-md-4"><label class="form-label" for="<?= $key ?>"><?= $label ?></label><input class="form-control" type="password" id="<?= $key ?>" name="<?= $key ?>" required></div>
<?php endforeach; ?>
<div class="col-12"><button class="btn btn-primary">Change password</button></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>

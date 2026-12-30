<?php
require __DIR__ . '/includes/crud.php';
if (current_user()) redirect('index.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // New accounts are always drivers. Owner and admin roles are given by an admin.
    verify_csrf();
    $in = fn($k) => trim((string) ($_POST[$k] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($in('name') === '' || $in('phone') === '' || $in('driving_license_no') === '' || !filter_var($in('email'), FILTER_VALIDATE_EMAIL)) {
        flash('danger', 'Fill in every field with a valid email.');
        redirect('register.php');
    }
    if (!preg_match('/^01[0-9]{9}$/D', $in('phone'))) {
        flash('danger', 'Phone number must be exactly 11 digits and start with 01.');
        redirect('register.php');
    }
    if (strlen($password) < 4 || $password !== ($_POST['confirm'] ?? '')) {
        flash('danger', 'Passwords must match and have at least 4 characters.');
        redirect('register.php');
    }
    try {
        db()->beginTransaction();
        query('INSERT INTO `USER` (name, email, phone, password, user_type) VALUES (?,?,?,?,\'Driver\')',
            [$in('name'), $in('email'), $in('phone'), password_hash($password, PASSWORD_DEFAULT)]);
        query('INSERT INTO DRIVER (user_id, driving_license_no) VALUES (?,?)', [db()->lastInsertId(), $in('driving_license_no')]);
        db()->commit();
    } catch (PDOException $ex) {
        db()->rollBack();
        error_log($ex->getMessage());
        flash('danger', 'That email, phone or license number is already registered.');
        redirect('register.php');
    }
    flash('success', 'Account created. Log in to continue.');
    redirect('login.php');
}
$title = 'Register';
require __DIR__ . '/includes/header.php';
?>
<div class="card-box mx-auto" style="max-width:420px">
<h1>Create a driver account</h1>
<form method="post">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<?php foreach (['name' => ['Name', 'text'], 'email' => ['Email', 'email'], 'phone' => ['Phone', 'tel'], 'driving_license_no' => ['License number', 'text'],
    'password' => ['Password', 'password'], 'confirm' => ['Confirm password', 'password']] as $key => [$label, $type]): ?>
<label class="form-label" for="<?= $key ?>"><?= $label ?></label><input class="form-control mb-3" type="<?= $type ?>" id="<?= $key ?>" name="<?= $key ?>"<?= $key === 'phone' ? ' pattern="01[0-9]{9}" maxlength="11" inputmode="numeric" title="11 digits, starting with 01"' : '' ?> required>
<?php endforeach; ?>
<button class="btn btn-primary w-100">Create account</button>
</form>
<p class="mt-3 mb-0"><a href="login.php">Back to log in</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

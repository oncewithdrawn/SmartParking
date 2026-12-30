<?php
require __DIR__ . '/../includes/crud.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $delete = ($_POST['action'] ?? '') === 'delete';
    post_action('admin/users.php', function () use ($id, $delete) {
        if ($id === (int) current_user()['user_id'] && ($delete || !isset($_POST['is_admin']))) throw new RuntimeException('You cannot remove your own admin access.');
        if ($delete) { query('DELETE FROM `USER` WHERE user_id = ?', [$id]); return; }
        $in = fn($k) => trim((string) ($_POST[$k] ?? ''));
        [$name, $email, $phone, $license, $business] = array_map($in, ['name', 'email', 'phone', 'driving_license_no', 'business_name']);
        $admin = isset($_POST['is_admin']);
        if ($name === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a name, phone and valid email.');
        if ($license === '' && $business === '' && !$admin) throw new RuntimeException('Every user needs at least one role.');
        if (!preg_match('/^01[0-9]{9}$/D', $phone)) throw new RuntimeException('Phone number must be exactly 11 digits and start with 01.');
        $password = (string) ($_POST['password'] ?? '');
        if (($password !== '' || !$id) && strlen($password) < 4) throw new RuntimeException('The password needs at least 4 characters.');
        if ($id) {
            if (!query('SELECT 1 FROM `USER` WHERE user_id = ?', [$id])->fetch()) throw new RuntimeException('User not found.');
            query('UPDATE `USER` SET name=?, email=?, phone=? WHERE user_id=?', [$name, $email, $phone, $id]);
            $uid = $id;
        } else {
            query('INSERT INTO `USER` (name, email, phone, password, user_type) VALUES (?,?,?,?,\'Admin\')', [$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            $uid = (int) db()->lastInsertId();
        }
        if ($id && $password !== '') query('UPDATE `USER` SET password=? WHERE user_id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
        // Add new roles before removing old ones, so the user never has none (see triggers.sql).
        $roles = [['DRIVER', 'driving_license_no', $license], ['PARKING_OWNER', 'business_name', $business]];
        foreach ($roles as [$table, $column, $value]) {
            if ($value === '') continue;
            if (query("SELECT 1 FROM $table WHERE user_id = ?", [$uid])->fetch()) query("UPDATE $table SET $column = ? WHERE user_id = ?", [$value, $uid]);
            else query("INSERT INTO $table (user_id, $column) VALUES (?,?)", [$uid, $value]);
        }
        if ($admin && !query('SELECT 1 FROM ADMIN WHERE user_id = ?', [$uid])->fetch()) query('INSERT INTO ADMIN (user_id) VALUES (?)', [$uid]);
        foreach ($roles as [$table, , $value]) {
            if ($value === '') query("DELETE FROM $table WHERE user_id = ?", [$uid]);
        }
        if (!$admin) query('DELETE FROM ADMIN WHERE user_id = ?', [$uid]);

        $accountStatus = $in('account_status') === 'Inactive' && $uid !== (int) current_user()['user_id'] ? 'Inactive' : 'Active';
        $held = array_keys(array_filter(['Driver' => $license !== '', 'Owner' => $business !== '', 'Admin' => $admin]));
        query('UPDATE `USER` SET account_status=?, user_type=? WHERE user_id=?', [$accountStatus, count($held) > 1 ? 'Multiple' : $held[0], $uid]);
        query('UPDATE DRIVER SET license_verified=? WHERE user_id=?', [isset($_POST['license_verified']) ? 1 : 0, $uid]);
        $verification = in_array($in('verification_status'), ['Verified', 'Rejected'], true) ? $in('verification_status') : 'Pending';
        query('UPDATE PARKING_OWNER SET verification_status=? WHERE user_id=?', [$verification, $uid]);
    }, $delete ? 'User deleted.' : 'User saved.');
}
$base = 'SELECT u.user_id AS id, u.name, u.email, u.phone, u.account_status, u.user_type, d.driving_license_no, IF(d.license_verified, "Yes", "No") AS license_verified,
    o.business_name, o.verification_status, IF(a.user_id IS NULL, "No", "Yes") AS admin
    FROM `USER` u LEFT JOIN DRIVER d ON d.user_id = u.user_id
    LEFT JOIN PARKING_OWNER o ON o.user_id = u.user_id LEFT JOIN ADMIN a ON a.user_id = u.user_id';
$edit = isset($_GET['edit']) ? query("$base WHERE u.user_id = ?", [(int) $_GET['edit']])->fetch() : false;
$title = 'Users';
require __DIR__ . '/../includes/header.php';
?>
<h1>Users</h1>
<p>Fill in a license number for a driver and a business name for a parking owner. A user can hold several roles.</p>
<form method="post" class="row g-2 mb-4">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>">
<?php foreach (['name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'driving_license_no' => 'License number', 'business_name' => 'Business name'] as $key => $label): ?>
<div class="col-md-4"><label class="form-label" for="<?= $key ?>"><?= $label ?></label>
<input class="form-control" id="<?= $key ?>" name="<?= $key ?>" value="<?= e($edit[$key] ?? '') ?>"<?= $key === 'phone' ? ' pattern="01[0-9]{9}" maxlength="11" inputmode="numeric" title="11 digits, starting with 01"' : '' ?>></div>
<?php endforeach; ?>
<div class="col-md-4"><label class="form-label" for="password"><?= $edit ? 'New password (optional)' : 'Password' ?></label>
<input class="form-control" type="password" id="password" name="password" minlength="4" autocomplete="new-password"></div>
<?php foreach (['account_status' => ['Account status', ['Active', 'Inactive']], 'verification_status' => ['Owner verification', ['Pending', 'Verified', 'Rejected']]] as $key => [$label, $choices]): ?>
<div class="col-md-4"><label class="form-label" for="<?= $key ?>"><?= $label ?></label><select class="form-select" id="<?= $key ?>" name="<?= $key ?>">
<?php foreach ($choices as $choice): ?><option <?= ($edit[$key] ?? '') === $choice ? 'selected' : '' ?>><?= $choice ?></option><?php endforeach; ?></select></div>
<?php endforeach; ?>
<div class="col-12"><label><input type="checkbox" name="license_verified" <?= ($edit['license_verified'] ?? '') === 'Yes' ? 'checked' : '' ?>> Driving license verified</label></div>
<div class="col-12"><label><input type="checkbox" name="is_admin" <?= ($edit['admin'] ?? '') === 'Yes' ? 'checked' : '' ?>> Admin</label></div>
<div class="col-12"><button class="btn btn-primary"><?= $edit ? 'Save changes' : 'Add user' ?></button>
<?php if ($edit): ?><a class="btn btn-link" href="users.php">Cancel</a><?php endif; ?></div>
</form>
<?php
render_table(query("$base ORDER BY u.name")->fetchAll(), function ($row) {
    echo '<a class="btn btn-sm btn-outline-primary me-1" href="?edit=' . (int) $row['id'] . '">Edit</a>';
    post_button((int) $row['id'], 'delete', 'Delete');
});
require __DIR__ . '/../includes/footer.php';

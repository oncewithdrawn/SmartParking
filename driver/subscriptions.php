<?php
require __DIR__ . '/../includes/driver.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_action('driver/subscriptions.php', function () use ($driverId) {
        if (!query('SELECT 1 FROM `USER` WHERE user_id = ? FOR UPDATE', [$driverId])->fetch()) throw new RuntimeException('Choose a driver.');
        $plan = query('SELECT * FROM SUBSCRIPTION_PLAN WHERE plan_id = ? AND plan_status = \'Active\'', [(int) ($_POST['plan_id'] ?? 0)])->fetch();
        $method = (string) ($_POST['method'] ?? '');
        $start = DateTime::createFromFormat('!Y-m-d', (string) ($_POST['start_date'] ?? ''));
        if (!$plan || !$start || $start < new DateTime('today') || !in_array($method, ['Cash', 'Card', 'Mobile Banking'], true)) {
            throw new RuntimeException('Choose a plan, payment method and a start date from today onwards.');
        }
        $from = $start->format('Y-m-d');
        $to = $start->modify('+' . (int) $plan['duration'] . ' months -1 day')->format('Y-m-d');
        if (query('SELECT COUNT(*) FROM SUBSCRIPTION WHERE user_id = ? AND start_date <= ? AND end_date >= ?', [$driverId, $to, $from])->fetchColumn()) {
            throw new RuntimeException('You already have a subscription for those dates.');
        }
        query('INSERT INTO SUBSCRIPTION (user_id, plan_id, start_date, end_date) VALUES (?,?,?,?)', [$driverId, $plan['plan_id'], $from, $to]);
        query("INSERT INTO PAYMENT (user_id, subscription_id, amount, payment_method, payment_status, payment_type) VALUES (?,?,?,?,?,'Subscription')",
            [$driverId, db()->lastInsertId(), $plan['plan_fee'], $method, $method === 'Cash' ? 'Pending' : 'Paid']);
    }, 'Subscription added. Card and mobile payments are paid at once; cash stays pending until received.');
}
$title = 'Subscriptions';
require __DIR__ . '/../includes/header.php';
echo '<h1>Subscriptions</h1>';
?>
<form method="post" class="row g-2 mb-4">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<div class="col-md-4"><label class="form-label" for="p">Plan</label><select class="form-select" id="p" name="plan_id">
<?php foreach (query('SELECT * FROM SUBSCRIPTION_PLAN WHERE plan_status = \'Active\' ORDER BY plan_fee') as $p): ?>
<option value="<?= (int) $p['plan_id'] ?>"><?= e("{$p['plan_name']}: BDT {$p['plan_fee']} for " . ($p['duration'] >= 12 ? ($p['duration'] / 12) . ' year, 20% off parking' : $p['duration'] . ' month, 10% off parking') . "") ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label" for="d">Start date</label><input class="form-control" type="date" id="d" name="start_date" value="<?= date('Y-m-d') ?>" required></div>
<div class="col-md-4"><label class="form-label" for="m">Payment method</label><select class="form-select" id="m" name="method"><option>Cash</option><option>Card</option><option>Mobile Banking</option></select></div>
<div class="col-12"><button class="btn btn-primary">Subscribe</button></div>
</form>
<?php
render_table(query("SELECT p.plan_name, s.start_date, s.end_date,
    CASE WHEN s.subscription_status = 'Expired' THEN 'Expired' WHEN s.start_date > CURDATE() THEN 'Upcoming' ELSE 'Active' END AS validity
    FROM SUBSCRIPTION s INNER JOIN SUBSCRIPTION_PLAN p ON p.plan_id = s.plan_id WHERE s.user_id = ? ORDER BY s.start_date DESC", [$driverId])->fetchAll());
require __DIR__ . '/../includes/footer.php';

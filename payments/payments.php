<?php
require __DIR__ . '/../includes/crud.php';
const METHODS = ['Cash', 'Card', 'Mobile Banking'];
// Fees that have no pending, paid or refunded payment yet. The amount always comes from the database.
$due = query("SELECT CONCAT('booking:', ps.booking_id) AS ref, ps.total_fee AS amount FROM PARKING_SESSION ps
    WHERE ps.total_fee > 0 AND NOT EXISTS (SELECT 1 FROM PAYMENT p WHERE p.booking_id = ps.booking_id AND p.payment_status <> 'Failed')
    UNION ALL SELECT CONCAT('subscription:', s.subscription_id), pl.plan_fee FROM SUBSCRIPTION s
    INNER JOIN SUBSCRIPTION_PLAN pl ON pl.plan_id = s.plan_id
    WHERE NOT EXISTS (SELECT 1 FROM PAYMENT p WHERE p.subscription_id = s.subscription_id AND p.payment_status <> 'Failed')")->fetchAll(PDO::FETCH_KEY_PAIR);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    post_action('payments/payments.php', function () use ($action, $id, $due) {
        $method = (string) ($_POST['method'] ?? '');
        if ($action === 'record') {
            $ref = (string) ($_POST['ref'] ?? '');
            if (!isset($due[$ref]) || !in_array($method, METHODS, true)) throw new RuntimeException('Choose a valid reference and method.');
            [$kind, $refId] = explode(':', $ref);
            $booking = $kind === 'booking';
            $source = $booking ? 'BOOKING WHERE booking_id' : 'SUBSCRIPTION WHERE subscription_id';
            $userId = query("SELECT user_id FROM $source = ?", [$refId])->fetchColumn();
            query('INSERT INTO PAYMENT (user_id, booking_id, subscription_id, amount, payment_method, payment_type) VALUES (?,?,?,?,?,?)',
                [$userId, $booking ? $refId : null, $booking ? null : $refId, $due[$ref], $method, $booking ? 'Booking' : 'Subscription']);
            return;
        }
        $status = query('SELECT payment_status FROM PAYMENT WHERE payment_id = ? FOR UPDATE', [$id])->fetchColumn();
        if ($action === 'pay' && $status === 'Pending' && in_array($method, METHODS, true)) {
            query("UPDATE PAYMENT SET payment_status = 'Paid', payment_method = ?, payment_date = ? WHERE payment_id = ?", [$method, date('Y-m-d H:i:s'), $id]);
        } elseif ($action === 'fail' && $status === 'Pending') {
            query("UPDATE PAYMENT SET payment_status = 'Failed' WHERE payment_id = ?", [$id]);
        } elseif ($action === 'refund' && $status === 'Paid') {
            query("UPDATE PAYMENT SET payment_status = 'Refunded' WHERE payment_id = ?", [$id]);
        } elseif ($action === 'delete' && $status === 'Failed') {
            query('DELETE FROM PAYMENT WHERE payment_id = ?', [$id]);
        } else {
            throw new RuntimeException('That action is not allowed for this payment.');
        }
    }, 'Payment updated.');
}
$title = 'Payments';
require __DIR__ . '/../includes/header.php';
$token = '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
$methodSelect = '<select class="form-select w-auto d-inline-block" name="method" aria-label="Payment method"><option>' . implode('</option><option>', METHODS) . '</option></select>';
echo '<h1>Payments</h1>';
if ($due) {
    echo '<form method="post" class="card-box d-flex flex-wrap gap-2 mb-3">' . $token . '<select class="form-select w-auto" name="ref" aria-label="Reference">';
    foreach ($due as $ref => $amount) echo '<option value="' . e($ref) . '">' . e(str_replace(':', ' #', ucfirst($ref)) . ', BDT ' . $amount) . '</option>';
    echo '</select>' . $methodSelect . '<button class="btn btn-primary" name="action" value="record">Record payment</button></form>';
}
render_table(query('SELECT payment_id AS id, payment_type, COALESCE(booking_id, subscription_id) AS reference, amount, payment_method, payment_status AS status, payment_date
    FROM PAYMENT ORDER BY payment_id DESC')->fetchAll(), function ($row) use ($token, $methodSelect) {
    $id = (int) $row['id'];
    echo '<a class="btn btn-sm btn-outline-secondary me-1" href="payment_details.php?id=' . $id . '">Details</a>';
    if ($row['status'] === 'Pending') {
        echo '<form method="post" class="d-inline">' . $token . '<input type="hidden" name="id" value="' . $id . '">' . $methodSelect
            . ' <button class="btn btn-sm btn-primary" name="action" value="pay">Mark paid</button></form> ';
        post_button($id, 'fail', 'Mark failed');
    }
    if ($row['status'] === 'Paid') post_button($id, 'refund', 'Refund');
    if ($row['status'] === 'Failed') post_button($id, 'delete', 'Delete');
});
require __DIR__ . '/../includes/footer.php';

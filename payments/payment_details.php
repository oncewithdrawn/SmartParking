<?php
require __DIR__ . '/../includes/crud.php';
$p = query('SELECT p.*, u.name, u.phone, pl.plan_name, s.start_date, s.end_date, v.vehicle_number, ps.check_in_time, ps.check_out_time
    FROM PAYMENT p
    LEFT JOIN BOOKING b ON b.booking_id = p.booking_id
    LEFT JOIN VEHICLE v ON v.vehicle_id = b.vehicle_id
    LEFT JOIN PARKING_SESSION ps ON ps.booking_id = b.booking_id
    LEFT JOIN SUBSCRIPTION s ON s.subscription_id = p.subscription_id
    LEFT JOIN SUBSCRIPTION_PLAN pl ON pl.plan_id = s.plan_id
    INNER JOIN `USER` u ON u.user_id = p.user_id
    WHERE p.payment_id = ?', [(int) ($_GET['id'] ?? 0)])->fetch();
$title = 'Payment details';
require __DIR__ . '/../includes/header.php';
echo '<h1>Payment details</h1>';
if (!$p) {
    echo '<p>That payment does not exist.</p>';
} else {
    echo '<div class="table-responsive"><table class="table">';
    foreach ($p as $key => $value) {
        if ($value !== null) echo '<tr><th>' . e(ucfirst(str_replace('_', ' ', $key))) . '</th><td>' . e($value) . '</td></tr>';
    }
    echo '</table></div>';
}
echo '<p class="mt-3"><a href="payments.php">Back to payments</a></p>';
require __DIR__ . '/../includes/footer.php';

<?php
require __DIR__ . '/../includes/driver.php';
$title = 'History';
require __DIR__ . '/../includes/header.php';
echo '<h1>History</h1>';
echo '<h2 class="h5">Past bookings</h2>';
render_table(query(BOOKING_LIST . " AND b.booking_status IN ('Completed','Cancelled') ORDER BY b.booking_start DESC", [$driverId])->fetchAll());
echo '<h2 class="h5 mt-4">Payments</h2>';
render_table(query('SELECT p.payment_date, p.payment_type, p.amount, p.payment_method, p.payment_status FROM PAYMENT p
    WHERE p.user_id = ? ORDER BY p.payment_date DESC', [$driverId])->fetchAll());
require __DIR__ . '/../includes/footer.php';

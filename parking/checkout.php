<?php
require __DIR__ . '/../includes/crud.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_action('parking/checkout.php', function () {
        $s = query('SELECT ps.*, b.slot_id, b.user_id, b.booking_end, r.hourly_rate, r.daily_rate FROM PARKING_SESSION ps
            INNER JOIN BOOKING b ON b.booking_id = ps.booking_id INNER JOIN PARKING_RATE r ON r.rate_id = ps.rate_id
            WHERE ps.session_id = ? AND ps.check_out_time IS NULL' . owner_scope() . ' FOR UPDATE', [(int) ($_POST['id'] ?? 0)])->fetch();
        if (!$s) throw new RuntimeException('This session does not exist or is already checked out.');
        $discount = subscriber_discount((int) $s['user_id'], substr($s['check_in_time'], 0, 10));
        $fee = parking_fee(strtotime($s['check_in_time']), time(), strtotime($s['booking_end']), (float) $s['hourly_rate'], (float) $s['daily_rate'], $discount);
        query('UPDATE PARKING_SESSION SET check_out_time = ?, total_fee = ?, session_status = \'Completed\' WHERE session_id = ?', [date('Y-m-d H:i:s'), $fee, $s['session_id']]);
        query("UPDATE BOOKING SET booking_status = 'Completed' WHERE booking_id = ?", [$s['booking_id']]);
        query("UPDATE PARKING_SLOT SET slot_status = 'Available' WHERE slot_id = ?", [$s['slot_id']]);
        query("INSERT INTO PAYMENT (user_id, booking_id, amount, payment_method, payment_type)
            SELECT user_id, booking_id, ?, 'Cash', 'Booking' FROM BOOKING WHERE booking_id = ?", [$fee, $s['booking_id']]);
    }, 'Vehicle checked out. A pending payment was created under Payments.');
}
$title = 'Check out';
require __DIR__ . '/../includes/header.php';
echo '<h1>Check out</h1>';
render_table(query('SELECT ps.session_id AS id, v.vehicle_number, s.slot_number, ps.check_in_time, b.booking_end, r.hourly_rate, r.daily_rate
    FROM PARKING_SESSION ps INNER JOIN BOOKING b ON b.booking_id = ps.booking_id INNER JOIN VEHICLE v ON v.vehicle_id = b.vehicle_id
    INNER JOIN PARKING_SLOT s ON s.slot_id = b.slot_id INNER JOIN PARKING_RATE r ON r.rate_id = ps.rate_id
    WHERE ps.check_out_time IS NULL' . owner_scope() . ' ORDER BY ps.check_in_time')->fetchAll(), fn($row) => post_button((int) $row['id'], 'checkout', 'Check out', 'primary'));
require __DIR__ . '/../includes/footer.php';

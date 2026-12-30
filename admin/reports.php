<?php
require __DIR__ . '/../includes/crud.php';
$title = 'Reports';
require __DIR__ . '/../includes/header.php';
$reports = [
    'Occupancy by area' => "SELECT a.area_name, COUNT(s.slot_id) AS slots, COALESCE(SUM(s.slot_status='Available'),0) AS available,
        COALESCE(SUM(s.slot_status='Occupied'),0) AS occupied FROM PARKING_AREA a LEFT JOIN PARKING_SLOT s ON s.area_id = a.area_id GROUP BY a.area_id, a.area_name",
    'Bookings by status' => 'SELECT booking_status, COUNT(*) AS bookings FROM BOOKING GROUP BY booking_status',
    'Daily revenue' => "SELECT DATE(payment_date) AS day, SUM(amount) AS revenue FROM PAYMENT WHERE payment_status='Paid' GROUP BY DATE(payment_date) ORDER BY day DESC LIMIT 31",
    'Monthly revenue' => "SELECT DATE_FORMAT(payment_date,'%Y-%m') AS month, SUM(amount) AS revenue FROM PAYMENT WHERE payment_status='Paid' GROUP BY month ORDER BY month DESC",
    'Payment summary' => 'SELECT payment_type, payment_status, COUNT(*) AS payments, SUM(amount) AS total FROM PAYMENT GROUP BY payment_type, payment_status',
    'Subscriptions by plan' => 'SELECT p.plan_name, COUNT(s.subscription_id) AS total, COALESCE(SUM(CURDATE() BETWEEN s.start_date AND s.end_date),0) AS active,
        COALESCE(SUM(s.end_date < CURDATE()),0) AS expired FROM SUBSCRIPTION_PLAN p LEFT JOIN SUBSCRIPTION s ON s.plan_id = p.plan_id GROUP BY p.plan_id, p.plan_name',
    'Users with more than one booking' => 'SELECT u.name, COUNT(*) AS bookings FROM `USER` u INNER JOIN BOOKING b ON b.user_id = u.user_id GROUP BY u.user_id, u.name HAVING COUNT(*) > 1',
    'Slots never booked' => 'SELECT slot_id, slot_number FROM PARKING_SLOT WHERE slot_id NOT IN (SELECT slot_id FROM BOOKING)',
];
echo '<h1>Reports</h1>';
foreach ($reports as $heading => $sql) {
    echo '<h2 class="h5 mt-4">' . e($heading) . '</h2>';
    render_table(query($sql)->fetchAll());
}
require __DIR__ . '/../includes/footer.php';

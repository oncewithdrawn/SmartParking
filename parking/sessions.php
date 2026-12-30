<?php
require __DIR__ . '/../includes/crud.php';
$active = isset($_GET['active']) ? 1 : 0;
$title = 'Parking sessions';
require __DIR__ . '/../includes/header.php';
echo '<h1>Parking sessions</h1><p><a href="sessions.php">All</a> | <a href="sessions.php?active=1">Active only</a></p>';
render_table(query('SELECT ps.session_id, ps.booking_id, v.vehicle_number, ps.check_in_time, ps.check_out_time,
    TIMESTAMPDIFF(MINUTE, ps.check_in_time, COALESCE(ps.check_out_time, ?)) AS minutes, ps.total_fee, ps.session_status
    FROM PARKING_SESSION ps INNER JOIN BOOKING b ON b.booking_id = ps.booking_id INNER JOIN VEHICLE v ON v.vehicle_id = b.vehicle_id
    WHERE (? = 0 OR ps.check_out_time IS NULL)' . owner_scope() . ' ORDER BY ps.check_in_time DESC', [date('Y-m-d H:i:s'), $active])->fetchAll());
require __DIR__ . '/../includes/footer.php';

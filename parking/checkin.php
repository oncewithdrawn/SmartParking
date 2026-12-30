<?php
require __DIR__ . '/../includes/crud.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_action('parking/checkin.php', function () {
        $b = query("SELECT b.*, s.slot_status, s.area_id, s.vehicle_type FROM BOOKING b INNER JOIN PARKING_SLOT s ON s.slot_id = b.slot_id
            WHERE b.booking_id = ?" . owner_scope() . " FOR UPDATE", [(int) ($_POST['id'] ?? 0)])->fetch();
        if (!$b || $b['booking_status'] !== 'Confirmed') throw new RuntimeException('Only a confirmed booking can be checked in.');
        if (time() < strtotime($b['booking_start']) - 1800) throw new RuntimeException('Too early. Check-in opens 30 minutes before the start time.');
        if (time() >= strtotime($b['booking_end'])) throw new RuntimeException('This booking has ended. Cancel it and book again.');
        if ($b['slot_status'] === 'Occupied') throw new RuntimeException('Another vehicle is still in this slot.');
        $rate = query('SELECT rate_id FROM PARKING_RATE WHERE area_id = ? AND vehicle_type = ?', [$b['area_id'], $b['vehicle_type']])->fetchColumn();
        if (!$rate) throw new RuntimeException('Add a parking rate for this area and vehicle type first.');
        query('INSERT INTO PARKING_SESSION (booking_id, rate_id, check_in_time) VALUES (?,?,?)', [$b['booking_id'], $rate, date('Y-m-d H:i:s')]);
        query("UPDATE BOOKING SET booking_status = 'Checked In' WHERE booking_id = ?", [$b['booking_id']]);
        query("UPDATE PARKING_SLOT SET slot_status = 'Occupied' WHERE slot_id = ?", [$b['slot_id']]);
    }, 'Vehicle checked in.');
}
$title = 'Check in';
require __DIR__ . '/../includes/header.php';
echo '<h1>Check in</h1><p>Confirmed bookings. Check-in opens 30 minutes before the start time.</p>';
render_table(query("SELECT b.booking_id AS id, v.vehicle_number, a.area_name, s.slot_number, b.booking_start, b.booking_end
    FROM BOOKING b INNER JOIN VEHICLE v ON v.vehicle_id = b.vehicle_id INNER JOIN PARKING_SLOT s ON s.slot_id = b.slot_id
    INNER JOIN PARKING_AREA a ON a.area_id = s.area_id WHERE b.booking_status = 'Confirmed'" . owner_scope() . " ORDER BY b.booking_start")->fetchAll(),
    fn($row) => post_button((int) $row['id'], 'checkin', 'Check in', 'primary'));
require __DIR__ . '/../includes/footer.php';

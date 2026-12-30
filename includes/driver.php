<?php
// The logged-in driver. require_access() has already checked the role.
require_once __DIR__ . '/crud.php';
$driverId = (int) current_user()['user_id'];

const BOOKING_LIST = 'SELECT b.booking_id AS id, v.vehicle_number, a.area_name, s.slot_number, b.booking_start, b.booking_end, b.booking_status AS status
    FROM BOOKING b INNER JOIN VEHICLE v ON v.vehicle_id = b.vehicle_id INNER JOIN PARKING_SLOT s ON s.slot_id = b.slot_id
    INNER JOIN PARKING_AREA a ON a.area_id = s.area_id WHERE b.user_id = ?';

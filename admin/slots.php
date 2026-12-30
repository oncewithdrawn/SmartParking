<?php
require __DIR__ . '/../includes/crud.php';
$types = ['Car' => 'Car', 'Motorcycle' => 'Motorcycle', 'Van' => 'Van'];
crud_page([
    'title' => 'Parking slots', 'path' => 'admin/slots.php', 'key' => 'slot_id',
    'fields' => [
        'area_id' => ['Area', 'select', options('SELECT area_id, area_name FROM PARKING_AREA ORDER BY area_name')],
        'slot_number' => ['Slot number', 'text'], 'vehicle_type' => ['Vehicle type', 'select', $types],
        'slot_status' => ['Status', 'select', ['Available' => 'Available', 'Inactive' => 'Inactive']],
    ],
    'list' => 'SELECT s.slot_id AS id, a.area_name, s.slot_number, s.vehicle_type, s.slot_status
        FROM PARKING_SLOT s INNER JOIN PARKING_AREA a ON a.area_id = s.area_id ORDER BY a.area_name, s.slot_number',
    'get' => 'SELECT * FROM PARKING_SLOT WHERE slot_id = ?',
    'insert' => 'INSERT INTO PARKING_SLOT (area_id, slot_number, vehicle_type, slot_status) VALUES (?,?,?,?)',
    'update' => 'UPDATE PARKING_SLOT SET area_id=?, slot_number=?, vehicle_type=?, slot_status=? WHERE slot_id=?',
    'delete' => 'DELETE FROM PARKING_SLOT WHERE slot_id = ?',
    'check' => function (array $d, int $id) {
        $capacity = query('SELECT capacity FROM PARKING_AREA WHERE area_id = ? FOR UPDATE', [$d['area_id']])->fetchColumn();
        $used = query('SELECT COUNT(*) FROM PARKING_SLOT WHERE area_id = ? AND slot_id <> ?', [$d['area_id'], $id])->fetchColumn();
        if ($used >= $capacity) throw new RuntimeException('This area is already at capacity.');
        if ($id && query("SELECT COUNT(*) FROM BOOKING WHERE slot_id = ? AND booking_status IN ('Confirmed','Checked In')", [$id])->fetchColumn()) {
            throw new RuntimeException('This slot has an open booking and cannot be changed.');
        }
    },
]);

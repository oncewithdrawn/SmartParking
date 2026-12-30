<?php
require __DIR__ . '/../includes/crud.php';
crud_page([
    'title' => 'Parking rates', 'path' => 'admin/rates.php', 'key' => 'rate_id',
    'fields' => [
        'area_id' => ['Area', 'select', options('SELECT area_id, area_name FROM PARKING_AREA ORDER BY area_name')],
        'vehicle_type' => ['Vehicle type', 'select', ['Car' => 'Car', 'Motorcycle' => 'Motorcycle', 'Van' => 'Van']],
        'hourly_rate' => ['Hourly rate (BDT)', 'money'],
        'daily_rate' => ['Daily rate (BDT)', 'money'],
    ],
    'list' => 'SELECT r.rate_id AS id, a.area_name, r.vehicle_type, r.hourly_rate, r.daily_rate
        FROM PARKING_RATE r INNER JOIN PARKING_AREA a ON a.area_id = r.area_id ORDER BY a.area_name, r.vehicle_type',
    'get' => 'SELECT * FROM PARKING_RATE WHERE rate_id = ?',
    'insert' => 'INSERT INTO PARKING_RATE (area_id, vehicle_type, hourly_rate, daily_rate) VALUES (?,?,?,?)',
    'update' => 'UPDATE PARKING_RATE SET area_id=?, vehicle_type=?, hourly_rate=?, daily_rate=? WHERE rate_id=?',
    'delete' => 'DELETE FROM PARKING_RATE WHERE rate_id = ?',
    'check' => function (array $d, int $id) {
        if ($id && query('SELECT COUNT(*) FROM PARKING_SESSION WHERE rate_id = ?', [$id])->fetchColumn()) {
            throw new RuntimeException('Parking sessions already use this rate, so changing it would alter their fees.');
        }
    },
]);

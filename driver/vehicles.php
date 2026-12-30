<?php
require __DIR__ . '/../includes/driver.php';
crud_page([
    'title' => 'Vehicles', 'path' => 'driver/vehicles.php', 'key' => 'vehicle_id',
    'fields' => [
        'user_id' => ['Driver', 'select', [$driverId => current_user()['name']]],
        'vehicle_number' => ['Vehicle number', 'text'],
        'vehicle_type' => ['Vehicle type', 'select', ['Car' => 'Car', 'Motorcycle' => 'Motorcycle', 'Van' => 'Van']],
    ],
    'list' => "SELECT vehicle_id AS id, vehicle_number, vehicle_type FROM VEHICLE WHERE user_id = $driverId ORDER BY vehicle_number",
    'get' => "SELECT * FROM VEHICLE WHERE vehicle_id = ? AND user_id = $driverId",
    'insert' => 'INSERT INTO VEHICLE (user_id, vehicle_number, vehicle_type) VALUES (?,?,?)',
    'update' => 'UPDATE VEHICLE SET user_id=?, vehicle_number=?, vehicle_type=? WHERE vehicle_id=?',
    'delete' => "DELETE FROM VEHICLE WHERE vehicle_id = ? AND user_id = $driverId",
    'check' => function (array $d, int $id) {
        if ($id && query('SELECT COUNT(*) FROM BOOKING WHERE vehicle_id = ?', [$id])->fetchColumn()) {
            throw new RuntimeException('This vehicle has bookings, so it cannot be changed.');
        }
    },
]);

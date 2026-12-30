<?php
require __DIR__ . '/../includes/crud.php';
crud_page([
    'title' => 'Parking areas', 'path' => 'admin/areas.php', 'key' => 'area_id',
    'fields' => [
        'owner_user_id' => ['Owner', 'select', options('SELECT user_id, business_name FROM PARKING_OWNER ORDER BY business_name')],
        'admin_user_id' => ['Admin', 'select', options('SELECT a.user_id, u.name FROM ADMIN a INNER JOIN `USER` u ON u.user_id = a.user_id')],
        'area_name' => ['Area name', 'text'], 'address' => ['Address', 'text'], 'capacity' => ['Capacity', 'int'],
        'opening_hours' => ['Opening hours (07:00-23:00)', 'text'],
        'status' => ['Status', 'select', ['Active' => 'Active', 'Inactive' => 'Inactive']],
    ],
    'list' => 'SELECT a.area_id AS id, a.area_name, a.address, o.business_name AS owner, a.capacity, a.opening_hours, a.status
        FROM PARKING_AREA a INNER JOIN PARKING_OWNER o ON o.user_id = a.owner_user_id ORDER BY a.area_name',
    'get' => 'SELECT * FROM PARKING_AREA WHERE area_id = ?',
    'insert' => 'INSERT INTO PARKING_AREA (owner_user_id, admin_user_id, area_name, address, capacity, opening_hours, status) VALUES (?,?,?,?,?,?,?)',
    'update' => 'UPDATE PARKING_AREA SET owner_user_id=?, admin_user_id=?, area_name=?, address=?, capacity=?, opening_hours=?, status=? WHERE area_id=?',
    'delete' => 'DELETE FROM PARKING_AREA WHERE area_id = ?',
    'check' => function (array $d, int $id) {
        $time = '([01][0-9]|2[0-3]):[0-5][0-9]';
        if (!preg_match("/^$time-$time$/", $d['opening_hours']) || substr($d['opening_hours'], 0, 5) >= substr($d['opening_hours'], 6)) {
            throw new RuntimeException('Write opening hours like 07:00-23:00, closing after opening.');
        }
        if ($id && $d['capacity'] < query('SELECT COUNT(*) FROM PARKING_SLOT WHERE area_id = ?', [$id])->fetchColumn()) {
            throw new RuntimeException('Capacity is lower than the number of slots in this area.');
        }
    },
]);

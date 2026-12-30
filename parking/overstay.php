<?php
require __DIR__ . '/../includes/crud.php';
$title = 'Overstays';
require __DIR__ . '/../includes/header.php';
$now = date('Y-m-d H:i:s');
$rows = query('SELECT v.vehicle_number, s.slot_number, ps.check_in_time, b.booking_end, ps.check_out_time,
    TIMESTAMPDIFF(MINUTE, b.booking_end, COALESCE(ps.check_out_time, ?)) AS minutes_over, r.hourly_rate, r.daily_rate
    FROM PARKING_SESSION ps INNER JOIN BOOKING b ON b.booking_id = ps.booking_id INNER JOIN VEHICLE v ON v.vehicle_id = b.vehicle_id
    INNER JOIN PARKING_SLOT s ON s.slot_id = b.slot_id INNER JOIN PARKING_RATE r ON r.rate_id = ps.rate_id
    WHERE TIMESTAMPDIFF(MINUTE, b.booking_end, COALESCE(ps.check_out_time, ?)) > 0' . owner_scope() . ' ORDER BY ps.check_out_time IS NULL DESC, b.booking_end', [$now, $now])->fetchAll();
foreach ($rows as &$row) {
    $end = strtotime($row['booking_end']);
    $out = strtotime($row['check_out_time'] ?? $now);
    $row['extra_charge'] = number_format(stay_cost(max(strtotime($row['check_in_time']), $end), $out, (float) $row['hourly_rate'], (float) $row['daily_rate']), 2);
    $row['check_out_time'] ??= 'Still parked';
    unset($row['hourly_rate'], $row['daily_rate'], $row['check_in_time']);
}
unset($row);
echo '<h1>Overstays</h1><p>Vehicles that stayed past their booked end time. Charges for parked vehicles are estimates.</p>';
render_table($rows);
require __DIR__ . '/../includes/footer.php';

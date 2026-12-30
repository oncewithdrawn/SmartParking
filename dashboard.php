<?php
$title = 'Dashboard';
require __DIR__ . '/includes/header.php';
try {
    $stats = query("SELECT
        (SELECT COUNT(*) FROM PARKING_AREA) AS `Parking areas`,
        (SELECT COUNT(*) FROM PARKING_SLOT) AS `Total slots`,
        (SELECT COUNT(*) FROM PARKING_SLOT WHERE slot_status = 'Available') AS `Available slots`,
        (SELECT COUNT(*) FROM PARKING_SLOT WHERE slot_status = 'Occupied') AS `Occupied slots`,
        (SELECT COUNT(*) FROM BOOKING) AS `Total bookings`,
        (SELECT COUNT(*) FROM PARKING_SESSION WHERE session_status = 'Active') AS `Active sessions`,
        (SELECT COALESCE(SUM(amount),0) FROM PAYMENT WHERE payment_status = 'Paid') AS `Revenue (BDT)`")->fetch();
    $recent = query("SELECT b.booking_id, u.name, v.vehicle_number, a.area_name, s.slot_number, b.booking_start, b.booking_status
        FROM BOOKING b
        INNER JOIN `USER` u ON u.user_id = b.user_id
        INNER JOIN VEHICLE v ON v.vehicle_id = b.vehicle_id
        INNER JOIN PARKING_SLOT s ON s.slot_id = b.slot_id
        INNER JOIN PARKING_AREA a ON a.area_id = s.area_id
        ORDER BY b.booking_id DESC LIMIT 8")->fetchAll();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    echo '<div class="alert alert-danger">Could not load the dashboard. Check that both SQL files were imported.</div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
?>
<h1>Dashboard</h1>
<div class="stats">
<?php foreach ($stats as $label => $value): ?>
    <div class="stat"><strong><?= e($value) ?></strong><?= e($label) ?></div>
<?php endforeach; ?>
</div>
<h2 class="h5">Bay map</h2>
<?php bays(); ?>
<h2 class="h5">Recent bookings</h2>
<?php if (!$recent): ?>
<p>No bookings yet.</p>
<?php else: ?>
<div class="table-responsive"><table class="table table-striped">
<thead><tr><th>ID</th><th>Driver</th><th>Vehicle</th><th>Area</th><th>Slot</th><th>Starts</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($recent as $row): ?>
<tr><?php foreach ($row as $cell): ?><td><?= e($cell) ?></td><?php endforeach; ?></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; require __DIR__ . '/includes/footer.php'; ?>

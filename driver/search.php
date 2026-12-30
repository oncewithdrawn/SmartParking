<?php
require __DIR__ . '/../includes/driver.php';
$q = trim((string) ($_GET['q'] ?? ''));
$type = (string) ($_GET['type'] ?? '');
$free = isset($_GET['free']) ? 1 : 0;
$title = 'Find parking';
require __DIR__ . '/../includes/header.php';
?>
<h1>Find parking</h1>
<form class="card-box d-flex flex-wrap gap-2 mb-3 align-items-center">
<input class="form-control w-auto" name="q" value="<?= e($q) ?>" placeholder="Area or address" aria-label="Area or address">
<select class="form-select w-auto" name="type" aria-label="Vehicle type"><option value="">All vehicle types</option>
<?php foreach (['Car', 'Motorcycle', 'Van'] as $t): ?><option <?= $t === $type ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select>
<label><input type="checkbox" name="free" <?= $free ? 'checked' : '' ?>> Available now only</label>
<button class="btn btn-primary">Search</button>
</form>
<?php
$like = '%' . $q . '%';
render_table(query("SELECT s.slot_id AS id, a.area_name, a.address, s.slot_number, s.vehicle_type, s.slot_status,
    (SELECT MIN(b.booking_start) FROM BOOKING b WHERE b.slot_id = s.slot_id AND b.booking_status = 'Confirmed' AND b.booking_start > NOW()) AS next_booking,
    (SELECT CONCAT('Hourly ', r.hourly_rate, ', daily ', r.daily_rate) FROM PARKING_RATE r
        WHERE r.area_id = a.area_id AND r.vehicle_type = s.vehicle_type) AS rates_bdt
    FROM PARKING_SLOT s INNER JOIN PARKING_AREA a ON a.area_id = s.area_id
    WHERE a.status = 'Active' AND s.slot_status <> 'Inactive' AND (a.area_name LIKE ? OR a.address LIKE ?)
      AND (? = '' OR s.vehicle_type = ?) AND (? = 0 OR s.slot_status = 'Available')
    ORDER BY a.area_name, s.slot_number", [$like, $like, $type, $type, $free])->fetchAll(), function ($row) {
    echo '<a class="btn btn-sm btn-primary" href="bookings.php?slot=' . (int) $row['id'] . '">Book</a>';
});
require __DIR__ . '/../includes/footer.php';

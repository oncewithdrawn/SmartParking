<?php
require __DIR__ . '/../includes/driver.php';

function create_booking(int $driverId): void
{
    $start = strtotime((string) ($_POST['start_time'] ?? ''));
    $end = strtotime((string) ($_POST['end_time'] ?? ''));
    if (!$start || !$end || $end <= $start) throw new RuntimeException('The end time must be after the start time.');
    if ($start < time() - 300) throw new RuntimeException('The start time is in the past.');
    // Locking the slot row makes two people booking it at once wait for each other.
    $slot = query("SELECT s.*, a.opening_hours FROM PARKING_SLOT s INNER JOIN PARKING_AREA a ON a.area_id = s.area_id
        WHERE s.slot_id = ? AND s.slot_status <> 'Inactive' AND a.status = 'Active' FOR UPDATE", [(int) ($_POST['slot_id'] ?? 0)])->fetch();
    if (!$slot) throw new RuntimeException('That slot is not available.');
    $vehicle = query('SELECT * FROM VEHICLE WHERE vehicle_id = ? AND user_id = ? FOR UPDATE', [(int) ($_POST['vehicle_id'] ?? 0), $driverId])->fetch();
    if (!$vehicle) throw new RuntimeException('Choose one of your vehicles.');
    if ($vehicle['vehicle_type'] !== $slot['vehicle_type']) throw new RuntimeException('This slot is for a ' . $slot['vehicle_type'] . '.');
    [$open, $close] = explode('-', $slot['opening_hours']);
    foreach ([$start, $end] as $time) {
        if (date('H:i', $time) < $open || date('H:i', $time) > $close) throw new RuntimeException('Choose times within opening hours.');
    }
    if (!query('SELECT 1 FROM PARKING_RATE WHERE area_id = ? AND vehicle_type = ?', [$slot['area_id'], $slot['vehicle_type']])->fetch()) {
        throw new RuntimeException('This area has no rate for that vehicle type yet.');
    }
    $from = date('Y-m-d H:i:s', $start);
    $to = date('Y-m-d H:i:s', $end);
    $clash = query("SELECT COUNT(*) FROM BOOKING WHERE (slot_id = ? OR vehicle_id = ?) AND booking_status IN ('Confirmed','Checked In')
        AND booking_start < ? AND booking_end > ?", [$slot['slot_id'], $vehicle['vehicle_id'], $to, $from])->fetchColumn();
    if ($clash) throw new RuntimeException('The slot or vehicle is already booked during that time.');
    query('INSERT INTO BOOKING (user_id, vehicle_id, slot_id, booking_start, booking_end) VALUES (?,?,?,?,?)',
        [$driverId, $vehicle['vehicle_id'], $slot['slot_id'], $from, $to]);
}

function cancel_booking(int $driverId): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $slot = query("SELECT slot_id FROM BOOKING WHERE booking_id = ? AND user_id = ? AND booking_status = 'Confirmed' FOR UPDATE", [$id, $driverId])->fetchColumn();
    if (!$slot) throw new RuntimeException('Only your confirmed bookings can be cancelled.');
    query("UPDATE BOOKING SET booking_status = 'Cancelled' WHERE booking_id = ?", [$id]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cancel = ($_POST['action'] ?? '') === 'cancel';
    post_action('driver/bookings.php', fn() => $cancel ? cancel_booking($driverId) : create_booking($driverId),
        $cancel ? 'Booking cancelled.' : 'Slot booked.');
}
$vehicles = query('SELECT vehicle_id, vehicle_number, vehicle_type FROM VEHICLE WHERE user_id = ?', [$driverId])->fetchAll();
$slots = query("SELECT s.slot_id, CONCAT(a.area_name, ', ', s.slot_number, ' (', s.vehicle_type, ')') AS label FROM PARKING_SLOT s
    INNER JOIN PARKING_AREA a ON a.area_id = s.area_id WHERE a.status = 'Active' AND s.slot_status <> 'Inactive' ORDER BY label")->fetchAll();
$title = 'Book a slot';
require __DIR__ . '/../includes/header.php';
echo '<h1>Book a slot</h1>';
?>
<form method="post" class="row g-2 mb-4">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<div class="col-md-4"><label class="form-label" for="v">Vehicle</label><select class="form-select" id="v" name="vehicle_id" required>
<?php foreach ($vehicles as $v): ?><option value="<?= (int) $v['vehicle_id'] ?>"><?= e($v['vehicle_number'] . ' (' . $v['vehicle_type'] . ')') ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label" for="s">Area and slot</label><select class="form-select" id="s" name="slot_id" required>
<?php foreach ($slots as $s): ?><option value="<?= (int) $s['slot_id'] ?>" <?= (int) ($_GET['slot'] ?? 0) === (int) $s['slot_id'] ? 'selected' : '' ?>><?= e($s['label']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label" for="f">Start</label><input class="form-control" type="datetime-local" id="f" name="start_time" required></div>
<div class="col-md-4"><label class="form-label" for="t">End</label><input class="form-control" type="datetime-local" id="t" name="end_time" required></div>
<div class="col-12"><button class="btn btn-primary">Book slot</button></div>
</form>
<h2 class="h5">Current bookings</h2>
<?php
render_table(query(BOOKING_LIST . " AND b.booking_status IN ('Confirmed','Checked In') ORDER BY b.booking_start", [$driverId])->fetchAll(), function ($row) {
    if ($row['status'] === 'Confirmed') post_button((int) $row['id'], 'cancel', 'Cancel booking');
});
require __DIR__ . '/../includes/footer.php';

<?php
require __DIR__ . '/../includes/crud.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    post_action('admin/bookings.php', function () use ($id) {
        $found = query("SELECT booking_id FROM BOOKING WHERE booking_id = ? AND booking_status = 'Confirmed' FOR UPDATE", [$id])->fetchColumn();
        if (!$found) throw new RuntimeException('Only confirmed bookings can be cancelled.');
        query("UPDATE BOOKING SET booking_status = 'Cancelled' WHERE booking_id = ?", [$id]);
    }, 'Booking cancelled.');
}
$status = (string) ($_GET['status'] ?? '');
$title = 'All bookings';
require __DIR__ . '/../includes/header.php';
echo '<h1>All bookings</h1><form class="d-flex gap-2 mb-3"><select class="form-select w-auto" name="status" aria-label="Status"><option value="">All statuses</option>';
foreach (['Confirmed', 'Checked In', 'Completed', 'Cancelled'] as $s) echo '<option' . ($s === $status ? ' selected' : '') . '>' . $s . '</option>';
echo '</select><button class="btn btn-primary">Filter</button></form>';
render_table(query("SELECT b.booking_id AS id, u.name, v.vehicle_number, a.area_name, s.slot_number, b.booking_start, b.booking_end, b.booking_status AS status
    FROM BOOKING b INNER JOIN `USER` u ON u.user_id = b.user_id INNER JOIN VEHICLE v ON v.vehicle_id = b.vehicle_id
    INNER JOIN PARKING_SLOT s ON s.slot_id = b.slot_id INNER JOIN PARKING_AREA a ON a.area_id = s.area_id
    WHERE ? = '' OR b.booking_status = ? ORDER BY b.booking_start DESC", [$status, $status])->fetchAll(), function ($row) {
    if ($row['status'] === 'Confirmed') post_button((int) $row['id'], 'cancel', 'Cancel booking');
});
require __DIR__ . '/../includes/footer.php';

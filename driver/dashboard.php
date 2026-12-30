<?php
require __DIR__ . '/../includes/driver.php';
$title = 'My dashboard';
require __DIR__ . '/../includes/header.php';
echo '<h1>My dashboard</h1>';
$stats = query("SELECT (SELECT COUNT(*) FROM VEHICLE WHERE user_id = ?) AS `Vehicles`,
    (SELECT COUNT(*) FROM BOOKING WHERE user_id = ? AND booking_status IN ('Confirmed','Checked In')) AS `Open bookings`,
    (SELECT COUNT(*) FROM SUBSCRIPTION WHERE user_id = ? AND CURDATE() BETWEEN start_date AND end_date) AS `Active subscriptions`",
    [$driverId, $driverId, $driverId])->fetch();
echo '<div class="stats">';
foreach ($stats as $label => $value) echo '<div class="stat"><strong>' . e($value) . '</strong>' . e($label) . '</div>';
echo '</div><h2 class="h5">Open bookings</h2>';
render_table(query(BOOKING_LIST . " AND b.booking_status IN ('Confirmed','Checked In') ORDER BY b.booking_start", [$driverId])->fetchAll());
require __DIR__ . '/../includes/footer.php';

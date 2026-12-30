<nav class="sidebar" aria-label="Main">
<?php
$groups = [
    'Overview' => ['index.php' => 'Home', 'dashboard.php' => 'Dashboard'],
    'Driver' => ['driver/dashboard.php' => 'My dashboard', 'driver/search.php' => 'Find parking', 'driver/bookings.php' => 'Book a slot',
        'driver/vehicles.php' => 'My vehicles', 'driver/subscriptions.php' => 'Subscriptions', 'driver/history.php' => 'History'],
    'Parking' => ['parking/checkin.php' => 'Check in', 'parking/checkout.php' => 'Check out', 'parking/sessions.php' => 'Sessions',
        'parking/overstay.php' => 'Overstays', 'payments/payments.php' => 'Payments'],
    'Admin' => ['admin/areas.php' => 'Parking areas', 'admin/slots.php' => 'Parking slots', 'admin/rates.php' => 'Rates',
        'admin/users.php' => 'Users', 'admin/bookings.php' => 'All bookings', 'admin/payments.php' => 'Payment records', 'admin/reports.php' => 'Reports'],
];
foreach ($groups as $group => $links):
    $links = array_filter($links, fn($path) => allowed($path, current_user()), ARRAY_FILTER_USE_KEY);
    if (!$links) continue;
    echo '<h2>' . e($group) . '</h2>';
    foreach ($links as $path => $label):
        $active = str_ends_with($_SERVER['SCRIPT_NAME'], BASE_URL . $path) ? ' class="active" aria-current="page"' : '';
        echo '<a href="' . e(BASE_URL . $path) . '"' . $active . '>' . e($label) . '</a>';
    endforeach;
endforeach;
?>
</nav>

<?php
require __DIR__ . '/../includes/crud.php';
$title = 'Payment records';
require __DIR__ . '/../includes/header.php';
echo '<h1>Payment records</h1>';
render_table(query('SELECT p.payment_id, u.name, p.payment_type, COALESCE(p.booking_id, p.subscription_id) AS reference,
    p.amount, p.payment_method, p.payment_status, p.payment_date
    FROM PAYMENT p INNER JOIN `USER` u ON u.user_id = p.user_id
    ORDER BY p.payment_date DESC')->fetchAll());
require __DIR__ . '/../includes/footer.php';

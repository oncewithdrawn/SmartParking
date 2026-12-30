<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
}

function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function redirect(string $path): void { header('Location: ' . BASE_URL . $path); exit; }

function flash(string $type, string $message): void { $_SESSION['flash'] = compact('type', 'message'); }

function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }

function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('This form expired. Go back, reload the page and try again.');
    }
}

function bays(?int $areaId = null): void
{
    $rows = query('SELECT a.area_name, s.slot_number, s.vehicle_type, s.slot_status AS status FROM PARKING_SLOT s
        INNER JOIN PARKING_AREA a ON a.area_id = s.area_id WHERE ? IS NULL OR a.area_id = ?
        ORDER BY a.area_name, s.slot_number', [$areaId, $areaId])->fetchAll();
    echo '<div class="lot">';
    foreach ($rows as $s) {
        echo '<div class="bay ' . e(strtolower($s['status'])) . '" title="' . e($s['area_name']) . '"><b>' . e($s['slot_number'])
            . '</b><span>' . e($s['vehicle_type']) . '</span><span>' . e($s['status']) . '</span></div>';
    }
    echo $rows ? '</div>' : '<p>No slots yet.</p></div>';
}

/* Hourly rate for each started hour. A day never costs more than the daily rate. */
function stay_cost(int $from, int $to, float $hourly, float $daily): float
{
    $hours = max(1, (int) ceil(intdiv(max(0, $to - $from), 60) / 60));
    return intdiv($hours, 24) * $daily + min(($hours % 24) * $hourly, $daily);
}

/* Discount rule: a paid yearly subscription gives 20%, a paid monthly one 10%. */
function subscriber_discount(int $userId, string $date): int
{
    $months = (int) query("SELECT COALESCE(MAX(pl.duration), 0) FROM SUBSCRIPTION s
        INNER JOIN SUBSCRIPTION_PLAN pl ON pl.plan_id = s.plan_id
        INNER JOIN PAYMENT p ON p.subscription_id = s.subscription_id AND p.payment_status = 'Paid'
        WHERE s.user_id = ? AND ? BETWEEN s.start_date AND s.end_date", [$userId, $date])->fetchColumn();
    return $months >= 12 ? 20 : ($months > 0 ? 10 : 0);
}

/* Booked time plus, if the vehicle stayed past the booking, the extra time billed separately. */
function parking_fee(int $in, int $out, int $bookedEnd, float $hourly, float $daily, int $discount = 0): float
{
    // The subscriber discount covers booked time only, never the overstay.
    $fee = stay_cost($in, min($out, $bookedEnd), $hourly, $daily) * (100 - $discount) / 100;
    if ($out - $bookedEnd >= 60) $fee += stay_cost(max($in, $bookedEnd), $out, $hourly, $daily);
    return round($fee, 2);
}

/* Statuses that depend on the clock are recalculated on each request. Inactive slots are left alone. */
function sync_slot_status(): void
{
    query("UPDATE PARKING_SLOT s SET s.slot_status = CASE
        WHEN EXISTS (SELECT 1 FROM BOOKING b WHERE b.slot_id = s.slot_id AND b.booking_status = 'Checked In') THEN 'Occupied'
        WHEN EXISTS (SELECT 1 FROM BOOKING b WHERE b.slot_id = s.slot_id AND b.booking_status = 'Confirmed'
            AND NOW() >= b.booking_start - INTERVAL 30 MINUTE AND NOW() < b.booking_end) THEN 'Reserved'
        ELSE 'Available' END
        WHERE s.slot_status <> 'Inactive'");
    query("UPDATE SUBSCRIPTION SET subscription_status = 'Expired' WHERE end_date < CURDATE() AND subscription_status = 'Active'");
}

require_access();
sync_slot_status();

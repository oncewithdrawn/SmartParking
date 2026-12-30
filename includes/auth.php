<?php
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        // Read from the database on every request, so removed users and roles lose access at once.
        $user = query('SELECT u.user_id, u.name, d.user_id IS NOT NULL AS driver, o.user_id IS NOT NULL AS owner, a.user_id IS NOT NULL AS admin
            FROM `USER` u LEFT JOIN DRIVER d ON d.user_id = u.user_id LEFT JOIN PARKING_OWNER o ON o.user_id = u.user_id
            LEFT JOIN ADMIN a ON a.user_id = u.user_id WHERE u.user_id = ? AND u.account_status = \'Active\'', [$_SESSION['user_id'] ?? 0])->fetch() ?: null;
    }
    return $user;
}

/* One rule set, used both to guard pages and to build the menu. Unknown pages are refused. */
function allowed(string $path, array $user): bool
{
    $path = strtolower($path);
    if (in_array($path, ['index.php', 'logout.php', 'password.php'], true)) return true;
    return match (explode('/', $path)[0]) {
        'admin', 'payments', 'dashboard.php' => (bool) $user['admin'],
        'driver' => (bool) $user['driver'],
        'parking' => $user['admin'] || $user['owner'],
        default => false,
    };
}

/* Limits a parking owner to bookings in their own areas. Queries must call BOOKING "b". */
function owner_scope(): string
{
    $user = current_user();
    if ($user['admin']) return '';
    return ' AND b.slot_id IN (SELECT s9.slot_id FROM PARKING_SLOT s9 INNER JOIN PARKING_AREA a9 ON a9.area_id = s9.area_id
        WHERE a9.owner_user_id = ' . (int) $user['user_id'] . ')';
}

function require_access(): void
{
    $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $path = strtolower(substr(str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'])), strlen($root) + 1));
    if (in_array($path, ['login.php', 'register.php', 'forgot.php'], true)) return;
    $user = current_user();
    if (!$user) redirect('login.php');
    if (!allowed($path, $user)) {
        http_response_code(403);
        exit('You do not have access to this page. <a href="' . BASE_URL . 'index.php">Go home</a>');
    }
}

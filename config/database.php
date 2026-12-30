<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=localhost;dbname=smart_parking;charset=utf8mb4', 'root', '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("SET time_zone = '+06:00'"); // same clock as PHP (Asia/Dhaka)
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit('Cannot connect to the database. Start MySQL in XAMPP and import the SQL files.');
        }
    }
    return $pdo;
}

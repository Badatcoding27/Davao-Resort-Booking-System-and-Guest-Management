<?php
// ============================================================
//  includes/config.php  —  Database connection
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // default XAMPP has no password
define('DB_NAME', 'resort_booking');
define('SITE_NAME', 'DavaoLux');
define('SITE_URL',  'http://localhost/resort_booking');
define('TAX_RATE',  0.12);

// PDO connection
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:40px;color:#991b1b;background:#fee2e2;border-radius:8px;margin:40px auto;max-width:600px">
                <h2>⚠ Database Connection Error</h2>
                <p>Could not connect to MySQL. Make sure XAMPP is running and the database <strong>resort_booking</strong> exists.</p>
                <p style="font-size:12px;color:#b91c1c">' . htmlspecialchars($e->getMessage()) . '</p>
                <p>Run <code>database.sql</code> in phpMyAdmin first.</p>
            </div>');
        }
    }
    return $pdo;
}

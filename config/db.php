<?php
/**
 * Database Connection Configurator
 * Supports environment variables (DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_CHARSET)
 * with safe local XAMPP defaults. Never exposes credentials or exception details.
 */

$host    = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? 'localhost');
$db      = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'luxury_db');
$user    = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'root');
$pass    = getenv('DB_PASS');
if ($pass === false) {
    $pass = $_ENV['DB_PASS'] ?? ''; // Blank for default local XAMPP MySQL
}
$charset = getenv('DB_CHARSET') ?: ($_ENV['DB_CHARSET'] ?? 'utf8mb4');

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    if (file_exists(__DIR__ . '/../includes/error_monitor.php')) {
        require_once __DIR__ . '/../includes/error_monitor.php';
        ErrorMonitor::init($pdo, dirname(__DIR__));
    }
} catch (\PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());

    if (php_sapi_name() === 'cli') {
        fwrite(STDERR, "Database connection failed (DB_CONN_ERR).\n");
        exit(1);
    }

    http_response_code(503);
    $reqUri = $_SERVER['REQUEST_URI'] ?? '';
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $isApi = (stripos($reqUri, '/api/') !== false) || (stripos($accept, 'application/json') !== false);

    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error'   => 'Service temporarily unavailable. Reference: DB_CONN_ERR'
        ]);
        exit;
    }

    die("<div style='background-color:#111;color:#d4af37;font-family:sans-serif;text-align:center;padding:50px;border:1px solid #d4af37;margin:50px auto;max-width:600px;border-radius:8px;'>
            <h2>Store Temporarily Offline</h2>
            <p>We are currently experiencing database connection issues. Please check back shortly.</p>
            <small style='color:#888;'>Reference: DB_CONN_ERR</small>
          </div>");
}
?>

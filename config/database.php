<?php
/**
 * Database Connection Configuration (PDO MySQL)
 */

define('DB_HOST', getenv('EMS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('EMS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('EMS_DB_NAME') ?: 'ems_task_monitor');
define('DB_USER', getenv('EMS_DB_USER') ?: 'root');
define('DB_PASS', getenv('EMS_DB_PASS') !== false ? getenv('EMS_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Database connection failed. Please ensure MySQL is running and configured.'
            ]);
            exit;
        }
        die('Database connection failed. Please check config/database.php and verify MySQL is running.');
    }

    return $pdo;
}

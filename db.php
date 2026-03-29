<?php
/**
 * Database configuration & connection singleton.
 * Constants are guarded with defined() so this file is safe
 * to require multiple times or after config/app.php.
 */
defined('DB_HOST')       || define('DB_HOST',       getenv('DB_HOST') ?: 'localhost');
defined('DB_USER')       || define('DB_USER',       getenv('DB_USER') ?: 'root');
defined('DB_PASS')       || define('DB_PASS',       getenv('DB_PASS') ?: '');
defined('DB_NAME')       || define('DB_NAME',       getenv('DB_NAME') ?: 'reimbursement_db');
defined('BASE_CURRENCY') || define('BASE_CURRENCY', getenv('BASE_CURRENCY') ?: 'USD');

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
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('A database error occurred. Please try again later.');
        }
    }
    return $pdo;
}

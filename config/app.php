<?php
/**
 * Application Configuration
 * Integrated Employee Management and Task Monitoring System
 */

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Integrated Employee Management and Task Monitoring System');
    define('APP_SHORT_NAME', 'WorkPulse EMS');
    define('APP_ROOT', dirname(__DIR__));
    define('LATE_CUTOFF_TIME', '09:30:00');
    define('DEFAULT_TIMEZONE', 'Asia/Dhaka');

    date_default_timezone_set(DEFAULT_TIMEZONE);

    // Automatically resolve base URL for both XAMPP subdirectories and built-in PHP server
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(APP_ROOT);
    $baseUrl = '';

    if ($docRoot && $appRoot) {
        $normDoc = rtrim(str_replace('\\', '/', $docRoot), '/');
        $normApp = rtrim(str_replace('\\', '/', $appRoot), '/');
        if (strpos($normApp, $normDoc) === 0) {
            $baseUrl = substr($normApp, strlen($normDoc));
        }
    }

    define('BASE_URL', $baseUrl === '/' ? '' : $baseUrl);
}

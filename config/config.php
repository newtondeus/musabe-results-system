<?php
/**
 * Musabe Girls Secondary School - Results System
 * Application & Database Configuration
 */

define('APP_NAME', 'Musabe Girls Secondary School - Results System');
define('APP_SHORT_NAME', 'Musabe Girls');
define('ACADEMIC_YEAR', '2026');

// Database credentials (override with environment variables if set)
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'musabe_results');
define('DB_USER', getenv('DB_USER') ?: 'musabe_user');
define('DB_PASS', getenv('DB_PASS') ?: 'musabe_pass_2026');
define('DB_CHARSET', 'utf8mb4');

// Base URL auto-detection (works in root or subdirectory like /musabe-results-system)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (str_ends_with($scriptDir, '/api')) {
    $scriptDir = dirname($scriptDir);
}
$baseUrl = rtrim($scriptDir, '/');
define('BASE_URL', $baseUrl === '' ? '' : $baseUrl);

// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Default timezone (Tanzania)
date_default_timezone_set('Africa/Dar_es_Salaam');

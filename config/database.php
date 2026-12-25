<?php
/**
 * PDO MySQL Connection Singleton
 */

require_once __DIR__ . '/config.php';

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // For API requests return JSON error
            if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
                exit;
            }
            die(
                '<div style="font-family:Inter,sans-serif;max-width:560px;margin:80px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#991b1b;">'
                . '<h2 style="margin:0 0 8px;font-size:18px;">Database Connection Error</h2>'
                . '<p style="margin:0 0 12px;font-size:14px;">Could not connect to MySQL database <strong>' . htmlspecialchars(DB_NAME) . '</strong>.</p>'
                . '<p style="margin:0;font-size:12px;color:#b91c1c;">' . htmlspecialchars($e->getMessage()) . '</p>'
                . '</div>'
            );
        }
    }

    return $pdo;
}

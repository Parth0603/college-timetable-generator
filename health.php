<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

try {
    db()->query('SELECT 1 FROM admins LIMIT 1');
    $healthy = true;
} catch (Throwable $exception) {
    http_response_code(503);
    $healthy = false;
}
echo json_encode([
    'status' => $healthy ? 'healthy' : 'unavailable',
    'timestamp' => date('c'),
    'app' => 'College Timetable Generator',
    'database' => $healthy ? 'connected' : 'unavailable',
]);

<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

try {
    $db = db();
    $healthy = (bool)$db->query('SELECT 1 FROM admins LIMIT 1')->fetchColumn();
} catch (Throwable $exception) {
    $healthy = false;
}
if (!$healthy) http_response_code(503);
echo json_encode([
    'status' => $healthy ? 'healthy' : 'unavailable',
    'timestamp' => date('c'),
    'app' => 'College Timetable Generator',
    'database' => $healthy ? 'connected' : 'unavailable',
    'database_engine' => $healthy ? $db->getAttribute(PDO::ATTR_DRIVER_NAME) : null,
]);

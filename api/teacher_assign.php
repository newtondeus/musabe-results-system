<?php
/**
 * JSON API: Assign / Unassign Class Teacher for a Stream
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
if (!verifyCsrf($input['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token']);
    exit;
}

$streamId  = (int) ($input['stream_id'] ?? 0);
$teacherId = !empty($input['teacher_id']) ? (int) $input['teacher_id'] : null;

if ($streamId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid stream ID']);
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("UPDATE class_streams SET class_teacher_id = ? WHERE id = ?");
$stmt->execute([$teacherId, $streamId]);

$stInfo = $pdo->prepare("SELECT form_level, stream_name FROM class_streams WHERE id = ?");
$stInfo->execute([$streamId]);
$row = $stInfo->fetch();

$label = $row ? "{$row['form_level']} Stream {$row['stream_name']}" : "stream";
echo json_encode(['success' => true, 'message' => "Updated class teacher for {$label}"]);

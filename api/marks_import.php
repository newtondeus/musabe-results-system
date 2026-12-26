<?php
/**
 * JSON API: Bulk import parsed Excel/CSV marks into MySQL
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin', 'teacher']);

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

$examId    = (int) ($input['exam_id'] ?? 0);
$subjectId = (int) ($input['subject_id'] ?? 0);
$rows      = $input['rows'] ?? [];

if ($examId <= 0 || $subjectId <= 0 || !is_array($rows) || empty($rows)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid import payload']);
    exit;
}

$pdo = getDB();
$enteredBy = currentUserProfile()['name'];

$findStudent = $pdo->prepare("SELECT id, form_level, stream_name FROM students WHERE admission_no = ?");
$upsertMark  = $pdo->prepare("
    INSERT INTO marks (exam_id, student_id, subject_id, score, entered_by)
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE score = VALUES(score), entered_by = VALUES(entered_by)
");

$isTeacher = currentRole() === 'teacher';
$teacherId = currentTeacherId();
$imported = 0;
$skipped  = 0;
$denied   = 0;

$pdo->beginTransaction();
try {
    foreach ($rows as $row) {
        $adm = strtoupper(trim((string) ($row['AdmissionNo'] ?? '')));
        $raw = $row['Marks'] ?? null;

        if ($adm === '' || $raw === '' || $raw === null || !is_numeric($raw)) {
            $skipped++;
            continue;
        }

        $findStudent->execute([$adm]);
        $student = $findStudent->fetch();
        if (!$student) {
            $skipped++;
            continue;
        }

        if ($isTeacher && !teacherCanAccessSubjectClass($pdo, $teacherId, $student['form_level'], $student['stream_name'], $subjectId)) {
            $denied++;
            continue;
        }

        $score = (int) max(0, min(100, round((float) $raw)));
        $upsertMark->execute([$examId, (int) $student['id'], $subjectId, $score, $enteredBy]);
        $imported++;
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Import failed: ' . $e->getMessage()]);
    exit;
}

if ($imported === 0 && $denied > 0) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Access denied. You are not assigned to this subject in these students\' class(es).',
    ]);
    exit;
}

$msg = "Imported {$imported} mark" . ($imported === 1 ? '' : 's') . " successfully";
if ($skipped > 0) {
    $msg .= " ({$skipped} skipped)";
}
if ($denied > 0) {
    $msg .= " ({$denied} blocked — unassigned class/subject)";
}

echo json_encode([
    'success'  => true,
    'imported' => $imported,
    'skipped'  => $skipped,
    'message'  => $msg,
]);

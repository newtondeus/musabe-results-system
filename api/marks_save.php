<?php
/**
 * JSON API: Auto-save or clear a single student mark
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
$studentId = (int) ($input['student_id'] ?? 0);
$subjectId = (int) ($input['subject_id'] ?? 0);
$rawScore  = $input['score'] ?? '';

if ($examId <= 0 || $studentId <= 0 || $subjectId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

$pdo = getDB();

// Enforce teacher subject-class assignment restriction
if (currentRole() === 'teacher') {
    $stStmt = $pdo->prepare("SELECT form_level, stream_name FROM students WHERE id = ?");
    $stStmt->execute([$studentId]);
    $stRow = $stStmt->fetch();
    if (!$stRow || !teacherCanAccessSubjectClass($pdo, currentTeacherId(), $stRow['form_level'], $stRow['stream_name'], $subjectId)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. You are not assigned to this subject in this class.']);
        exit;
    }
}

if ($rawScore === '' || $rawScore === null) {
    $stmt = $pdo->prepare("DELETE FROM marks WHERE exam_id = ? AND student_id = ? AND subject_id = ?");
    $stmt->execute([$examId, $studentId, $subjectId]);
    echo json_encode([
        'success' => true,
        'message' => 'Mark cleared',
        'score'   => null,
        'grade'   => calculateGrade(null),
    ]);
    exit;
}

if (!is_numeric($rawScore)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Score must be a number between 0 and 100']);
    exit;
}

$score = (int) max(0, min(100, round((float) $rawScore)));
$enteredBy = currentUserProfile()['name'];

$stmt = $pdo->prepare("
    INSERT INTO marks (exam_id, student_id, subject_id, score, entered_by)
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE score = VALUES(score), entered_by = VALUES(entered_by)
");
$stmt->execute([$examId, $studentId, $subjectId, $score, $enteredBy]);

echo json_encode([
    'success' => true,
    'message' => 'Mark saved & graded',
    'score'   => $score,
    'grade'   => calculateGrade($score),
]);

<?php
/**
 * CSV Export for Class Subject Results
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin', 'teacher']);

$pdo = getDB();
$examId    = (int) ($_GET['exam_id'] ?? 0);
$form      = $_GET['form'] ?? 'Form 1';
$stream    = $_GET['stream'] ?? 'A';
$subjectId = (int) ($_GET['subject_id'] ?? 0);

if (currentRole() === 'teacher' && !teacherCanAccessSubjectClass($pdo, currentTeacherId(), $form, $stream, $subjectId)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Access denied: you are not assigned to this subject in this class.';
    exit;
}

$examStmt = $pdo->prepare("SELECT name FROM exams WHERE id = ?");
$examStmt->execute([$examId]);
$examName = $examStmt->fetchColumn() ?: 'Exam';

$subStmt = $pdo->prepare("SELECT name FROM subjects WHERE id = ?");
$subStmt->execute([$subjectId]);
$subjectName = $subStmt->fetchColumn() ?: 'Subject';

if (isOptionalSubjectForForm($pdo, $form, $subjectId)) {
    $stmt = $pdo->prepare("
        SELECT s.admission_no, s.full_name, m.score
        FROM students s
        INNER JOIN student_optional_subjects sos ON sos.student_id = s.id AND sos.subject_id = ?
        LEFT JOIN marks m ON m.student_id = s.id AND m.exam_id = ? AND m.subject_id = ?
        WHERE s.form_level = ? AND s.stream_name = ?
        ORDER BY s.full_name ASC
    ");
    $stmt->execute([$subjectId, $examId, $subjectId, $form, $stream]);
} else {
    $stmt = $pdo->prepare("
        SELECT s.admission_no, s.full_name, m.score
        FROM students s
        LEFT JOIN marks m ON m.student_id = s.id AND m.exam_id = ? AND m.subject_id = ?
        WHERE s.form_level = ? AND s.stream_name = ?
        ORDER BY s.full_name ASC
    ");
    $stmt->execute([$examId, $subjectId, $form, $stream]);
}
$rows = $stmt->fetchAll();

$safeFile = preg_replace('/[^A-Za-z0-9_-]+/', '_', "Musabe_{$examName}_{$form}_{$stream}_{$subjectName}") . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $safeFile . '"');

$out = fopen('php://output', 'w');
fputcsv($out, ['AdmissionNo', 'StudentName', 'Form', 'Stream', 'Subject', 'Exam', 'Score', 'Grade', 'Points', 'Remark']);

foreach ($rows as $r) {
    $g = calculateGrade($r['score']);
    fputcsv($out, [
        $r['admission_no'],
        $r['full_name'],
        $form,
        $stream,
        $subjectName,
        $examName,
        $r['score'] !== null ? $r['score'] : '',
        $g['grade'],
        $g['points'] !== null ? $g['points'] : '',
        $g['remark'],
    ]);
}
fclose($out);
exit;

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();
$pdo = getDB();

$isStudent = currentRole() === 'student';
if ($isStudent) {
    $studentId = (int) (currentUser()['student_id'] ?? 0);
    if ($studentId <= 0) {
        die(
            '<div style="font-family:Inter,sans-serif;max-width:480px;margin:80px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#991b1b;">'
            . '<h2 style="margin:0 0 8px;font-size:18px;">Student Profile Not Linked</h2>'
            . '<p style="margin:0 0 12px;font-size:13px;">Your account is not yet linked to a student record. Please contact the Administrator.</p>'
            . '<a href="' . e(BASE_URL) . '/logout.php" style="color:#991b1b;font-weight:600;font-size:13px;">Sign Out</a></div>'
        );
    }
} else {
    $studentId = (int) ($_GET['student_id'] ?? 0);
}

$exams      = $pdo->query("SELECT * FROM exams ORDER BY exam_date ASC")->fetchAll();
$activeExam = getActiveExam($pdo);
$examId     = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : (int) ($activeExam['id'] ?? ($exams[0]['id'] ?? 0));

$stStmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stStmt->execute([$studentId]);
$student = $stStmt->fetch();

if (!$student) {
    setFlash('Student not found.', 'error');
    redirect($isStudent ? 'logout.php' : 'students.php');
}

$exStmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$exStmt->execute([$examId]);
$exam = $exStmt->fetch() ?: $activeExam;

$isTeacher = currentRole() === 'teacher';

// Fetch subjects + this student's marks for the selected exam
// Teachers may ONLY see subjects assigned to them for this student's class
if ($isTeacher) {
    $stmt = $pdo->prepare("
        SELECT sub.name, sub.code, m.score
        FROM teacher_subject_assignments tsa
        INNER JOIN subjects sub ON sub.id = tsa.subject_id
        LEFT JOIN marks m ON m.subject_id = sub.id AND m.student_id = ? AND m.exam_id = ?
        WHERE tsa.teacher_id = ? AND tsa.form_level = ? AND tsa.stream_name = ?
        ORDER BY sub.id ASC
    ");
    $stmt->execute([$studentId, $examId, currentTeacherId(), $student['form_level'], $student['stream_name']]);
    $subjectRows = $stmt->fetchAll();
} else {
    // Check if class_subjects are configured for this Form level
    $csCountStmt = $pdo->prepare("SELECT COUNT(*) FROM class_subjects WHERE form_level = ?");
    $csCountStmt->execute([$student['form_level']]);
    $hasClassSubjects = (int) $csCountStmt->fetchColumn() > 0;

    if ($hasClassSubjects) {
        $stmt = $pdo->prepare("
            SELECT sub.name, sub.code, m.score
            FROM class_subjects cs
            INNER JOIN subjects sub ON sub.id = cs.subject_id
            LEFT JOIN student_optional_subjects sos
                ON sos.student_id = ? AND sos.subject_id = cs.subject_id
            LEFT JOIN marks m
                ON m.subject_id = sub.id AND m.student_id = ? AND m.exam_id = ?
            WHERE cs.form_level = ?
              AND (cs.subject_type = 'core' OR sos.subject_id IS NOT NULL)
            ORDER BY FIELD(cs.subject_type, 'core', 'optional'), sub.id ASC
        ");
        $stmt->execute([$studentId, $studentId, $examId, $student['form_level']]);
        $subjectRows = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare("
            SELECT sub.name, sub.code, m.score
            FROM subjects sub
            LEFT JOIN marks m ON m.subject_id = sub.id AND m.student_id = ? AND m.exam_id = ?
            ORDER BY sub.id ASC
        ");
        $stmt->execute([$studentId, $examId]);
        $subjectRows = $stmt->fetchAll();
    }
}

$totalMarks = 0;
$gradedSubjects = 0;
$pointsList = [];

foreach ($subjectRows as &$sr) {
    $g = calculateGrade($sr['score']);
    $sr['grade']  = $g['grade'];
    $sr['points'] = $g['points'];
    $sr['remark'] = $g['remark'];
    $sr['color']  = $g['color'];
    if ($sr['score'] !== null) {
        $totalMarks += (int) $sr['score'];
        $gradedSubjects++;
        $pointsList[] = $g['points'];
    }
}
unset($sr);

$average  = $gradedSubjects ? number_format($totalMarks / $gradedSubjects, 1) : '0.0';
$division = calculateDivision($pointsList);

$ctStmt = $pdo->prepare("
    SELECT t.full_name
    FROM class_streams cs
    LEFT JOIN teachers t ON t.id = cs.class_teacher_id
    WHERE cs.form_level = ? AND cs.stream_name = ?
");
$ctStmt->execute([$student['form_level'], $student['stream_name']]);
$classTeacher = $ctStmt->fetchColumn() ?: 'Not Assigned';

$pageTitle = 'Report Card - ' . $student['full_name'];
$activeNav = 'results_reports';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
    <div>
        <?php if (!$isStudent): ?>
            <a href="<?= e(BASE_URL) ?>/results_reports.php?exam_id=<?= (int) $examId ?>&form=<?= urlencode($student['form_level']) ?>&stream=<?= urlencode($student['stream_name']) ?>"
               class="text-xs text-blue-600 hover:underline inline-flex items-center gap-1 mb-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Back to Results & Reports
            </a>
        <?php endif; ?>
        <h1 class="text-xl font-bold text-slate-900"><?= $isStudent ? 'My Report Card' : 'Student Report Card' ?></h1>
    </div>
    <div class="flex items-center gap-2">
        <form method="get" class="inline">
            <input type="hidden" name="student_id" value="<?= (int) $studentId ?>">
            <select name="exam_id" onchange="this.form.submit()" class="px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
                <?php foreach ($exams as $ex): ?>
                    <option value="<?= (int) $ex['id'] ?>" <?= $examId === (int) $ex['id'] ? 'selected' : '' ?>><?= e($ex['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <button type="button" onclick="window.print()"
                class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium rounded-lg flex items-center gap-2 transition-colors">
            <i data-lucide="printer" class="w-4 h-4"></i> Print Report Card
        </button>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden max-w-4xl print-full print-break-avoid">
    <!-- School Header -->
    <div class="px-6 py-5 bg-[#0f172a] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-lg bg-blue-600/30 border border-blue-400/40 flex items-center justify-center text-blue-300">
                <i data-lucide="graduation-cap" class="w-6 h-6"></i>
            </div>
            <div>
                <h2 class="text-base font-bold tracking-tight">Musabe Girls Secondary School</h2>
                <p class="text-xs text-slate-300">Academic Progress Report • <?= e($exam['name'] ?? '') ?> (<?= e(ACADEMIC_YEAR) ?>)</p>
            </div>
        </div>
        <div class="text-left sm:text-right">
            <p class="text-[11px] text-slate-400 uppercase tracking-wider">Admission No.</p>
            <p class="text-sm font-mono font-semibold text-white"><?= e($student['admission_no']) ?></p>
        </div>
    </div>

    <!-- Student Details -->
    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
        <div>
            <span class="text-slate-500 block">Student Name</span>
            <span class="font-semibold text-slate-900"><?= e($student['full_name']) ?></span>
        </div>
        <div>
            <span class="text-slate-500 block">Class / Stream</span>
            <span class="font-semibold text-slate-900"><?= e($student['form_level']) ?> — Stream <?= e($student['stream_name']) ?></span>
        </div>
        <div>
            <span class="text-slate-500 block">Class Teacher</span>
            <span class="font-semibold text-slate-900"><?= e($classTeacher) ?></span>
        </div>
        <div>
            <span class="text-slate-500 block">Exam Date</span>
            <span class="font-semibold text-slate-900"><?= e($exam['exam_date'] ?? '-') ?></span>
        </div>
    </div>

    <!-- Summary KPI Strip -->
    <?php if ($isTeacher): ?>
        <div class="px-6 py-3 bg-blue-50/70 border-b border-blue-100 text-xs text-blue-800 flex items-center gap-2">
            <i data-lucide="info" class="w-4 h-4 text-blue-600 shrink-0"></i>
            <span>Showing only subjects assigned to you in <strong><?= e($student['form_level']) ?> Stream <?= e($student['stream_name']) ?></strong>. Overall division is visible to Admin and the Student.</span>
        </div>
    <?php else: ?>
        <div class="px-6 py-4 grid grid-cols-2 sm:grid-cols-4 gap-3 border-b border-slate-100">
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                <span class="text-[11px] text-slate-500 block">Total Marks</span>
                <span class="text-lg font-bold text-slate-900"><?= $totalMarks ?></span>
            </div>
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                <span class="text-[11px] text-slate-500 block">Average Score</span>
                <span class="text-lg font-bold text-slate-900"><?= $average ?>%</span>
            </div>
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                <span class="text-[11px] text-slate-500 block">Best 7 Points</span>
                <span class="text-lg font-bold text-slate-900"><?= $division['points'] ?></span>
            </div>
            <div class="p-3 rounded-lg border <?= $division['badge'] ?>">
                <span class="text-[11px] opacity-80 block">NECTA Division</span>
                <span class="text-lg font-bold">DIV <?= e($division['division']) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Subject Table -->
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                <tr>
                    <th class="px-6 py-3">Code</th>
                    <th class="px-6 py-3">Subject</th>
                    <th class="px-6 py-3">Score</th>
                    <th class="px-6 py-3">Grade</th>
                    <th class="px-6 py-3">Points</th>
                    <th class="px-6 py-3">Remark</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($subjectRows as $sr): ?>
                    <tr>
                        <td class="px-6 py-3 font-mono text-[11px] text-slate-500"><?= e($sr['code']) ?></td>
                        <td class="px-6 py-3 font-medium text-slate-900"><?= e($sr['name']) ?></td>
                        <td class="px-6 py-3 font-semibold"><?= $sr['score'] !== null ? (int) $sr['score'] : '-' ?></td>
                        <td class="px-6 py-3">
                            <span class="px-2 py-0.5 rounded border text-[11px] font-bold <?= $sr['color'] ?>"><?= e($sr['grade']) ?></span>
                        </td>
                        <td class="px-6 py-3"><?= $sr['points'] !== null ? (int) $sr['points'] : '-' ?></td>
                        <td class="px-6 py-3 text-slate-600"><?= e($sr['remark']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Grading Key & Signatures -->
    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 text-[11px] text-slate-500 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <span><strong>NECTA Key:</strong> A (75–100)=1 • B (65–74)=2 • C (45–64)=3 • D (30–44)=4 • F (0–29)=5</span>
        <span><strong>Divisions:</strong> I (7–17) • II (18–21) • III (22–25) • IV (26–33) • 0 (34–35)</span>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

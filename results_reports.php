<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireRole(['admin', 'teacher']);

$pdo = getDB();

$exams    = $pdo->query("SELECT * FROM exams ORDER BY exam_date ASC")->fetchAll();
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY id ASC")->fetchAll();
$streams  = $pdo->query("SELECT DISTINCT stream_name FROM class_streams ORDER BY stream_name")->fetchAll(PDO::FETCH_COLUMN);
if (empty($streams)) $streams = ['A', 'B', 'C'];

$activeExam = getActiveExam($pdo);

$selExamId    = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : (int) ($activeExam['id'] ?? ($exams[0]['id'] ?? 0));
$selForm      = isset($_GET['form']) && in_array($_GET['form'], formLevels(), true) ? $_GET['form'] : 'Form 1';
$selStream    = $_GET['stream'] ?? 'A';
$selSubjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : (int) ($subjects[0]['id'] ?? 0);

$selExamName = 'Exam';
foreach ($exams as $ex) {
    if ((int) $ex['id'] === $selExamId) { $selExamName = $ex['name']; break; }
}
$selSubjectName = 'Subject';
foreach ($subjects as $sub) {
    if ((int) $sub['id'] === $selSubjectId) { $selSubjectName = $sub['name']; break; }
}

$stmt = $pdo->prepare("
    SELECT s.id, s.admission_no, s.full_name, m.score
    FROM students s
    LEFT JOIN marks m ON m.student_id = s.id AND m.exam_id = ? AND m.subject_id = ?
    WHERE s.form_level = ? AND s.stream_name = ?
    ORDER BY s.full_name ASC
");
$stmt->execute([$selExamId, $selSubjectId, $selForm, $selStream]);
$rows = $stmt->fetchAll();

$totalScore = 0;
$gradedCount = 0;
$passedCount = 0;
foreach ($rows as $r) {
    if ($r['score'] !== null) {
        $totalScore += (int) $r['score'];
        $gradedCount++;
        if ((int) $r['score'] >= 30) $passedCount++;
    }
}
$avg = $gradedCount ? number_format($totalScore / $gradedCount, 1) : '0.0';
$passRate = $gradedCount ? round(($passedCount / $gradedCount) * 100) : 0;

$exportQuery = http_build_query([
    'exam_id'    => $selExamId,
    'form'       => $selForm,
    'stream'     => $selStream,
    'subject_id' => $selSubjectId,
]);

$pageTitle = 'Results & Reports';
$activeNav = 'results_reports';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Results & Reports</h1>
        <p class="text-xs text-slate-500 mt-0.5">Processed class results summary with NECTA grades, pass rate, CSV export, and printable report cards.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="<?= e(BASE_URL) ?>/api/export_results.php?<?= e($exportQuery) ?>"
           class="px-3.5 py-2 border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium rounded-lg flex items-center gap-2 transition-colors">
            <i data-lucide="download" class="w-4 h-4"></i> Export CSV
        </a>
        <button type="button" onclick="window.print()"
                class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium rounded-lg flex items-center gap-2 transition-colors">
            <i data-lucide="printer" class="w-4 h-4"></i> Print Report
        </button>
    </div>
</div>

<!-- Direct Filter Bar -->
<form method="get" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 no-print">
    <div>
        <label class="block text-[11px] font-medium text-slate-500 mb-1">Exam Type</label>
        <select name="exam_id" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
            <?php foreach ($exams as $ex): ?>
                <option value="<?= (int) $ex['id'] ?>" <?= $selExamId === (int) $ex['id'] ? 'selected' : '' ?>><?= e($ex['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-medium text-slate-500 mb-1">Form / Level</label>
        <select name="form" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
            <?php foreach (formLevels() as $f): ?>
                <option value="<?= e($f) ?>" <?= $selForm === $f ? 'selected' : '' ?>><?= e($f) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-medium text-slate-500 mb-1">Stream / Mkondo</label>
        <select name="stream" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
            <?php foreach ($streams as $st): ?>
                <option value="<?= e($st) ?>" <?= $selStream === $st ? 'selected' : '' ?>>Stream <?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-medium text-slate-500 mb-1">Subject</label>
        <select name="subject_id" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
            <?php foreach ($subjects as $sub): ?>
                <option value="<?= (int) $sub['id'] ?>" <?= $selSubjectId === (int) $sub['id'] ? 'selected' : '' ?>><?= e($sub['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<!-- Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 print-full">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <span class="text-xs text-slate-500 font-medium">Class Average (<?= e($selSubjectName) ?>)</span>
        <p class="text-2xl font-bold text-slate-900 mt-1"><?= $avg ?>%</p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <span class="text-xs text-slate-500 font-medium">Pass Rate (A–D)</span>
        <p class="text-2xl font-bold text-emerald-600 mt-1"><?= $passRate ?>%</p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <span class="text-xs text-slate-500 font-medium">Graded Students</span>
        <p class="text-2xl font-bold text-slate-900 mt-1"><?= $gradedCount ?> / <?= count($rows) ?></p>
    </div>
</div>

<!-- Results Sheet Table -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden print-full">
    <div class="px-5 py-4 border-b border-slate-100">
        <h3 class="text-sm font-bold text-slate-900">Musabe Girls Secondary School — Results Sheet</h3>
        <p class="text-[11px] text-slate-500"><?= e($selExamName) ?> • <?= e($selForm) ?> Stream <?= e($selStream) ?> • <?= e($selSubjectName) ?></p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                <tr>
                    <th class="px-5 py-3">Adm No.</th>
                    <th class="px-5 py-3">Student Name</th>
                    <th class="px-5 py-3">Score</th>
                    <th class="px-5 py-3">Grade</th>
                    <th class="px-5 py-3">Points</th>
                    <th class="px-5 py-3">Remark</th>
                    <th class="px-5 py-3 text-right no-print">Report Card</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">No students enrolled in this class stream.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <?php $g = calculateGrade($r['score']); ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-mono text-[11px] text-slate-500"><?= e($r['admission_no']) ?></td>
                            <td class="px-5 py-3 font-medium text-slate-900"><?= e($r['full_name']) ?></td>
                            <td class="px-5 py-3 font-semibold"><?= $r['score'] !== null ? (int) $r['score'] : '-' ?></td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded border text-[11px] font-bold <?= $g['color'] ?>"><?= e($g['grade']) ?></span>
                            </td>
                            <td class="px-5 py-3"><?= $g['points'] !== null ? (int) $g['points'] : '-' ?></td>
                            <td class="px-5 py-3 text-slate-600"><?= e($g['remark']) ?></td>
                            <td class="px-5 py-3 text-right no-print">
                                <a href="<?= e(BASE_URL) ?>/report_card.php?student_id=<?= (int) $r['id'] ?>&exam_id=<?= (int) $selExamId ?>"
                                   class="px-2.5 py-1 text-indigo-600 hover:bg-indigo-50 rounded font-medium">View Card</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

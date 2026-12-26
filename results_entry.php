<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireRole(['admin', 'teacher']);

$pdo = getDB();

$exams      = $pdo->query("SELECT * FROM exams ORDER BY exam_date ASC")->fetchAll();
$activeExam = getActiveExam($pdo);
$activeTab  = ($_GET['tab'] ?? 'online') === 'upload' ? 'upload' : 'online';
$isTeacher  = currentRole() === 'teacher';

$teacherAssignments = $isTeacher ? getTeacherAssignments($pdo, currentTeacherId()) : [];
$accessDeniedMsg = '';

if ($isTeacher) {
    if (empty($teacherAssignments)) {
        $pageTitle = 'Enter / Upload Results';
        $activeNav = 'results_entry';
        require __DIR__ . '/includes/header.php';
        echo '<div class="bg-white rounded-xl border border-amber-200 p-8 text-center max-w-lg mx-auto mt-10 shadow-sm">'
            . '<div class="w-12 h-12 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-3">'
            . '<i data-lucide="shield-alert" class="w-6 h-6"></i></div>'
            . '<h2 class="text-base font-bold text-slate-900">No Subjects Assigned Yet</h2>'
            . '<p class="text-xs text-slate-500 mt-2">Only the Administrator can assign subjects and classes to teachers. Please contact the Admin to get assigned.</p>'
            . '</div>';
        require __DIR__ . '/includes/footer.php';
        exit;
    }

    $selExamId = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : (int) ($activeExam['id'] ?? ($exams[0]['id'] ?? 0));

    // Match requested assignment or default to first assigned
    $requestedForm      = $_GET['form'] ?? null;
    $requestedStream    = $_GET['stream'] ?? null;
    $requestedSubjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : null;

    $selectedAssignment = null;
    if ($requestedForm !== null && $requestedStream !== null && $requestedSubjectId !== null) {
        foreach ($teacherAssignments as $a) {
            if ($a['form_level'] === $requestedForm && $a['stream_name'] === $requestedStream && (int) $a['subject_id'] === $requestedSubjectId) {
                $selectedAssignment = $a;
                break;
            }
        }
        if (!$selectedAssignment) {
            http_response_code(403);
            $pageTitle = 'Access Denied';
            $activeNav = 'results_entry';
            require __DIR__ . '/includes/header.php';
            echo '<div class="bg-white rounded-xl border border-rose-200 p-8 text-center max-w-lg mx-auto mt-10 shadow-sm">'
                . '<div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-3 font-bold">403</div>'
                . '<h2 class="text-base font-bold text-slate-900">Subject Not Assigned</h2>'
                . '<p class="text-xs text-slate-500 mt-2">You can only fill or view results for subjects and classes assigned to you by the Administrator.</p>'
                . '<a href="' . e(BASE_URL) . '/results_entry.php" class="inline-block mt-5 px-4 py-2 bg-slate-900 text-white text-xs font-medium rounded-lg">Back to My Assigned Subjects</a>'
                . '</div>';
            require __DIR__ . '/includes/footer.php';
            exit;
        }
    } else {
        $selectedAssignment = $teacherAssignments[0];
    }

    $selForm        = $selectedAssignment['form_level'];
    $selStream      = $selectedAssignment['stream_name'];
    $selSubjectId   = (int) $selectedAssignment['subject_id'];
    $selSubjectName = $selectedAssignment['subject_name'];
} else {
    $subjects = $pdo->query("SELECT * FROM subjects ORDER BY id ASC")->fetchAll();
    $streams  = $pdo->query("SELECT DISTINCT stream_name FROM class_streams ORDER BY stream_name")->fetchAll(PDO::FETCH_COLUMN);
    if (empty($streams)) $streams = ['A', 'B', 'C'];

    $selExamId    = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : (int) ($activeExam['id'] ?? ($exams[0]['id'] ?? 0));
    $selForm      = isset($_GET['form']) && in_array($_GET['form'], formLevels(), true) ? $_GET['form'] : 'Form 1';
    $selStream    = $_GET['stream'] ?? 'A';
    $selSubjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : (int) ($subjects[0]['id'] ?? 0);

    $selSubjectName = 'Subject';
    foreach ($subjects as $sub) {
        if ((int) $sub['id'] === $selSubjectId) {
            $selSubjectName = $sub['name'];
            break;
        }
    }
}

$isOptional = isOptionalSubjectForForm($pdo, $selForm, $selSubjectId);

if ($isOptional) {
    $stmt = $pdo->prepare("
        SELECT s.id, s.admission_no, s.full_name, m.score
        FROM students s
        INNER JOIN student_optional_subjects sos ON sos.student_id = s.id AND sos.subject_id = ?
        LEFT JOIN marks m ON m.student_id = s.id AND m.exam_id = ? AND m.subject_id = ?
        WHERE s.form_level = ? AND s.stream_name = ?
        ORDER BY s.full_name ASC
    ");
    $stmt->execute([$selSubjectId, $selExamId, $selSubjectId, $selForm, $selStream]);
} else {
    $stmt = $pdo->prepare("
        SELECT s.id, s.admission_no, s.full_name, m.score
        FROM students s
        LEFT JOIN marks m ON m.student_id = s.id AND m.exam_id = ? AND m.subject_id = ?
        WHERE s.form_level = ? AND s.stream_name = ?
        ORDER BY s.full_name ASC
    ");
    $stmt->execute([$selExamId, $selSubjectId, $selForm, $selStream]);
}
$classStudents = $stmt->fetchAll();

$templateRows = array_map(fn($st) => [
    'AdmissionNo' => $st['admission_no'],
    'StudentName' => $st['full_name'],
    'Marks'       => $st['score'] !== null ? (int) $st['score'] : '',
], $classStudents);

$pageTitle = 'Enter / Upload Results';
$activeNav = 'results_entry';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Enter / Upload Results</h1>
        <p class="text-xs text-slate-500 mt-0.5">
            <?= $isTeacher ? 'Showing only subjects and classes assigned to you by the Administrator.' : 'Select class parameters to enter marks online (auto-saved to MySQL) or upload an Excel/CSV sheet.' ?>
        </p>
    </div>
</div>

<!-- Parameter Selectors -->
<?php if ($isTeacher): ?>
    <form method="get" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 gap-3">
        <input type="hidden" name="tab" value="<?= e($activeTab) ?>">
        <div>
            <label class="block text-[11px] font-medium text-slate-500 mb-1">Exam Type</label>
            <select name="exam_id" onchange="this.form.submit()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
                <?php foreach ($exams as $ex): ?>
                    <option value="<?= (int) $ex['id'] ?>" <?= $selExamId === (int) $ex['id'] ? 'selected' : '' ?>><?= e($ex['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-medium text-slate-500 mb-1">My Assigned Class & Subject</label>
            <select onchange="navigateAssignment(this.value)" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white font-medium">
                <?php foreach ($teacherAssignments as $a): ?>
                    <?php
                        $val = http_build_query([
                            'exam_id'    => $selExamId,
                            'form'       => $a['form_level'],
                            'stream'     => $a['stream_name'],
                            'subject_id' => $a['subject_id'],
                            'tab'        => $activeTab,
                        ]);
                        $isSel = ($a['form_level'] === $selForm && $a['stream_name'] === $selStream && (int) $a['subject_id'] === $selSubjectId);
                    ?>
                    <option value="?<?= e($val) ?>" <?= $isSel ? 'selected' : '' ?>>
                        <?= e($a['form_level']) ?> Stream <?= e($a['stream_name']) ?> — <?= e($a['subject_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <script>function navigateAssignment(url){ if(url) window.location.href = url; }</script>
<?php else: ?>
    <form method="get" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <input type="hidden" name="tab" value="<?= e($activeTab) ?>">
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
<?php endif; ?>

<!-- Tabs -->
<?php
$tabQuery = http_build_query([
    'exam_id'    => $selExamId,
    'form'       => $selForm,
    'stream'     => $selStream,
    'subject_id' => $selSubjectId,
]);
?>
<div class="flex border-b border-slate-200 gap-6">
    <a href="?<?= e($tabQuery) ?>&tab=online"
       class="pb-3 text-xs font-semibold border-b-2 transition-colors <?= $activeTab === 'online' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
        Online Data Entry Table
    </a>
    <a href="?<?= e($tabQuery) ?>&tab=upload"
       class="pb-3 text-xs font-semibold border-b-2 transition-colors <?= $activeTab === 'upload' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
        Upload Excel / CSV / Sheet
    </a>
</div>

<?php if ($activeTab === 'online'): ?>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 bg-slate-50/70 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <span class="text-xs text-slate-600 font-medium">
                <?= e($selForm) ?> Stream <?= e($selStream) ?> • <span class="text-slate-900"><?= e($selSubjectName) ?></span>
            </span>
            <span class="text-[11px] text-slate-400">Type marks (0–100) and press Enter or click away to auto-save</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Adm No.</th>
                        <th class="px-5 py-3">Student Name</th>
                        <th class="px-5 py-3 w-36">Marks (0-100)</th>
                        <th class="px-5 py-3">Grade</th>
                        <th class="px-5 py-3">Points</th>
                        <th class="px-5 py-3">Remark</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($classStudents)): ?>
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400">
                                No students enrolled in <?= e($selForm) ?> Stream <?= e($selStream) ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($classStudents as $st): ?>
                            <?php $g = calculateGrade($st['score']); ?>
                            <tr class="hover:bg-slate-50/50" data-student-row="<?= (int) $st['id'] ?>">
                                <td class="px-5 py-3 font-mono text-[11px] text-slate-500"><?= e($st['admission_no']) ?></td>
                                <td class="px-5 py-3 font-medium text-slate-900"><?= e($st['full_name']) ?></td>
                                <td class="px-5 py-3">
                                    <input type="number" min="0" max="100"
                                           value="<?= $st['score'] !== null ? (int) $st['score'] : '' ?>"
                                           placeholder="--"
                                           onchange="saveMark(<?= (int) $st['id'] ?>, this)"
                                           onkeydown="if(event.key==='Enter'){this.blur();}"
                                           class="w-24 px-2.5 py-1.5 text-xs font-semibold border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                                </td>
                                <td class="px-5 py-3">
                                    <span class="grade-badge px-2 py-0.5 rounded border text-[11px] font-bold <?= $g['color'] ?>"><?= e($g['grade']) ?></span>
                                </td>
                                <td class="px-5 py-3 font-medium text-slate-700 points-cell"><?= $g['points'] !== null ? (int) $g['points'] : '-' ?></td>
                                <td class="px-5 py-3 text-slate-500 remark-cell"><?= e($g['remark']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Bulk Upload Marks Sheet</h3>
                <p class="text-xs text-slate-500">
                    Supports .xlsx or .csv files with columns:
                    <code class="bg-slate-100 px-1 rounded">AdmissionNo</code>,
                    <code class="bg-slate-100 px-1 rounded">StudentName</code>,
                    <code class="bg-slate-100 px-1 rounded">Marks</code>.
                </p>
            </div>
            <button type="button" onclick="downloadTemplate()"
                    class="px-3.5 py-2 border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-medium rounded-lg flex items-center gap-2 transition-colors">
                <i data-lucide="download" class="w-4 h-4"></i> Download Template
            </button>
        </div>

        <label class="flex flex-col items-center justify-center w-full h-40 border-2 border-dashed border-slate-300 rounded-xl cursor-pointer bg-slate-50 hover:bg-slate-100/70 transition-colors">
            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                <i data-lucide="upload-cloud" class="w-8 h-8 text-blue-500 mb-2"></i>
                <p class="text-xs text-slate-700 font-medium">Click to upload Excel / CSV file</p>
                <p class="text-[11px] text-slate-400 mt-1">.XLSX or .CSV</p>
            </div>
            <input type="file" accept=".xlsx,.csv,.xls" class="hidden" onchange="handleFileUpload(event)">
        </label>

        <div id="upload-preview" class="hidden border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <span id="preview-count" class="text-xs font-semibold text-slate-800">Preview</span>
                <button type="button" onclick="commitUploadedMarks()"
                        class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-md">
                    Import Marks to MySQL
                </button>
            </div>
            <div class="max-h-60 overflow-y-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2">Admission No</th>
                            <th class="px-4 py-2">Student Name</th>
                            <th class="px-4 py-2">Marks</th>
                        </tr>
                    </thead>
                    <tbody id="preview-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
const EXAM_ID = <?= (int) $selExamId ?>;
const SUBJECT_ID = <?= (int) $selSubjectId ?>;
const FORM_LABEL = <?= json_encode($selForm) ?>;
const STREAM_LABEL = <?= json_encode($selStream) ?>;
const SUBJECT_LABEL = <?= json_encode($selSubjectName) ?>;
const TEMPLATE_ROWS = <?= json_encode($templateRows) ?>;
let uploadedRows = [];

async function saveMark(studentId, inputEl) {
    const raw = inputEl.value.trim();
    try {
        const res = await fetch(`${BASE_URL}/api/marks_save.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                exam_id: EXAM_ID,
                student_id: studentId,
                subject_id: SUBJECT_ID,
                score: raw,
                csrf_token: CSRF_TOKEN
            })
        });
        const data = await res.json();
        if (!data.success) {
            showToast(data.message || 'Failed to save mark', 'error');
            return;
        }
        inputEl.value = data.score !== null ? data.score : '';
        const row = inputEl.closest('tr');
        const badge = row.querySelector('.grade-badge');
        badge.textContent = data.grade.grade;
        badge.className = `grade-badge px-2 py-0.5 rounded border text-[11px] font-bold ${data.grade.color}`;
        row.querySelector('.points-cell').textContent = data.grade.points !== null ? data.grade.points : '-';
        row.querySelector('.remark-cell').textContent = data.grade.remark;
        showToast(data.message);
    } catch (err) {
        showToast('Network error while saving mark', 'error');
    }
}

function downloadTemplate() {
    const rows = TEMPLATE_ROWS.length ? TEMPLATE_ROWS : [{ AdmissionNo: 'MGS-2026-001', StudentName: 'Amina Juma', Marks: 85 }];
    const ws = XLSX.utils.json_to_sheet(rows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'MarksTemplate');
    const safeName = `Musabe_${FORM_LABEL}_${STREAM_LABEL}_${SUBJECT_LABEL}_Template.xlsx`.replace(/\s+/g, '_');
    XLSX.writeFile(wb, safeName);
    showToast('Template downloaded');
}

function handleFileUpload(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(evt) {
        try {
            const data = new Uint8Array(evt.target.result);
            const wb = XLSX.read(data, { type: 'array' });
            const firstSheet = wb.Sheets[wb.SheetNames[0]];
            uploadedRows = XLSX.utils.sheet_to_json(firstSheet);
            const tbody = document.getElementById('preview-tbody');
            tbody.innerHTML = '';
            uploadedRows.forEach(r => {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td class="px-4 py-2 font-mono"></td><td class="px-4 py-2"></td><td class="px-4 py-2 font-semibold"></td>`;
                tr.children[0].textContent = r.AdmissionNo ?? '-';
                tr.children[1].textContent = r.StudentName ?? '-';
                tr.children[2].textContent = r.Marks !== undefined ? r.Marks : '-';
                tbody.appendChild(tr);
            });
            document.getElementById('preview-count').textContent = `Preview (${uploadedRows.length} rows detected)`;
            document.getElementById('upload-preview').classList.remove('hidden');
            showToast(`Parsed ${uploadedRows.length} rows from ${file.name}`);
        } catch (err) {
            showToast('Could not parse file. Ensure valid CSV/XLSX.', 'error');
        }
    };
    reader.readAsArrayBuffer(file);
}

async function commitUploadedMarks() {
    if (!uploadedRows.length) return;
    try {
        const res = await fetch(`${BASE_URL}/api/marks_import.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                exam_id: EXAM_ID,
                subject_id: SUBJECT_ID,
                rows: uploadedRows,
                csrf_token: CSRF_TOKEN
            })
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            setTimeout(() => {
                window.location.href = `?<?= $tabQuery ?>&tab=online`;
            }, 900);
        } else {
            showToast(data.message || 'Import failed', 'error');
        }
    } catch (err) {
        showToast('Network error during import', 'error');
    }
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

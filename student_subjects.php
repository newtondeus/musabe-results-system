<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Strictly Admin-only
requireRole(['admin']);
$pdo = getDB();

$forms = formLevels();
$streams = $pdo->query("SELECT DISTINCT stream_name FROM class_streams ORDER BY stream_name")->fetchAll(PDO::FETCH_COLUMN);
if (empty($streams)) $streams = ['A', 'B', 'C'];

$selForm   = isset($_GET['form']) && in_array($_GET['form'], $forms, true) ? $_GET['form'] : 'Form 4';
$selStream = $_GET['stream'] ?? 'All';

// Save optional subject selections for displayed students
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('Invalid security token.', 'error');
        redirect('student_subjects.php?form=' . urlencode($selForm) . '&stream=' . urlencode($selStream));
    }

    $postForm   = isset($_POST['form_level']) && in_array($_POST['form_level'], $forms, true) ? $_POST['form_level'] : $selForm;
    $postStream = $_POST['stream_name'] ?? 'All';
    $studentIds = array_map('intval', $_POST['student_ids'] ?? []);
    $assigned   = $_POST['optional'] ?? []; // [student_id => [subject_id, ...]]

    // Fetch valid optional subjects for this Form
    $optStmt = $pdo->prepare("SELECT subject_id FROM class_subjects WHERE form_level = ? AND subject_type = 'optional'");
    $optStmt->execute([$postForm]);
    $validOptIds = array_map('intval', $optStmt->fetchAll(PDO::FETCH_COLUMN));

    if (!empty($studentIds) && !empty($validOptIds)) {
        $inOpt = implode(',', array_fill(0, count($validOptIds), '?'));
        $delStmt = $pdo->prepare("DELETE FROM student_optional_subjects WHERE student_id = ? AND subject_id IN ($inOpt)");
        $insStmt = $pdo->prepare("INSERT IGNORE INTO student_optional_subjects (student_id, subject_id) VALUES (?, ?)");

        $pdo->beginTransaction();
        try {
            foreach ($studentIds as $sid) {
                if ($sid <= 0) continue;
                $delStmt->execute(array_merge([$sid], $validOptIds));
                $chosen = $assigned[$sid] ?? [];
                foreach ($chosen as $subId) {
                    $subId = (int) $subId;
                    if (in_array($subId, $validOptIds, true)) {
                        $insStmt->execute([$sid, $subId]);
                    }
                }
            }
            $pdo->commit();
            setFlash("Saved optional subject assignments for {$postForm}" . ($postStream !== 'All' ? " Stream {$postStream}" : '') . '.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('Error saving assignments: ' . $e->getMessage(), 'error');
        }
    }

    redirect('student_subjects.php?form=' . urlencode($postForm) . '&stream=' . urlencode($postStream));
}

// Fetch core & optional subjects for selected Form
$csStmt = $pdo->prepare("
    SELECT cs.subject_id, cs.subject_type, sub.name, sub.code
    FROM class_subjects cs
    INNER JOIN subjects sub ON sub.id = cs.subject_id
    WHERE cs.form_level = ?
    ORDER BY sub.name ASC
");
$csStmt->execute([$selForm]);
$classSubjects = $csStmt->fetchAll();

$coreSubjects     = array_values(array_filter($classSubjects, fn($r) => $r['subject_type'] === 'core'));
$optionalSubjects = array_values(array_filter($classSubjects, fn($r) => $r['subject_type'] === 'optional'));

// Fetch students in selected Form/Stream
$sql = "SELECT * FROM students WHERE form_level = ?";
$params = [$selForm];
if ($selStream !== 'All' && $selStream !== '') {
    $sql .= " AND stream_name = ?";
    $params[] = $selStream;
}
$sql .= " ORDER BY stream_name ASC, full_name ASC";
$stStmt = $pdo->prepare($sql);
$stStmt->execute($params);
$students = $stStmt->fetchAll();

// Map student_id => [subject_id => true]
$existingMap = [];
if (!empty($students)) {
    $sids = array_column($students, 'id');
    $in = implode(',', array_fill(0, count($sids), '?'));
    $mStmt = $pdo->prepare("SELECT student_id, subject_id FROM student_optional_subjects WHERE student_id IN ($in)");
    $mStmt->execute($sids);
    foreach ($mStmt->fetchAll() as $row) {
        $existingMap[(int) $row['student_id']][(int) $row['subject_id']] = true;
    }
}

$pageTitle = 'Assign Optional Subjects';
$activeNav = 'student_subjects';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Assign Optional Subjects <span class="text-slate-400 font-normal text-base">/ Masomo ya Chaguo</span></h1>
        <p class="text-xs text-slate-500 mt-0.5">Core subjects apply to every student automatically. Tick optional subjects for each student below.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/class_subjects.php?form=<?= urlencode($selForm) ?>"
       class="px-3.5 py-2 border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium rounded-lg transition-colors">
        Configure Class Subjects
    </a>
</div>

<!-- Filter Bar -->
<form method="get" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-end gap-3">
    <div>
        <label class="block text-[11px] font-medium text-slate-500 mb-1">Form / Level</label>
        <select name="form" onchange="this.form.submit()" class="px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
            <?php foreach ($forms as $f): ?>
                <option value="<?= e($f) ?>" <?= $selForm === $f ? 'selected' : '' ?>><?= e($f) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-medium text-slate-500 mb-1">Stream / Mkondo</label>
        <select name="stream" onchange="this.form.submit()" class="px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
            <option value="All" <?= $selStream === 'All' ? 'selected' : '' ?>>All Streams</option>
            <?php foreach ($streams as $st): ?>
                <option value="<?= e($st) ?>" <?= $selStream === $st ? 'selected' : '' ?>>Stream <?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="flex-1 min-w-[220px]">
        <span class="block text-[11px] font-medium text-slate-500 mb-1">Core (Common) Subjects in <?= e($selForm) ?></span>
        <div class="flex flex-wrap gap-1.5">
            <?php if (empty($coreSubjects)): ?>
                <span class="text-xs text-slate-400 italic">None configured</span>
            <?php else: ?>
                <?php foreach ($coreSubjects as $cs): ?>
                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-medium">
                        <?= e($cs['name']) ?>
                    </span>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if (empty($optionalSubjects)): ?>
    <div class="bg-white rounded-xl border border-slate-200 p-8 text-center shadow-sm">
        <p class="text-sm font-semibold text-slate-800">No optional subjects configured for <?= e($selForm) ?></p>
        <p class="text-xs text-slate-500 mt-1">All students in <?= e($selForm) ?> currently take the same core subjects. To assign optional subjects, go to Class Subjects and add or toggle a subject to <strong>Optional</strong>.</p>
        <a href="<?= e(BASE_URL) ?>/class_subjects.php?form=<?= urlencode($selForm) ?>"
           class="inline-block mt-4 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg">
            Manage <?= e($selForm) ?> Subjects
        </a>
    </div>
<?php elseif (empty($students)): ?>
    <div class="bg-white rounded-xl border border-slate-200 p-8 text-center shadow-sm text-xs text-slate-400">
        No students found in <?= e($selForm) ?><?= $selStream !== 'All' ? " Stream " . e($selStream) : '' ?>.
    </div>
<?php else: ?>
    <form method="post" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <?= csrfField() ?>
        <input type="hidden" name="form_level" value="<?= e($selForm) ?>">
        <input type="hidden" name="stream_name" value="<?= e($selStream) ?>">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-800">
                <?= count($students) ?> student<?= count($students) === 1 ? '' : 's' ?> • Tick optional subjects per student
            </span>
            <button type="submit" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm">
                Save Assignments
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Adm No.</th>
                        <th class="px-5 py-3">Student Name</th>
                        <th class="px-5 py-3">Stream</th>
                        <?php foreach ($optionalSubjects as $opt): ?>
                            <th class="px-5 py-3 text-center">
                                <span class="text-amber-700 font-semibold"><?= e($opt['name']) ?></span>
                                <span class="block text-[10px] font-mono text-slate-400"><?= e($opt['code']) ?></span>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($students as $s): ?>
                        <?php $sid = (int) $s['id']; ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-mono text-[11px] text-slate-500">
                                <?= e($s['admission_no']) ?>
                                <input type="hidden" name="student_ids[]" value="<?= $sid ?>">
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-900"><?= e($s['full_name']) ?></td>
                            <td class="px-5 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">Stream <?= e($s['stream_name']) ?></span></td>
                            <?php foreach ($optionalSubjects as $opt): ?>
                                <?php $oid = (int) $opt['subject_id']; ?>
                                <td class="px-5 py-3 text-center">
                                    <input type="checkbox"
                                           name="optional[<?= $sid ?>][]"
                                           value="<?= $oid ?>"
                                           <?= !empty($existingMap[$sid][$oid]) ? 'checked' : '' ?>
                                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500/20 cursor-pointer">
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end">
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm">
                Save Assignments
            </button>
        </div>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

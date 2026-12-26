<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Strictly Admin-only
requireRole(['admin']);
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('Invalid security token.', 'error');
        redirect('subject_assignments.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'assign') {
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $streamKey = trim($_POST['class_stream'] ?? ''); // e.g., "Form 1|A"

        $parts = explode('|', $streamKey);
        $form   = $parts[0] ?? '';
        $stream = $parts[1] ?? '';

        if ($teacherId <= 0 || $subjectId <= 0 || !in_array($form, formLevels(), true) || $stream === '') {
            setFlash('Please select a teacher, class stream, and subject.', 'error');
            redirect('subject_assignments.php');
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO teacher_subject_assignments (teacher_id, subject_id, form_level, stream_name)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$teacherId, $subjectId, $form, $stream]);
            setFlash("Assigned subject to teacher for {$form} Stream {$stream}.");
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                setFlash('This teacher is already assigned to that subject in this class.', 'error');
            } else {
                setFlash('Error saving assignment: ' . $e->getMessage(), 'error');
            }
        }
        redirect('subject_assignments.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM teacher_subject_assignments WHERE id = ?");
            $stmt->execute([$id]);
            setFlash('Subject assignment removed.');
        }
        redirect('subject_assignments.php');
    }
}

// Filters
$filterTeacher = (int) ($_GET['teacher_id'] ?? 0);
$filterForm    = $_GET['form'] ?? 'All';
$filterSubject = (int) ($_GET['subject_id'] ?? 0);

$sql = "
    SELECT tsa.id, tsa.teacher_id, tsa.subject_id, tsa.form_level, tsa.stream_name, tsa.created_at,
           t.full_name AS teacher_name,
           sub.name AS subject_name, sub.code AS subject_code
    FROM teacher_subject_assignments tsa
    INNER JOIN teachers t ON t.id = tsa.teacher_id
    INNER JOIN subjects sub ON sub.id = tsa.subject_id
    WHERE 1=1
";
$params = [];
if ($filterTeacher > 0) {
    $sql .= " AND tsa.teacher_id = ?";
    $params[] = $filterTeacher;
}
if ($filterForm !== 'All' && in_array($filterForm, formLevels(), true)) {
    $sql .= " AND tsa.form_level = ?";
    $params[] = $filterForm;
}
if ($filterSubject > 0) {
    $sql .= " AND tsa.subject_id = ?";
    $params[] = $filterSubject;
}
$sql .= " ORDER BY t.full_name ASC, tsa.form_level ASC, tsa.stream_name ASC, sub.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assignments = $stmt->fetchAll();

$teachers = $pdo->query("SELECT id, full_name FROM teachers ORDER BY full_name ASC")->fetchAll();
$subjects = $pdo->query("SELECT id, name, code FROM subjects ORDER BY name ASC")->fetchAll();
$streams  = $pdo->query("SELECT form_level, stream_name FROM class_streams ORDER BY form_level, stream_name")->fetchAll();

$pageTitle = 'Subject Assignments';
$activeNav = 'subject_assignments';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Subject Assignments <span class="text-slate-400 font-normal text-base">/ Masomo ya Walimu</span></h1>
        <p class="text-xs text-slate-500 mt-0.5">Only the Admin can assign subjects to specific classes. Teachers can only enter and view marks for their assigned subjects and classes.</p>
    </div>
</div>

<!-- Assign Subject Form -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <h2 class="text-sm font-semibold text-slate-900 mb-3 flex items-center gap-2">
        <i data-lucide="plus-circle" class="w-4 h-4 text-blue-600"></i>
        Assign Subject to Teacher & Class
    </h2>
    <form method="post" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="assign">
        <div>
            <label class="block text-[11px] font-medium text-slate-600 mb-1">Teacher (Mwalimu)</label>
            <select name="teacher_id" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
                <option value="">-- Select Teacher --</option>
                <?php foreach ($teachers as $t): ?>
                    <option value="<?= (int) $t['id'] ?>"><?= e($t['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-medium text-slate-600 mb-1">Class & Stream (Darasa)</label>
            <select name="class_stream" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
                <option value="">-- Select Class --</option>
                <?php foreach ($streams as $cs): ?>
                    <?php $val = $cs['form_level'] . '|' . $cs['stream_name']; ?>
                    <option value="<?= e($val) ?>"><?= e($cs['form_level']) ?> — Stream <?= e($cs['stream_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-medium text-slate-600 mb-1">Subject (Somo)</label>
            <select name="subject_id" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
                <option value="">-- Select Subject --</option>
                <?php foreach ($subjects as $sub): ?>
                    <option value="<?= (int) $sub['id'] ?>"><?= e($sub['name']) ?> (<?= e($sub['code']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <button type="submit" class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm flex items-center justify-center gap-2">
                <i data-lucide="check" class="w-4 h-4"></i> Assign Subject
            </button>
        </div>
    </form>
</div>

<!-- Existing Assignments Table -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <form method="get" class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
        <select name="teacher_id" onchange="this.form.submit()" class="px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white">
            <option value="0">All Teachers</option>
            <?php foreach ($teachers as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= $filterTeacher === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="form" onchange="this.form.submit()" class="px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white">
            <option value="All">All Forms</option>
            <?php foreach (formLevels() as $f): ?>
                <option value="<?= e($f) ?>" <?= $filterForm === $f ? 'selected' : '' ?>><?= e($f) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="subject_id" onchange="this.form.submit()" class="px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white">
            <option value="0">All Subjects</option>
            <?php foreach ($subjects as $sub): ?>
                <option value="<?= (int) $sub['id'] ?>" <?= $filterSubject === (int) $sub['id'] ? 'selected' : '' ?>><?= e($sub['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <span class="ml-auto text-[11px] text-slate-400"><?= count($assignments) ?> assignment<?= count($assignments) === 1 ? '' : 's' ?></span>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                <tr>
                    <th class="px-5 py-3">Teacher</th>
                    <th class="px-5 py-3">Class / Stream</th>
                    <th class="px-5 py-3">Subject</th>
                    <th class="px-5 py-3">Code</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($assignments)): ?>
                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No subject assignments match your filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($assignments as $a): ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-medium text-slate-900"><?= e($a['teacher_name']) ?></td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                                    <?= e($a['form_level']) ?> Stream <?= e($a['stream_name']) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3 font-semibold text-blue-700"><?= e($a['subject_name']) ?></td>
                            <td class="px-5 py-3 font-mono text-[11px] text-slate-500"><?= e($a['subject_code']) ?></td>
                            <td class="px-5 py-3 text-right">
                                <form method="post" class="inline" onsubmit="return confirm('Remove this subject assignment? The teacher will lose access to this subject in this class.');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                    <button type="submit" class="px-2.5 py-1 text-rose-600 hover:bg-rose-50 rounded font-medium">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

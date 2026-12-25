<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireRole(['admin', 'teacher']);

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin']);
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('Invalid security token.', 'error');
        redirect('exams.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name   = trim($_POST['name'] ?? '');
        $type   = $_POST['exam_type'] ?? 'Mid-Term';
        $term   = $_POST['term'] ?? 'Term 1';
        $status = $_POST['status'] ?? 'Upcoming';
        $date   = $_POST['exam_date'] ?? date('Y-m-d');

        if ($name === '') {
            setFlash('Exam name is required.', 'error');
            redirect('exams.php');
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO exams (name, exam_type, term, academic_year, status, exam_date) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $type, $term, (int) ACADEMIC_YEAR, $status, $date]);
            setFlash("Created examination: {$name}");
        } catch (PDOException $e) {
            setFlash('Could not create exam (name may already exist).', 'error');
        }
        redirect('exams.php');
    }

    if ($action === 'status') {
        $id = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? 'Upcoming';
        if ($id > 0 && in_array($status, ['Active', 'Completed', 'Upcoming'], true)) {
            $stmt = $pdo->prepare("UPDATE exams SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            setFlash('Examination status updated.');
        }
        redirect('exams.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ?");
            $stmt->execute([$id]);
            setFlash('Examination deleted.');
        }
        redirect('exams.php');
    }
}

$exams = $pdo->query("
    SELECT e.*, (SELECT COUNT(*) FROM marks m WHERE m.exam_id = e.id) AS marks_count
    FROM exams e
    ORDER BY e.exam_date ASC
")->fetchAll();

$pageTitle = 'Manage Examinations';
$activeNav = 'exams';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Manage Examinations <span class="text-slate-400 font-normal text-base">/ Mitihani</span></h1>
        <p class="text-xs text-slate-500 mt-0.5">Scheduled examination types for Academic Year <?= e(ACADEMIC_YEAR) ?>.</p>
    </div>
    <?php if (can('manage_exams')): ?>
        <button type="button" onclick="openModal('exam-modal')"
                class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg flex items-center gap-2 transition-colors shadow-sm">
            <i data-lucide="plus" class="w-4 h-4"></i> Add Examination
        </button>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php foreach ($exams as $ex): ?>
        <?php
            $badgeColor = match ($ex['status']) {
                'Active'    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'Completed' => 'bg-slate-100 text-slate-600 border-slate-200',
                default     => 'bg-blue-50 text-blue-700 border-blue-200',
            };
        ?>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-medium border <?= $badgeColor ?>"><?= e($ex['status']) ?></span>
                    <span class="text-[11px] text-slate-400"><?= e($ex['exam_date']) ?></span>
                </div>
                <h3 class="text-sm font-bold text-slate-900"><?= e($ex['name']) ?></h3>
                <p class="text-xs text-slate-500 mt-1"><?= e($ex['exam_type']) ?> • <?= e($ex['term']) ?> • <?= (int) $ex['marks_count'] ?> marks</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                <a href="<?= e(BASE_URL) ?>/results_entry.php?exam_id=<?= (int) $ex['id'] ?>"
                   class="flex-1 text-center py-2 text-xs font-medium text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                    Open Results Entry
                </a>
                <?php if (can('manage_exams')): ?>
                    <form method="post" class="inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="id" value="<?= (int) $ex['id'] ?>">
                        <select name="status" onchange="this.form.submit()" class="px-2 py-1.5 text-[11px] border border-slate-200 rounded-lg bg-white">
                            <option value="Active" <?= $ex['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                            <option value="Upcoming" <?= $ex['status'] === 'Upcoming' ? 'selected' : '' ?>>Upcoming</option>
                            <option value="Completed" <?= $ex['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        </select>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Modal: Add Exam -->
<div id="exam-modal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-900">Schedule New Examination</h3>
            <button type="button" onclick="closeModal('exam-modal')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form method="post" class="p-5 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Exam Name</label>
                <input type="text" name="name" required placeholder="e.g., Form 4 Mock Exam"
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Type</label>
                    <select name="exam_type" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                        <option value="Monthly">Monthly</option>
                        <option value="Mid-Term" selected>Mid-Term</option>
                        <option value="Terminal">Terminal</option>
                        <option value="Mock">Mock</option>
                        <option value="Annual">Annual</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Term</label>
                    <select name="term" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                        <option value="Term 1">Term 1</option>
                        <option value="Term 2">Term 2</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Exam Date</label>
                    <input type="date" name="exam_date" required value="<?= date('Y-m-d') ?>"
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                        <option value="Upcoming">Upcoming</option>
                        <option value="Active">Active</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('exam-modal')" class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Create Exam</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

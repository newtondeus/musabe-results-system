<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Strictly Admin-only
requireRole(['admin']);
$pdo = getDB();

$forms = formLevels();
$selForm = isset($_GET['form']) && in_array($_GET['form'], $forms, true) ? $_GET['form'] : 'Form 1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('Invalid security token.', 'error');
        redirect('class_subjects.php?form=' . urlencode($selForm));
    }

    $action = $_POST['action'] ?? '';
    $targetForm = isset($_POST['form_level']) && in_array($_POST['form_level'], $forms, true) ? $_POST['form_level'] : $selForm;

    if ($action === 'create_subject') {
        $name = trim($_POST['subject_name'] ?? '');
        $code = strtoupper(trim($_POST['subject_code'] ?? ''));

        if ($name === '' || $code === '') {
            setFlash('Subject name and code are required.', 'error');
            redirect('class_subjects.php?form=' . urlencode($targetForm));
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO subjects (name, code) VALUES (?, ?)");
            $stmt->execute([$name, $code]);
            setFlash("Created new subject: {$name} ({$code}). You can now add it to any class.");
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                setFlash('A subject with that name or code already exists.', 'error');
            } else {
                setFlash('Error creating subject: ' . $e->getMessage(), 'error');
            }
        }
        redirect('class_subjects.php?form=' . urlencode($targetForm));
    }

    if ($action === 'add_to_class') {
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $subjectType = ($_POST['subject_type'] ?? 'core') === 'optional' ? 'optional' : 'core';

        if ($subjectId <= 0) {
            setFlash('Please select a subject to add.', 'error');
            redirect('class_subjects.php?form=' . urlencode($targetForm));
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO class_subjects (form_level, subject_id, subject_type)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE subject_type = VALUES(subject_type)
            ");
            $stmt->execute([$targetForm, $subjectId, $subjectType]);
            setFlash("Added subject to {$targetForm} as " . ($subjectType === 'core' ? 'Core (Common)' : 'Optional') . '.');
        } catch (PDOException $e) {
            setFlash('Error adding subject to class: ' . $e->getMessage(), 'error');
        }
        redirect('class_subjects.php?form=' . urlencode($targetForm));
    }

    if ($action === 'toggle_type') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE class_subjects
                SET subject_type = IF(subject_type = 'core', 'optional', 'core')
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            setFlash('Updated subject type (Core / Optional).');
        }
        redirect('class_subjects.php?form=' . urlencode($targetForm));
    }

    if ($action === 'remove_from_class') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM class_subjects WHERE id = ?");
            $stmt->execute([$id]);
            setFlash("Removed subject from {$targetForm}.");
        }
        redirect('class_subjects.php?form=' . urlencode($targetForm));
    }
}

$allSubjects = $pdo->query("SELECT * FROM subjects ORDER BY name ASC")->fetchAll();

// Subjects assigned to selected Form
$stmt = $pdo->prepare("
    SELECT cs.id, cs.form_level, cs.subject_id, cs.subject_type,
           sub.name, sub.code,
           (
               SELECT COUNT(*)
               FROM student_optional_subjects sos
               INNER JOIN students st ON st.id = sos.student_id
               WHERE sos.subject_id = cs.subject_id AND st.form_level = cs.form_level
           ) AS assigned_students_count
    FROM class_subjects cs
    INNER JOIN subjects sub ON sub.id = cs.subject_id
    WHERE cs.form_level = ?
    ORDER BY FIELD(cs.subject_type, 'core', 'optional'), sub.name ASC
");
$stmt->execute([$selForm]);
$formSubjects = $stmt->fetchAll();

$assignedSubjectIds = array_column($formSubjects, 'subject_id');
$availableSubjects = array_values(array_filter($allSubjects, fn($s) => !in_array($s['id'], $assignedSubjectIds)));

$stCountStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE form_level = ?");
$stCountStmt->execute([$selForm]);
$studentsInForm = (int) $stCountStmt->fetchColumn();

$coreCount = count(array_filter($formSubjects, fn($s) => $s['subject_type'] === 'core'));
$optCount  = count(array_filter($formSubjects, fn($s) => $s['subject_type'] === 'optional'));

$pageTitle = 'Class Subjects (Core & Optional)';
$activeNav = 'class_subjects';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Class Subjects <span class="text-slate-400 font-normal text-base">/ Masomo ya Darasa</span></h1>
        <p class="text-xs text-slate-500 mt-0.5">Define which subjects are studied in each Form, and mark each subject as <strong>Core (Common)</strong> or <strong>Optional</strong>.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="<?= e(BASE_URL) ?>/student_subjects.php?form=<?= urlencode($selForm) ?>"
           class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium rounded-lg flex items-center gap-2 transition-colors">
            <i data-lucide="check-square" class="w-4 h-4"></i> Assign Optional Subjects
        </a>
    </div>
</div>

<!-- Form Tabs -->
<div class="flex flex-wrap gap-2">
    <?php foreach ($forms as $f): ?>
        <a href="?form=<?= urlencode($f) ?>"
           class="px-4 py-2 rounded-lg text-xs font-semibold border transition-colors <?= $selForm === $f ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">
            <?= e($f) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column: Class Subjects Table -->
    <div class="lg:col-span-2 space-y-4">
        <!-- Add Existing Subject to Class -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <h2 class="text-xs font-semibold text-slate-900 mb-3">Add Subject to <?= e($selForm) ?></h2>
            <form method="post" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_to_class">
                <input type="hidden" name="form_level" value="<?= e($selForm) ?>">
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Subject</label>
                    <select name="subject_id" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
                        <option value="">-- Select Subject --</option>
                        <?php foreach ($availableSubjects as $sub): ?>
                            <option value="<?= (int) $sub['id'] ?>"><?= e($sub['name']) ?> (<?= e($sub['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Type</label>
                    <select name="subject_type" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg bg-white">
                        <option value="core">Core (Common to all students)</option>
                        <option value="optional">Optional (Assigned per student)</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition-colors">
                    + Add to <?= e($selForm) ?>
                </button>
            </form>
        </div>

        <!-- Subjects List -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <span class="text-sm font-semibold text-slate-900"><?= e($selForm) ?> Subjects</span>
                <div class="flex items-center gap-2 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-medium"><?= $coreCount ?> Core</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-medium"><?= $optCount ?> Optional</span>
                    <span class="text-slate-400">• <?= $studentsInForm ?> students</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3">Code</th>
                            <th class="px-5 py-3">Subject Name</th>
                            <th class="px-5 py-3">Type</th>
                            <th class="px-5 py-3">Students Taking</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($formSubjects)): ?>
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No subjects configured for <?= e($selForm) ?> yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($formSubjects as $fs): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3 font-mono text-[11px] text-slate-500"><?= e($fs['code']) ?></td>
                                    <td class="px-5 py-3 font-medium text-slate-900"><?= e($fs['name']) ?></td>
                                    <td class="px-5 py-3">
                                        <?php if ($fs['subject_type'] === 'core'): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-medium">Core / Common</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-medium">Optional</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">
                                        <?php if ($fs['subject_type'] === 'core'): ?>
                                            All (<?= $studentsInForm ?>)
                                        <?php else: ?>
                                            <a href="<?= e(BASE_URL) ?>/student_subjects.php?form=<?= urlencode($selForm) ?>" class="text-blue-600 hover:underline font-medium">
                                                <?= (int) $fs['assigned_students_count'] ?> assigned
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap space-x-1">
                                        <form method="post" class="inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle_type">
                                            <input type="hidden" name="id" value="<?= (int) $fs['id'] ?>">
                                            <input type="hidden" name="form_level" value="<?= e($selForm) ?>">
                                            <button type="submit" class="px-2 py-1 text-indigo-600 hover:bg-indigo-50 rounded font-medium">
                                                Make <?= $fs['subject_type'] === 'core' ? 'Optional' : 'Core' ?>
                                            </button>
                                        </form>
                                        <form method="post" class="inline" onsubmit="return confirm('Remove <?= e($fs['name']) ?> from <?= e($selForm) ?>?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="remove_from_class">
                                            <input type="hidden" name="id" value="<?= (int) $fs['id'] ?>">
                                            <input type="hidden" name="form_level" value="<?= e($selForm) ?>">
                                            <button type="submit" class="px-2 py-1 text-rose-600 hover:bg-rose-50 rounded font-medium">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Create New Subject in School Catalog -->
    <div class="space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900 mb-1">Create New Subject</h2>
            <p class="text-[11px] text-slate-500 mb-4">Add a new subject to the school catalog (e.g., Book-keeping, Commerce, ICT, Literature, Additional Math).</p>
            <form method="post" class="space-y-3">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_subject">
                <input type="hidden" name="form_level" value="<?= e($selForm) ?>">
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Subject Name</label>
                    <input type="text" name="subject_name" required placeholder="e.g., Book-keeping"
                           class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Subject Code</label>
                    <input type="text" name="subject_code" required maxlength="16" placeholder="e.g., BKPG"
                           class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg uppercase">
                </div>
                <button type="submit" class="w-full px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg transition-colors">
                    Create Subject
                </button>
            </form>
        </div>

        <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-4 text-xs text-blue-900 space-y-2">
            <p class="font-semibold flex items-center gap-1.5">
                <i data-lucide="info" class="w-4 h-4 text-blue-600"></i> How Core vs Optional Works
            </p>
            <p class="text-[11px] text-blue-800 leading-relaxed">
                <strong>Core (Common)</strong> subjects automatically apply to every student in <?= e($selForm) ?>.
            </p>
            <p class="text-[11px] text-blue-800 leading-relaxed">
                <strong>Optional</strong> subjects only appear for students you assign them to in
                <a href="<?= e(BASE_URL) ?>/student_subjects.php?form=<?= urlencode($selForm) ?>" class="underline font-semibold">Assign Optional Subjects</a>.
            </p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

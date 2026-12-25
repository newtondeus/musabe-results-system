<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireRole(['admin', 'teacher']);

$pdo = getDB();

// Handle POST CRUD (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin']);
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('Invalid security token.', 'error');
        redirect('students.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id     = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $adm    = strtoupper(trim($_POST['admission_no'] ?? ''));
        $name   = trim($_POST['full_name'] ?? '');
        $form   = $_POST['form_level'] ?? 'Form 1';
        $stream = strtoupper(trim($_POST['stream_name'] ?? 'A'));

        if ($adm === '' || $name === '' || !in_array($form, formLevels(), true) || $stream === '') {
            setFlash('Please fill in all required student fields.', 'error');
            redirect('students.php');
        }

        try {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE students SET admission_no = ?, full_name = ?, form_level = ?, stream_name = ? WHERE id = ?");
                $stmt->execute([$adm, $name, $form, $stream, $id]);
                setFlash("Updated {$name} ({$form} Stream {$stream}).");
            } else {
                $stmt = $pdo->prepare("INSERT INTO students (admission_no, full_name, form_level, stream_name) VALUES (?, ?, ?, ?)");
                $stmt->execute([$adm, $name, $form, $stream]);
                setFlash("Registered {$name} ({$form} Stream {$stream}).");
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                setFlash('A student with that Admission No. already exists.', 'error');
            } else {
                setFlash('Error saving student: ' . $e->getMessage(), 'error');
            }
        }
        redirect('students.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$id]);
            setFlash('Student deleted successfully.');
        }
        redirect('students.php');
    }
}

// Filters
$filterForm   = $_GET['form'] ?? 'All';
$filterStream = $_GET['stream'] ?? 'All';
$q            = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM students WHERE 1=1";
$params = [];
if ($filterForm !== 'All' && in_array($filterForm, formLevels(), true)) {
    $sql .= " AND form_level = ?";
    $params[] = $filterForm;
}
if ($filterStream !== 'All' && $filterStream !== '') {
    $sql .= " AND stream_name = ?";
    $params[] = $filterStream;
}
if ($q !== '') {
    $sql .= " AND (full_name LIKE ? OR admission_no LIKE ?)";
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= " ORDER BY form_level, stream_name, full_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Available stream options
$streamOptions = $pdo->query("SELECT DISTINCT stream_name FROM class_streams ORDER BY stream_name")->fetchAll(PDO::FETCH_COLUMN);
if (empty($streamOptions)) {
    $streamOptions = ['A', 'B', 'C'];
}

$pageTitle = 'Manage Students';
$activeNav = 'students';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Manage Students <span class="text-slate-400 font-normal text-base">/ Wanafunzi</span></h1>
        <p class="text-xs text-slate-500 mt-0.5"><?= count($students) ?> students displayed</p>
    </div>
    <?php if (can('manage_students')): ?>
        <button type="button" onclick="openStudentModal()"
                class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg flex items-center gap-2 transition-colors shadow-sm">
            <i data-lucide="user-plus" class="w-4 h-4"></i> Register Student
        </button>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <form method="get" class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
        <select name="form" onchange="this.form.submit()" class="px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white">
            <option value="All" <?= $filterForm === 'All' ? 'selected' : '' ?>>All Forms</option>
            <?php foreach (formLevels() as $f): ?>
                <option value="<?= e($f) ?>" <?= $filterForm === $f ? 'selected' : '' ?>><?= e($f) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="stream" onchange="this.form.submit()" class="px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white">
            <option value="All" <?= $filterStream === 'All' ? 'selected' : '' ?>>All Streams</option>
            <?php foreach ($streamOptions as $st): ?>
                <option value="<?= e($st) ?>" <?= $filterStream === $st ? 'selected' : '' ?>>Stream <?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="relative flex-1 min-w-[200px]">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2"></i>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name or admission no..."
                   class="w-full pl-9 pr-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
        </div>
        <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800">Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                <tr>
                    <th class="px-5 py-3">Admission No.</th>
                    <th class="px-5 py-3">Full Name</th>
                    <th class="px-5 py-3">Form / Level</th>
                    <th class="px-5 py-3">Stream / Mkondo</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($students)): ?>
                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No students found matching the selected filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $s): ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-mono text-[11px] text-slate-600"><?= e($s['admission_no']) ?></td>
                            <td class="px-5 py-3 font-medium text-slate-900"><?= e($s['full_name']) ?></td>
                            <td class="px-5 py-3 text-slate-700"><?= e($s['form_level']) ?></td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">Stream <?= e($s['stream_name']) ?></span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-1">
                                <a href="<?= e(BASE_URL) ?>/report_card.php?student_id=<?= (int) $s['id'] ?>"
                                   class="px-2.5 py-1 text-indigo-600 hover:bg-indigo-50 rounded font-medium">Report Card</a>
                                <?php if (can('manage_students')): ?>
                                    <button type="button"
                                            onclick='openStudentModal(<?= json_encode($s, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                            class="px-2.5 py-1 text-blue-600 hover:bg-blue-50 rounded font-medium">Edit</button>
                                    <form method="post" class="inline" onsubmit="return confirm('Delete this student and all their recorded marks?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                        <button type="submit" class="px-2.5 py-1 text-rose-600 hover:bg-rose-50 rounded font-medium">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Register / Edit Student -->
<div id="student-modal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <h3 id="student-modal-title" class="text-base font-semibold text-slate-900">Register New Student</h3>
            <button type="button" onclick="closeModal('student-modal')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form method="post" id="student-form" class="p-5 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="student-id">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Admission No.</label>
                <input type="text" name="admission_no" id="student-adm" required placeholder="e.g., MGS-2026-013"
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 uppercase">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Full Name</label>
                <input type="text" name="full_name" id="student-name" required placeholder="e.g., Amina Juma"
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Form / Level</label>
                    <select name="form_level" id="student-form-level"
                            class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-white">
                        <?php foreach (formLevels() as $f): ?>
                            <option value="<?= e($f) ?>"><?= e($f) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Stream / Mkondo</label>
                    <select name="stream_name" id="student-stream"
                            class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-white">
                        <?php foreach ($streamOptions as $st): ?>
                            <option value="<?= e($st) ?>">Stream <?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('student-modal')" class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" id="student-submit-btn" class="px-4 py-2 text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">Register Student</button>
            </div>
        </form>
    </div>
</div>

<script>
function openStudentModal(student = null) {
    const title = document.getElementById('student-modal-title');
    const btn = document.getElementById('student-submit-btn');
    if (student) {
        title.textContent = 'Edit Student';
        btn.textContent = 'Save Changes';
        document.getElementById('student-id').value = student.id;
        document.getElementById('student-adm').value = student.admission_no;
        document.getElementById('student-name').value = student.full_name;
        document.getElementById('student-form-level').value = student.form_level;
        document.getElementById('student-stream').value = student.stream_name;
    } else {
        title.textContent = 'Register New Student';
        btn.textContent = 'Register Student';
        document.getElementById('student-form').reset();
        document.getElementById('student-id').value = '';
    }
    openModal('student-modal');
}

<?php if (isset($_GET['add'])): ?>
document.addEventListener('DOMContentLoaded', () => openStudentModal());
<?php endif; ?>
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

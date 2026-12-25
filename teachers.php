<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireRole(['admin']);

$pdo = getDB();

// Handle POST actions (Add / Edit / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('Invalid security token. Please try again.', 'error');
        redirect('teachers.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id       = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $name     = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $subjects = trim($_POST['subjects'] ?? '');
        $role     = $_POST['role'] ?? 'Subject Teacher';

        $allowedRoles = ['Subject Teacher', 'Class Teacher', 'Academic Officer', 'Head of Department'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'Subject Teacher';
        }

        if ($name === '' || $email === '' || $phone === '' || $subjects === '') {
            setFlash('Please fill in all required teacher fields.', 'error');
            redirect('teachers.php');
        }

        try {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE teachers SET full_name = ?, email = ?, phone = ?, subjects = ?, role = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $subjects, $role, $id]);
                setFlash('Teacher profile updated successfully.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO teachers (full_name, email, phone, subjects, role) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $phone, $subjects, $role]);
                setFlash('New teacher registered successfully.');
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                setFlash('A teacher with that email already exists.', 'error');
            } else {
                setFlash('Error saving teacher: ' . $e->getMessage(), 'error');
            }
        }
        redirect('teachers.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
            $stmt->execute([$id]);
            setFlash('Teacher removed successfully.');
        }
        redirect('teachers.php');
    }
}

// Search query
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare("
        SELECT * FROM teachers
        WHERE full_name LIKE ? OR subjects LIKE ? OR role LIKE ? OR email LIKE ?
        ORDER BY full_name ASC
    ");
    $stmt->execute([$like, $like, $like, $like]);
    $teachers = $stmt->fetchAll();
} else {
    $teachers = $pdo->query("SELECT * FROM teachers ORDER BY id DESC")->fetchAll();
}

$totalTeachers = (int) $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();

$pageTitle = 'Manage Teachers';
$activeNav = 'teachers';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Manage Teachers <span class="text-slate-400 font-normal text-base">/ Walimu</span></h1>
        <p class="text-xs text-slate-500 mt-0.5">Showing <?= count($teachers) ?> of <?= $totalTeachers ?> registered staff profiles.</p>
    </div>
    <button type="button" onclick="openTeacherModal()"
            class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg flex items-center gap-2 transition-colors shadow-sm">
        <i data-lucide="plus" class="w-4 h-4"></i> Add Teacher
    </button>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <form method="get" class="p-4 border-b border-slate-100 flex flex-col sm:flex-row gap-3 justify-between">
        <div class="relative w-full sm:w-80">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, subject, email, or role..."
                   class="w-full pl-9 pr-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800">Search</button>
            <?php if ($q !== ''): ?>
                <a href="<?= e(BASE_URL) ?>/teachers.php" class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-slate-100 rounded-lg hover:bg-slate-200">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                <tr>
                    <th class="px-5 py-3">Teacher Name</th>
                    <th class="px-5 py-3">Contact</th>
                    <th class="px-5 py-3">Subjects</th>
                    <th class="px-5 py-3">Role</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($teachers)): ?>
                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No teachers found matching your search.</td></tr>
                <?php else: ?>
                    <?php foreach ($teachers as $t): ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-medium text-slate-900"><?= e($t['full_name']) ?></td>
                            <td class="px-5 py-3 text-slate-600">
                                <div><?= e($t['email']) ?></div>
                                <div class="text-[11px] text-slate-400"><?= e($t['phone']) ?></div>
                            </td>
                            <td class="px-5 py-3 text-slate-700"><?= e($t['subjects']) ?></td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium <?= $t['role'] === 'Class Teacher' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-700' ?>">
                                    <?= e($t['role']) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                        onclick='openTeacherModal(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="px-2.5 py-1 text-blue-600 hover:bg-blue-50 rounded font-medium">Edit</button>
                                <form method="post" class="inline" onsubmit="return confirm('Remove this teacher? Any assigned stream will become unassigned.');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                    <button type="submit" class="px-2.5 py-1 text-rose-600 hover:bg-rose-50 rounded font-medium">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Add / Edit Teacher -->
<div id="teacher-modal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <h3 id="teacher-modal-title" class="text-base font-semibold text-slate-900">Register New Teacher</h3>
            <button type="button" onclick="closeModal('teacher-modal')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form method="post" id="teacher-form" class="p-5 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="teacher-id">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Full Name</label>
                <input type="text" name="full_name" id="teacher-name" required placeholder="e.g., Mwl. Baraka Joseph"
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" id="teacher-email" required placeholder="name@musabe.ac.tz"
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Phone</label>
                    <input type="text" name="phone" id="teacher-phone" required placeholder="0754 000 000"
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Teaching Subjects (comma separated)</label>
                <input type="text" name="subjects" id="teacher-subjects" required placeholder="e.g., Mathematics, Physics"
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Role</label>
                <select name="role" id="teacher-role"
                        class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 bg-white">
                    <option value="Subject Teacher">Subject Teacher</option>
                    <option value="Class Teacher">Class Teacher</option>
                    <option value="Academic Officer">Academic Officer</option>
                    <option value="Head of Department">Head of Department</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('teacher-modal')" class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">Save Teacher</button>
            </div>
        </form>
    </div>
</div>

<script>
function openTeacherModal(teacher = null) {
    const title = document.getElementById('teacher-modal-title');
    if (teacher) {
        title.textContent = 'Edit Teacher';
        document.getElementById('teacher-id').value = teacher.id;
        document.getElementById('teacher-name').value = teacher.full_name;
        document.getElementById('teacher-email').value = teacher.email;
        document.getElementById('teacher-phone').value = teacher.phone;
        document.getElementById('teacher-subjects').value = teacher.subjects;
        document.getElementById('teacher-role').value = teacher.role;
    } else {
        title.textContent = 'Register New Teacher';
        document.getElementById('teacher-form').reset();
        document.getElementById('teacher-id').value = '';
    }
    openModal('teacher-modal');
}

<?php if (isset($_GET['add'])): ?>
document.addEventListener('DOMContentLoaded', () => openTeacherModal());
<?php endif; ?>
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

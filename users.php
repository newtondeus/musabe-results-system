<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireRole(['admin']);
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('Invalid security token.', 'error');
        redirect('users.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id        = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $fullName  = trim($_POST['full_name'] ?? '');
        $username  = strtolower(trim($_POST['username'] ?? ''));
        $email     = strtolower(trim($_POST['email'] ?? ''));
        $password  = (string) ($_POST['password'] ?? '');
        $role      = $_POST['role'] ?? 'teacher';
        $isActive  = isset($_POST['is_active']) ? 1 : 0;
        $teacherId = ($role === 'teacher' && !empty($_POST['teacher_id'])) ? (int) $_POST['teacher_id'] : null;
        $studentId = ($role === 'student' && !empty($_POST['student_id'])) ? (int) $_POST['student_id'] : null;

        if (!in_array($role, ['admin', 'teacher', 'student'], true)) {
            $role = 'teacher';
        }

        if ($fullName === '' || $username === '' || $email === '') {
            setFlash('Full name, username, and email are required.', 'error');
            redirect('users.php');
        }

        if (!preg_match('/^[a-z0-9._-]{3,60}$/', $username)) {
            setFlash('Username must be 3–60 characters (letters, numbers, dot, underscore, or dash).', 'error');
            redirect('users.php');
        }

        if (!$id && strlen($password) < 6) {
            setFlash('Password must be at least 6 characters for a new user.', 'error');
            redirect('users.php');
        }

        if ($id === (int) currentUser()['id']) {
            // Prevent admin from locking themselves out
            $role = 'admin';
            $isActive = 1;
        }

        try {
            if ($id) {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET full_name = ?, username = ?, email = ?, role = ?, teacher_id = ?, student_id = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$fullName, $username, $email, $role, $teacherId, $studentId, $isActive, $id]);

                if ($password !== '') {
                    if (strlen($password) < 6) {
                        setFlash('User updated, but new password was skipped (must be at least 6 characters).', 'error');
                        redirect('users.php');
                    }
                    $pwStmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $pwStmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                setFlash("Updated user account: {$username}");
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO users (full_name, username, email, password_hash, role, teacher_id, student_id, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $fullName,
                    $username,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role,
                    $teacherId,
                    $studentId,
                    $isActive,
                ]);
                setFlash("Created {$role} account: {$username}");
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                setFlash('That username or email is already registered.', 'error');
            } else {
                setFlash('Error saving user: ' . $e->getMessage(), 'error');
            }
        }
        redirect('users.php');
    }

    if ($action === 'toggle_active') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) currentUser()['id']) {
            setFlash('You cannot deactivate your own admin account.', 'error');
            redirect('users.php');
        }
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ?");
            $stmt->execute([$id]);
            setFlash('User account status updated.');
        }
        redirect('users.php');
    }

    if ($action === 'reset_password') {
        $id = (int) ($_POST['id'] ?? 0);
        $newPass = (string) ($_POST['new_password'] ?? '');
        if ($id <= 0 || strlen($newPass) < 6) {
            setFlash('Password must be at least 6 characters.', 'error');
            redirect('users.php');
        }
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([password_hash($newPass, PASSWORD_DEFAULT), $id]);
        setFlash('Password reset successfully.');
        redirect('users.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) currentUser()['id']) {
            setFlash('You cannot delete your own currently logged-in account.', 'error');
            redirect('users.php');
        }
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            setFlash('User account deleted.');
        }
        redirect('users.php');
    }
}

// Filters
$roleFilter = $_GET['role'] ?? 'all';
$q = trim($_GET['q'] ?? '');

$sql = "
    SELECT u.*,
           t.full_name AS teacher_name,
           s.full_name AS student_name,
           s.admission_no AS student_adm
    FROM users u
    LEFT JOIN teachers t ON t.id = u.teacher_id
    LEFT JOIN students s ON s.id = u.student_id
    WHERE 1=1
";
$params = [];
if (in_array($roleFilter, ['admin', 'teacher', 'student'], true)) {
    $sql .= " AND u.role = ?";
    $params[] = $roleFilter;
}
if ($q !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= " ORDER BY u.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Counts by role
$counts = $pdo->query("SELECT role, COUNT(*) AS cnt FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
$allTeachers = $pdo->query("SELECT id, full_name, email FROM teachers ORDER BY full_name ASC")->fetchAll();
$allStudents = $pdo->query("SELECT id, full_name, admission_no, form_level, stream_name FROM students ORDER BY form_level, stream_name, full_name ASC")->fetchAll();

$pageTitle = 'Users & Access Control';
$activeNav = 'users';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Users & Access Control</h1>
        <p class="text-xs text-slate-500 mt-0.5">Create and manage login accounts with role-based privileges (Admin, Teacher, Student).</p>
    </div>
    <button type="button" onclick="openUserModal()"
            class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg flex items-center gap-2 transition-colors shadow-sm">
        <i data-lucide="user-plus" class="w-4 h-4"></i> Create User
    </button>
</div>

<!-- Role Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs text-slate-500 font-medium">Administrators</span>
            <p class="text-2xl font-bold text-slate-900 mt-1"><?= (int) ($counts['admin'] ?? 0) ?></p>
            <p class="text-[11px] text-amber-600 mt-0.5">Full system privileges</p>
        </div>
        <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
            <i data-lucide="shield-check" class="w-5 h-5"></i>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs text-slate-500 font-medium">Teachers (Walimu)</span>
            <p class="text-2xl font-bold text-slate-900 mt-1"><?= (int) ($counts['teacher'] ?? 0) ?></p>
            <p class="text-[11px] text-blue-600 mt-0.5">Enter marks & view reports</p>
        </div>
        <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
            <i data-lucide="users" class="w-5 h-5"></i>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs text-slate-500 font-medium">Students (Wanafunzi)</span>
            <p class="text-2xl font-bold text-slate-900 mt-1"><?= (int) ($counts['student'] ?? 0) ?></p>
            <p class="text-[11px] text-emerald-600 mt-0.5">View own report card only</p>
        </div>
        <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
            <i data-lucide="graduation-cap" class="w-5 h-5"></i>
        </div>
    </div>
</div>

<!-- Users Table -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <form method="get" class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
        <select name="role" onchange="this.form.submit()" class="px-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-white">
            <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>All Roles</option>
            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admins</option>
            <option value="teacher" <?= $roleFilter === 'teacher' ? 'selected' : '' ?>>Teachers</option>
            <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Students</option>
        </select>
        <div class="relative flex-1 min-w-[200px]">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2"></i>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, username, or email..."
                   class="w-full pl-9 pr-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
        </div>
        <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800">Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                <tr>
                    <th class="px-5 py-3">User</th>
                    <th class="px-5 py-3">Username</th>
                    <th class="px-5 py-3">Role & Linked Profile</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Last Login</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($users)): ?>
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No users found.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <?php
                            $roleBadge = match ($u['role']) {
                                'admin'   => 'bg-amber-50 text-amber-700 border-amber-200',
                                'teacher' => 'bg-blue-50 text-blue-700 border-blue-200',
                                default   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            };
                            $isSelf = (int) $u['id'] === (int) currentUser()['id'];
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3">
                                <div class="font-medium text-slate-900">
                                    <?= e($u['full_name']) ?>
                                    <?php if ($isSelf): ?>
                                        <span class="ml-1 px-1.5 py-0.5 text-[10px] rounded bg-slate-100 text-slate-500">You</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[11px] text-slate-400"><?= e($u['email']) ?></div>
                            </td>
                            <td class="px-5 py-3 font-mono text-[11px] text-slate-700"><?= e($u['username']) ?></td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-full border text-[11px] font-medium <?= $roleBadge ?>">
                                    <?= e(ucfirst($u['role'])) ?>
                                </span>
                                <?php if ($u['role'] === 'teacher' && $u['teacher_name']): ?>
                                    <div class="text-[11px] text-slate-500 mt-0.5">Linked: <?= e($u['teacher_name']) ?></div>
                                <?php elseif ($u['role'] === 'student' && $u['student_name']): ?>
                                    <div class="text-[11px] text-slate-500 mt-0.5">Linked: <?= e($u['student_adm']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3">
                                <?php if ((int) $u['is_active'] === 1): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-medium">Active</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[11px] font-medium">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3 text-slate-500 text-[11px]">
                                <?= $u['last_login'] ? e($u['last_login']) : 'Never' ?>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                        onclick='openUserModal(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="px-2 py-1 text-blue-600 hover:bg-blue-50 rounded font-medium">Edit</button>
                                <button type="button"
                                        onclick='openResetModal(<?= (int) $u['id'] ?>, <?= json_encode($u['username']) ?>)'
                                        class="px-2 py-1 text-indigo-600 hover:bg-indigo-50 rounded font-medium">Password</button>
                                <?php if (!$isSelf): ?>
                                    <form method="post" class="inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle_active">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <button type="submit" class="px-2 py-1 text-amber-600 hover:bg-amber-50 rounded font-medium">
                                            <?= (int) $u['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                                        </button>
                                    </form>
                                    <form method="post" class="inline" onsubmit="return confirm('Permanently delete user <?= e($u['username']) ?>?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <button type="submit" class="px-2 py-1 text-rose-600 hover:bg-rose-50 rounded font-medium">Delete</button>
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

<!-- Privileges Reference Table -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <h3 class="text-sm font-semibold text-slate-900 mb-3">Role Privileges Matrix</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                <tr>
                    <th class="px-4 py-2">Module / Action</th>
                    <th class="px-4 py-2 text-center">Admin</th>
                    <th class="px-4 py-2 text-center">Teacher</th>
                    <th class="px-4 py-2 text-center">Student</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr><td class="px-4 py-2">Create / Manage User Accounts</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">✓</td><td class="px-4 py-2 text-center text-slate-300">—</td><td class="px-4 py-2 text-center text-slate-300">—</td></tr>
                <tr><td class="px-4 py-2">Manage Teachers, Students & Stream Assignments</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">✓</td><td class="px-4 py-2 text-center text-slate-300">—</td><td class="px-4 py-2 text-center text-slate-300">—</td></tr>
                <tr><td class="px-4 py-2">Create / Delete Examinations</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">✓</td><td class="px-4 py-2 text-center text-slate-300">—</td><td class="px-4 py-2 text-center text-slate-300">—</td></tr>
                <tr><td class="px-4 py-2">Enter / Upload Subject Marks</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">✓</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">✓</td><td class="px-4 py-2 text-center text-slate-300">—</td></tr>
                <tr><td class="px-4 py-2">View Class Reports & Export CSV</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">✓</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">✓</td><td class="px-4 py-2 text-center text-slate-300">—</td></tr>
                <tr><td class="px-4 py-2">View & Print Own Report Card</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">All</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">All</td><td class="px-4 py-2 text-center text-emerald-600 font-bold">Own Only</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Create / Edit User -->
<div id="user-modal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <h3 id="user-modal-title" class="text-base font-semibold text-slate-900">Create New User</h3>
            <button type="button" onclick="closeModal('user-modal')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form method="post" id="user-form" class="p-5 space-y-3.5">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="user-id">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Full Name</label>
                <input type="text" name="full_name" id="user-full-name" required placeholder="e.g., Mwl. Neema Mwamba"
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Username</label>
                    <input type="text" name="username" id="user-username" required placeholder="e.g., neema"
                           class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg lowercase">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Role / Privileges</label>
                    <select name="role" id="user-role" onchange="toggleProfileLinks()"
                            class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                        <option value="teacher">Teacher (Enter marks & reports)</option>
                        <option value="student">Student (Own report card only)</option>
                        <option value="admin">Admin (Full system access)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="email" id="user-email" required placeholder="user@musabe.ac.tz"
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
            </div>
            <div id="link-teacher-wrap">
                <label class="block text-xs font-medium text-slate-700 mb-1">Link to Teacher Profile (optional)</label>
                <select name="teacher_id" id="user-teacher-id" onchange="prefillFromSelect(this)"
                        class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                    <option value="">-- Not linked --</option>
                    <?php foreach ($allTeachers as $t): ?>
                        <option value="<?= (int) $t['id'] ?>" data-name="<?= e($t['full_name']) ?>" data-email="<?= e($t['email']) ?>">
                            <?= e($t['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="link-student-wrap" class="hidden">
                <label class="block text-xs font-medium text-slate-700 mb-1">Link to Student Profile (required for report card)</label>
                <select name="student_id" id="user-student-id" onchange="prefillFromSelect(this)"
                        class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                    <option value="">-- Select student --</option>
                    <?php foreach ($allStudents as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" data-name="<?= e($s['full_name']) ?>" data-email="<?= e(strtolower($s['admission_no']) . '@musabe.ac.tz') ?>">
                            <?= e($s['admission_no']) ?> — <?= e($s['full_name']) ?> (<?= e($s['form_level']) ?> <?= e($s['stream_name']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">
                    Password <span id="pw-hint" class="text-slate-400 font-normal">(min. 6 characters)</span>
                </label>
                <input type="password" name="password" id="user-password" placeholder="Enter password"
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" id="user-active" checked class="rounded border-slate-300 text-blue-600">
                <span>Account is active (can sign in)</span>
            </label>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('user-modal')" class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Cancel</button>
                <button type="submit" id="user-submit-btn" class="px-4 py-2 text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Reset Password -->
<div id="reset-modal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-sm overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-900">Reset Password</h3>
            <button type="button" onclick="closeModal('reset-modal')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form method="post" class="p-5 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="id" id="reset-user-id">
            <p class="text-xs text-slate-600">Set a new password for <strong id="reset-username"></strong>:</p>
            <input type="password" name="new_password" required minlength="6" placeholder="New password (min 6 chars)"
                   class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg">
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModal('reset-modal')" class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 text-xs font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">Save Password</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleProfileLinks() {
    const role = document.getElementById('user-role').value;
    document.getElementById('link-teacher-wrap').classList.toggle('hidden', role !== 'teacher');
    document.getElementById('link-student-wrap').classList.toggle('hidden', role !== 'student');
}

function prefillFromSelect(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    const nameEl = document.getElementById('user-full-name');
    const emailEl = document.getElementById('user-email');
    if (!nameEl.value.trim()) nameEl.value = opt.dataset.name || '';
    if (!emailEl.value.trim()) emailEl.value = opt.dataset.email || '';
}

function openUserModal(user = null) {
    const title = document.getElementById('user-modal-title');
    const btn = document.getElementById('user-submit-btn');
    const pw = document.getElementById('user-password');
    const hint = document.getElementById('pw-hint');

    if (user) {
        title.textContent = 'Edit User Account';
        btn.textContent = 'Save Changes';
        pw.required = false;
        hint.textContent = '(leave blank to keep current password)';
        document.getElementById('user-id').value = user.id;
        document.getElementById('user-full-name').value = user.full_name;
        document.getElementById('user-username').value = user.username;
        document.getElementById('user-email').value = user.email;
        document.getElementById('user-role').value = user.role;
        document.getElementById('user-teacher-id').value = user.teacher_id || '';
        document.getElementById('user-student-id').value = user.student_id || '';
        document.getElementById('user-active').checked = Number(user.is_active) === 1;
        pw.value = '';
    } else {
        title.textContent = 'Create New User';
        btn.textContent = 'Create User';
        pw.required = true;
        hint.textContent = '(min. 6 characters)';
        document.getElementById('user-form').reset();
        document.getElementById('user-id').value = '';
        document.getElementById('user-role').value = 'teacher';
        document.getElementById('user-active').checked = true;
    }
    toggleProfileLinks();
    openModal('user-modal');
}

function openResetModal(id, username) {
    document.getElementById('reset-user-id').value = id;
    document.getElementById('reset-username').textContent = username;
    openModal('reset-modal');
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

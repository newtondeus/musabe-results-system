<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(homePageForRole(currentRole()));
}

$error = '';
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $identity = trim($_POST['identity'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if ($identity === '' || $password === '') {
            $error = 'Please enter your username/email and password.';
        } else {
            $pdo = getDB();
            $stmt = $pdo->prepare("
                SELECT id, full_name, username, email, password_hash, role, teacher_id, student_id, is_active
                FROM users
                WHERE username = ? OR email = ?
                LIMIT 1
            ");
            $stmt->execute([$identity, $identity]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Invalid username/email or password.';
            } elseif ((int) $user['is_active'] !== 1) {
                $error = 'Your account has been deactivated. Please contact the Administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'         => (int) $user['id'],
                    'full_name'  => $user['full_name'],
                    'username'   => $user['username'],
                    'email'      => $user['email'],
                    'role'       => $user['role'],
                    'teacher_id' => $user['teacher_id'] !== null ? (int) $user['teacher_id'] : null,
                    'student_id' => $user['student_id'] !== null ? (int) $user['student_id'] : null,
                ];

                $upd = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $upd->execute([$user['id']]);

                setFlash('Welcome back, ' . $user['full_name'] . '!');
                redirect(homePageForRole($user['role']));
            }
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — <?= e(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: { extend: { fontFamily: { sans: ['Inter', 'sans-serif'] } } }
        }
    </script>
</head>
<body class="bg-[#0f172a] min-h-screen flex items-center justify-center p-4 font-sans antialiased">

<div class="w-full max-w-md space-y-5">
    <!-- Branding -->
    <div class="text-center">
        <div class="w-12 h-12 rounded-xl bg-blue-600/20 border border-blue-500/30 flex items-center justify-center text-blue-400 mx-auto mb-3">
            <i data-lucide="graduation-cap" class="w-6 h-6"></i>
        </div>
        <h1 class="text-xl font-bold text-white tracking-tight">Musabe Girls Secondary School</h1>
        <p class="text-xs text-slate-400 mt-1">Results Management System • Sign in to continue</p>
    </div>

    <!-- Login Card -->
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/60 p-6 sm:p-7 space-y-5">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Account Login</h2>
            <p class="text-xs text-slate-500 mt-0.5">Access depends on your assigned role (Admin, Teacher, or Student).</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($flash): ?>
            <div class="px-3.5 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-4">
            <?= csrfField() ?>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Username or Email</label>
                <div class="relative">
                    <i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                    <input type="text" name="identity" value="<?= e($identity) ?>" required autofocus
                           placeholder="e.g., admin or admin@musabe.ac.tz"
                           class="w-full pl-9 pr-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Password</label>
                <div class="relative">
                    <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                    <input type="password" name="password" id="login-password" required
                           placeholder="Enter your password"
                           class="w-full pl-9 pr-10 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                    <button type="button" onclick="togglePassword()" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600" aria-label="Show password">
                        <i data-lucide="eye" class="w-4 h-4" id="eye-icon"></i>
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg transition-colors shadow-sm flex items-center justify-center gap-2">
                <i data-lucide="log-in" class="w-4 h-4"></i> Sign In
            </button>
        </form>
    </div>

    <!-- Seeded Credentials Reference -->
    <div class="bg-slate-800/70 border border-slate-700/80 rounded-xl p-4 text-[11px] text-slate-300 space-y-2">
        <p class="font-semibold text-slate-200 flex items-center gap-1.5">
            <i data-lucide="key-round" class="w-3.5 h-3.5 text-blue-400"></i> Default Accounts
        </p>
        <div class="grid grid-cols-1 gap-1.5 font-mono">
            <div class="flex items-center justify-between bg-slate-900/60 px-2.5 py-1.5 rounded">
                <span class="text-amber-300 font-semibold">Admin</span>
                <span>admin / Admin@2026</span>
            </div>
            <div class="flex items-center justify-between bg-slate-900/60 px-2.5 py-1.5 rounded">
                <span class="text-blue-300 font-semibold">Teacher</span>
                <span>baraka / Teacher@2026</span>
            </div>
            <div class="flex items-center justify-between bg-slate-900/60 px-2.5 py-1.5 rounded">
                <span class="text-emerald-300 font-semibold">Student</span>
                <span>amina / Student@2026</span>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('login-password');
    input.type = input.type === 'password' ? 'text' : 'password';
}
lucide.createIcons();
</script>
</body>
</html>

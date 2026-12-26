<?php
/**
 * Session-based Authentication & Role-Based Access Control (RBAC)
 * Roles: admin, teacher, student
 */

require_once __DIR__ . '/functions.php';

function isLoggedIn(): bool
{
    return !empty($_SESSION['user']['id']);
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function currentRole(): string
{
    return $_SESSION['user']['role'] ?? 'guest';
}

function userInitials(string $name): string
{
    $clean = trim(preg_replace('/^(Mwl\.|Mr\.|Mrs\.|Ms\.|Dr\.)\s*/i', '', $name));
    $parts = preg_split('/\s+/', $clean);
    if (!$parts || $parts[0] === '') {
        return 'U';
    }
    $first = strtoupper(mb_substr($parts[0], 0, 1));
    $last = count($parts) > 1 ? strtoupper(mb_substr($parts[count($parts) - 1], 0, 1)) : strtoupper(mb_substr($parts[0], 1, 1));
    return $first . $last;
}

function currentUserProfile(): array
{
    $u = currentUser();
    if (!$u) {
        return [
            'initials' => 'GU',
            'name'     => 'Guest',
            'role'     => 'Not Signed In',
        ];
    }

    $roleLabel = match ($u['role']) {
        'admin'   => 'Administrator',
        'teacher' => 'Teacher / Mwalimu',
        'student' => 'Student / Mwanafunzi',
        default   => ucfirst($u['role']),
    };

    return [
        'initials' => userInitials($u['full_name']),
        'name'     => $u['full_name'],
        'role'     => $roleLabel,
    ];
}

function isApiRequest(): bool
{
    return strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false;
}

/**
 * Require an authenticated user session.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        if (isApiRequest()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Authentication required. Please sign in.']);
            exit;
        }
        redirect('login.php');
    }
}

/**
 * Require that the logged-in user holds one of the allowed roles.
 */
function requireRole(array $allowedRoles): void
{
    requireLogin();
    if (!in_array(currentRole(), $allowedRoles, true)) {
        if (isApiRequest()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Access denied. You do not have permission for this action.']);
            exit;
        }
        http_response_code(403);
        $role = currentRole();
        $homeLink = $role === 'student'
            ? BASE_URL . '/report_card.php'
            : BASE_URL . '/index.php';
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">'
            . '<title>Access Denied — ' . e(APP_NAME) . '</title>'
            . '<script src="https://cdn.tailwindcss.com"></script></head>'
            . '<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4 font-sans">'
            . '<div class="max-w-md w-full bg-white border border-slate-200 rounded-2xl shadow-sm p-8 text-center">'
            . '<div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-4 font-bold text-lg">403</div>'
            . '<h1 class="text-lg font-bold text-slate-900">Access Denied</h1>'
            . '<p class="text-xs text-slate-500 mt-2">Your account role (<strong>' . e(ucfirst($role)) . '</strong>) does not have permission to view this page.</p>'
            . '<a href="' . e($homeLink) . '" class="inline-block mt-6 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium rounded-lg">Go to My Home</a>'
            . '</div></body></html>';
        exit;
    }
}

/**
 * Simple permission matrix for UI rendering and guards.
 */
function can(string $permission): bool
{
    $role = currentRole();
    $matrix = [
        'admin' => [
            'manage_users', 'manage_teachers', 'manage_students', 'manage_streams',
            'manage_exams', 'enter_marks', 'view_reports', 'view_all_cards',
            'view_dashboard', 'view_classes', 'view_students', 'view_exams',
        ],
        'teacher' => [
            'enter_marks', 'view_reports', 'view_all_cards',
            'view_dashboard', 'view_classes', 'view_students', 'view_exams',
        ],
        'student' => [
            'view_own_card',
        ],
    ];
    return in_array($permission, $matrix[$role] ?? [], true);
}

/**
 * Default landing page after login based on role.
 */
function homePageForRole(string $role): string
{
    return match ($role) {
        'admin'   => 'index.php',
        'teacher' => 'results_entry.php',
        'student' => 'report_card.php',
        default   => 'login.php',
    };
}

/**
 * Linked teacher_id for the logged-in teacher (or null).
 */
function currentTeacherId(): ?int
{
    $tid = $_SESSION['user']['teacher_id'] ?? null;
    return $tid !== null ? (int) $tid : null;
}

/**
 * Fetch all (subject, form_level, stream_name) assignments for a teacher.
 */
function getTeacherAssignments(PDO $pdo, ?int $teacherId): array
{
    if (!$teacherId) {
        return [];
    }
    $stmt = $pdo->prepare("
        SELECT tsa.id, tsa.teacher_id, tsa.subject_id, tsa.form_level, tsa.stream_name,
               sub.name AS subject_name, sub.code AS subject_code
        FROM teacher_subject_assignments tsa
        INNER JOIN subjects sub ON sub.id = tsa.subject_id
        WHERE tsa.teacher_id = ?
        ORDER BY tsa.form_level ASC, tsa.stream_name ASC, sub.name ASC
    ");
    $stmt->execute([$teacherId]);
    return $stmt->fetchAll();
}

/**
 * Check if a teacher is assigned to a specific (form_level, stream_name, subject_id).
 */
function teacherCanAccessSubjectClass(PDO $pdo, ?int $teacherId, string $form, string $stream, int $subjectId): bool
{
    if (!$teacherId || $subjectId <= 0) {
        return false;
    }
    $stmt = $pdo->prepare("
        SELECT 1
        FROM teacher_subject_assignments
        WHERE teacher_id = ? AND form_level = ? AND stream_name = ? AND subject_id = ?
        LIMIT 1
    ");
    $stmt->execute([$teacherId, $form, $stream, $subjectId]);
    return (bool) $stmt->fetchColumn();
}

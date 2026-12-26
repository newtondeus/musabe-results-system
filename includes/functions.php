<?php
/**
 * Shared Helper Functions (NECTA Grading, Escaping, CSRF, Flash)
 */

/**
 * HTML-escape helper
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * NECTA-style single-subject grade calculation
 */
function calculateGrade($score): array
{
    if ($score === '' || $score === null || !is_numeric($score)) {
        return [
            'grade'  => '-',
            'points' => null,
            'remark' => '-',
            'color'  => 'text-slate-400 bg-slate-100 border-slate-200',
        ];
    }

    $s = (float) $score;
    if ($s >= 75) {
        return ['grade' => 'A', 'points' => 1, 'remark' => 'Distinction', 'color' => 'text-emerald-700 bg-emerald-50 border-emerald-200'];
    }
    if ($s >= 65) {
        return ['grade' => 'B', 'points' => 2, 'remark' => 'Very Good',   'color' => 'text-blue-700 bg-blue-50 border-blue-200'];
    }
    if ($s >= 45) {
        return ['grade' => 'C', 'points' => 3, 'remark' => 'Credit',      'color' => 'text-indigo-700 bg-indigo-50 border-indigo-200'];
    }
    if ($s >= 30) {
        return ['grade' => 'D', 'points' => 4, 'remark' => 'Pass',        'color' => 'text-amber-700 bg-amber-50 border-amber-200'];
    }
    return ['grade' => 'F', 'points' => 5, 'remark' => 'Fail', 'color' => 'text-rose-700 bg-rose-50 border-rose-200'];
}

/**
 * NECTA O-Level Division calculation (best 7 subjects points)
 * Division I: 7–17 | Division II: 18–21 | Division III: 22–25 | Division IV: 26–33 | Division 0: 34–35
 */
function calculateDivision(array $pointsList): array
{
    $valid = array_values(array_filter($pointsList, fn($p) => is_numeric($p)));
    if (count($valid) < 7) {
        return [
            'division' => count($valid) === 0 ? '-' : 'INC',
            'points'   => count($valid) ? array_sum($valid) : 0,
            'count'    => count($valid),
            'badge'    => 'text-slate-600 bg-slate-100 border-slate-200',
        ];
    }

    sort($valid);
    $best7 = array_slice($valid, 0, 7);
    $total = array_sum($best7);

    if ($total <= 17) {
        return ['division' => 'I',   'points' => $total, 'count' => 7, 'badge' => 'text-emerald-700 bg-emerald-50 border-emerald-200'];
    }
    if ($total <= 21) {
        return ['division' => 'II',  'points' => $total, 'count' => 7, 'badge' => 'text-blue-700 bg-blue-50 border-blue-200'];
    }
    if ($total <= 25) {
        return ['division' => 'III', 'points' => $total, 'count' => 7, 'badge' => 'text-indigo-700 bg-indigo-50 border-indigo-200'];
    }
    if ($total <= 33) {
        return ['division' => 'IV',  'points' => $total, 'count' => 7, 'badge' => 'text-amber-700 bg-amber-50 border-amber-200'];
    }
    return ['division' => '0', 'points' => $total, 'count' => 7, 'badge' => 'text-rose-700 bg-rose-50 border-rose-200'];
}

/**
 * Flash message helpers
 */
function setFlash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * CSRF token helpers
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Fetch active exam name/row from DB
 */
function getActiveExam(PDO $pdo): ?array
{
    $stmt = $pdo->query("SELECT * FROM exams WHERE status = 'Active' ORDER BY exam_date DESC LIMIT 1");
    $exam = $stmt->fetch();
    if (!$exam) {
        $exam = $pdo->query("SELECT * FROM exams ORDER BY id ASC LIMIT 1")->fetch();
    }
    return $exam ?: null;
}

/**
 * Redirect helper
 */
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

/**
 * Available form levels
 */
function formLevels(): array
{
    return ['Form 1', 'Form 2', 'Form 3', 'Form 4'];
}

/**
 * Returns true if the given subject is explicitly marked 'optional' for the Form level.
 */
function isOptionalSubjectForForm(PDO $pdo, string $formLevel, int $subjectId): bool
{
    $stmt = $pdo->prepare("SELECT subject_type FROM class_subjects WHERE form_level = ? AND subject_id = ? LIMIT 1");
    $stmt->execute([$formLevel, $subjectId]);
    return $stmt->fetchColumn() === 'optional';
}

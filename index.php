<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireRole(['admin', 'teacher']);

$pdo = getDB();
$activeExam = getActiveExam($pdo);

// Dashboard KPIs
$totalTeachers = (int) $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$totalStudents = (int) $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalStreams  = (int) $pdo->query("SELECT COUNT(*) FROM class_streams")->fetchColumn();
$assignedStreams = (int) $pdo->query("SELECT COUNT(*) FROM class_streams WHERE class_teacher_id IS NOT NULL")->fetchColumn();
$totalForms = (int) $pdo->query("SELECT COUNT(DISTINCT form_level) FROM class_streams")->fetchColumn();
$marksCount = 0;
if ($activeExam) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM marks WHERE exam_id = ?");
    $stmt->execute([$activeExam['id']]);
    $marksCount = (int) $stmt->fetchColumn();
}

// All class streams with teacher & student count
$streams = $pdo->query("
    SELECT cs.*, t.full_name AS teacher_name,
           (SELECT COUNT(*) FROM students s WHERE s.form_level = cs.form_level AND s.stream_name = cs.stream_name) AS student_count
    FROM class_streams cs
    LEFT JOIN teachers t ON t.id = cs.class_teacher_id
    ORDER BY cs.form_level, cs.stream_name
")->fetchAll();

$pageTitle = 'Academic Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Academic Dashboard</h1>
        <p class="text-xs text-slate-500 mt-0.5">Overview of teachers, classes, students, and active examinations.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="<?= e(BASE_URL) ?>/results_entry.php"
           class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg flex items-center gap-2 transition-colors shadow-sm">
            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i> Enter / Upload Results
        </a>
    </div>
</div>

<!-- Summary Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Total Teachers (Walimu)</span>
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <i data-lucide="users" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-2xl font-bold text-slate-900 mt-3"><?= $totalTeachers ?></p>
        <p class="text-[11px] text-slate-500 mt-1">Active profiles in MySQL</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Classes & Streams</span>
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i data-lucide="school" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-2xl font-bold text-slate-900 mt-3">
            <?= $totalForms ?> <span class="text-sm font-normal text-slate-400">Forms</span> /
            <?= $totalStreams ?> <span class="text-sm font-normal text-slate-400">Streams</span>
        </p>
        <p class="text-[11px] text-emerald-600 mt-1"><?= $assignedStreams ?>/<?= $totalStreams ?> class teachers assigned</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Total Students (Wanafunzi)</span>
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i data-lucide="user-round" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-2xl font-bold text-slate-900 mt-3"><?= $totalStudents ?></p>
        <p class="text-[11px] text-slate-500 mt-1">Registered across Forms 1–4</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Active Exam Term</span>
            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                <i data-lucide="clipboard-check" class="w-4 h-4"></i>
            </div>
        </div>
        <p class="text-lg font-bold text-slate-900 mt-3"><?= e($activeExam['name'] ?? 'None') ?></p>
        <p class="text-[11px] text-amber-600 mt-1"><?= $marksCount ?> subject marks recorded</p>
    </div>
</div>

<!-- Class Stream Assignments & Quick Actions -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-900">Active Class Stream Assignments</h3>
            <?php if (can('manage_streams')): ?>
                <a href="<?= e(BASE_URL) ?>/streams.php" class="text-xs font-medium text-blue-600 hover:underline">Manage all</a>
            <?php endif; ?>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Class</th>
                        <th class="px-5 py-3">Stream</th>
                        <th class="px-5 py-3">Assigned Class Teacher</th>
                        <th class="px-5 py-3 text-right">Students</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($streams as $st): ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-medium text-slate-900"><?= e($st['form_level']) ?></td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">Stream <?= e($st['stream_name']) ?></span>
                            </td>
                            <td class="px-5 py-3">
                                <?php if ($st['teacher_name']): ?>
                                    <span class="text-slate-800"><?= e($st['teacher_name']) ?></span>
                                <?php else: ?>
                                    <span class="text-amber-600 italic">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3 text-right font-medium text-slate-600"><?= (int) $st['student_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h3 class="text-sm font-semibold text-slate-900">Quick Actions</h3>
        <div class="space-y-2">
            <?php if (can('manage_users')): ?>
                <a href="<?= e(BASE_URL) ?>/users.php"
                   class="w-full flex items-center gap-3 p-3 rounded-lg border border-slate-200 hover:border-amber-300 hover:bg-amber-50/40 transition-colors text-left">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Manage Users</p>
                        <p class="text-[11px] text-slate-500">Create admin, teacher & student logins</p>
                    </div>
                </a>
            <?php endif; ?>
            <?php if (can('manage_teachers')): ?>
                <a href="<?= e(BASE_URL) ?>/teachers.php?add=1"
                   class="w-full flex items-center gap-3 p-3 rounded-lg border border-slate-200 hover:border-blue-300 hover:bg-blue-50/40 transition-colors text-left">
                    <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                        <i data-lucide="user-plus" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Register Teacher</p>
                        <p class="text-[11px] text-slate-500">Add a new teacher profile</p>
                    </div>
                </a>
            <?php endif; ?>
            <?php if (can('manage_students')): ?>
                <a href="<?= e(BASE_URL) ?>/students.php?add=1"
                   class="w-full flex items-center gap-3 p-3 rounded-lg border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/40 transition-colors text-left">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                        <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Register Student</p>
                        <p class="text-[11px] text-slate-500">Enroll into Form & Stream</p>
                    </div>
                </a>
            <?php endif; ?>
            <a href="<?= e(BASE_URL) ?>/results_reports.php"
               class="w-full flex items-center gap-3 p-3 rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/40 transition-colors text-left">
                <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                    <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-900">View Class Reports</p>
                    <p class="text-[11px] text-slate-500">Summary GPA & Pass Rates</p>
                </div>
            </a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

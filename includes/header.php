<?php
/**
 * Shared Page Header & HTML <head>
 * Expects: $pageTitle (string), $activeNav (string), $pdo (PDO)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$pdo = $pdo ?? getDB();
$activeExam = $activeExam ?? getActiveExam($pdo);
$user = currentUserProfile();
$role = currentRole();
$activeNav = $activeNav ?? 'dashboard';
$pageTitle = $pageTitle ?? 'Dashboard';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Inter Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- SheetJS for CSV/XLSX parsing & template generation -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        navy: { 900: '#0f172a', 800: '#1e293b', 700: '#334155' }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/custom.css">
</head>
<body class="bg-[#f8fafc] text-slate-800 font-sans antialiased">

<div class="flex h-screen overflow-hidden">

    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/50 z-30 hidden lg:hidden backdrop-blur-sm"></div>

    <?php require __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

        <!-- Top Header -->
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 z-20 shrink-0 no-print">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="lg:hidden p-2 -ml-2 text-slate-600 hover:bg-slate-100 rounded-lg" aria-label="Toggle Menu">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-sm sm:text-base font-semibold text-slate-900 leading-tight"><?= e(APP_NAME) ?></h2>
                    <p class="text-[11px] text-slate-500 hidden sm:block">
                        Academic Year <?= e(ACADEMIC_YEAR) ?> • Active Term:
                        <span class="font-medium text-blue-600"><?= e($activeExam['name'] ?? 'None') ?></span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <?php
                    $hdrBadge = match ($role) {
                        'admin'   => 'bg-amber-50 text-amber-700 border-amber-200',
                        'teacher' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'student' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        default   => 'bg-slate-100 text-slate-700 border-slate-200',
                    };
                ?>
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[11px] font-semibold <?= $hdrBadge ?>">
                    <i data-lucide="shield" class="w-3.5 h-3.5"></i>
                    <?= e(ucfirst($role)) ?>
                </span>
                <a href="<?= e(BASE_URL) ?>/logout.php"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 text-xs font-medium text-slate-600 transition-colors">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                    <span>Sign Out</span>
                </a>
            </div>
        </header>

        <!-- Scrollable Content Area -->
        <main id="main-content" class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 space-y-6">

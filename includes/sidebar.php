<?php
/**
 * Role-Aware Deep Navy Left Sidebar Navigation
 */
$navClass = fn(string $key) => $activeNav === $key
    ? 'text-white bg-blue-600/20 border border-blue-500/20'
    : 'text-slate-400 hover:text-white hover:bg-slate-800/50 border border-transparent';
$homeUrl = BASE_URL . '/' . homePageForRole(currentRole());
?>
<aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-40 w-64 bg-[#0f172a] text-slate-300 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-in-out shadow-xl lg:shadow-none no-print">
    <!-- Brand Header -->
    <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800/80 bg-[#0b1120]">
        <a href="<?= e($homeUrl) ?>" class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-blue-600/20 border border-blue-500/30 flex items-center justify-center text-blue-400">
                <i data-lucide="graduation-cap" class="w-5 h-5"></i>
            </div>
            <div class="leading-tight">
                <h1 class="text-white font-semibold text-sm tracking-tight"><?= e(APP_SHORT_NAME) ?></h1>
                <p class="text-[11px] text-slate-400">Results System</p>
            </div>
        </a>
        <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1" aria-label="Close Sidebar">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Navigation Menu -->
    <nav class="flex-1 overflow-y-auto sidebar-scroll py-4 px-3 space-y-1">
        <?php if (currentRole() === 'student'): ?>
            <a href="<?= e(BASE_URL) ?>/report_card.php"
               class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= $navClass('results_reports') ?>">
                <i data-lucide="file-text" class="w-4 h-4 text-blue-400"></i>
                <span>My Report Card</span>
            </a>
        <?php else: ?>
            <!-- Dashboard -->
            <a href="<?= e(BASE_URL) ?>/index.php"
               class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= $navClass('dashboard') ?>">
                <i data-lucide="layout-dashboard" class="w-4 h-4 <?= $activeNav === 'dashboard' ? 'text-blue-400' : 'text-slate-400' ?>"></i>
                <span>Dashboard</span>
            </a>

            <?php if (can('manage_users')): ?>
                <!-- Users & Access (Admin Only) -->
                <a href="<?= e(BASE_URL) ?>/users.php"
                   class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= $navClass('users') ?>">
                    <i data-lucide="shield-check" class="w-4 h-4 <?= $activeNav === 'users' ? 'text-amber-400' : 'text-slate-400' ?>"></i>
                    <span>Users & Access</span>
                </a>
            <?php endif; ?>

            <?php if (can('manage_teachers')): ?>
                <!-- Teachers (Walimu) -->
                <div class="space-y-1">
                    <button type="button" onclick="toggleSubmenu('teachers-menu', this)"
                            class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/70 transition-colors">
                        <div class="flex items-center gap-3">
                            <i data-lucide="users" class="w-4 h-4 text-slate-400"></i>
                            <span>Teachers <span class="text-[11px] text-slate-500 font-normal">/ Walimu</span></span>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform duration-200 chevron"></i>
                    </button>
                    <div id="teachers-menu" class="submenu pl-9 pr-2 space-y-1" style="max-height: 200px;">
                        <a href="<?= e(BASE_URL) ?>/teachers.php"
                           class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('teachers') ?>">
                            Manage Teachers
                        </a>
                        <a href="<?= e(BASE_URL) ?>/teachers.php?add=1"
                           class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium text-slate-400 hover:text-white hover:bg-slate-800/50 transition-colors">
                            + Add Teacher
                        </a>
                        <a href="<?= e(BASE_URL) ?>/subject_assignments.php"
                           class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('subject_assignments') ?>">
                            Subject Assignments
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Classes (Madarasa) -->
            <div class="space-y-1">
                <button type="button" onclick="toggleSubmenu('classes-menu', this)"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/70 transition-colors">
                    <div class="flex items-center gap-3">
                        <i data-lucide="school" class="w-4 h-4 text-slate-400"></i>
                        <span>Classes <span class="text-[11px] text-slate-500 font-normal">/ Madarasa</span></span>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform duration-200 chevron"></i>
                </button>
                <div id="classes-menu" class="submenu pl-9 pr-2 space-y-1" style="max-height: 200px;">
                    <a href="<?= e(BASE_URL) ?>/classes.php"
                       class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('classes') ?>">
                        Manage Classes
                    </a>
                    <?php if (can('manage_streams')): ?>
                        <a href="<?= e(BASE_URL) ?>/streams.php"
                           class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('streams') ?>">
                            Streams & Assignment
                        </a>
                        <a href="<?= e(BASE_URL) ?>/class_subjects.php"
                           class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('class_subjects') ?>">
                            Class Subjects
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Students (Wanafunzi) -->
            <div class="space-y-1">
                <button type="button" onclick="toggleSubmenu('students-menu', this)"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/70 transition-colors">
                    <div class="flex items-center gap-3">
                        <i data-lucide="user-round" class="w-4 h-4 text-slate-400"></i>
                        <span>Students <span class="text-[11px] text-slate-500 font-normal">/ Wanafunzi</span></span>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform duration-200 chevron"></i>
                </button>
                <div id="students-menu" class="submenu pl-9 pr-2 space-y-1" style="max-height: 200px;">
                    <a href="<?= e(BASE_URL) ?>/students.php"
                       class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('students') ?>">
                        <?= can('manage_students') ? 'Manage Students' : 'View Students' ?>
                    </a>
                    <?php if (can('manage_students')): ?>
                        <a href="<?= e(BASE_URL) ?>/students.php?add=1"
                           class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium text-slate-400 hover:text-white hover:bg-slate-800/50 transition-colors">
                            + Register Student
                        </a>
                        <a href="<?= e(BASE_URL) ?>/student_subjects.php"
                           class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('student_subjects') ?>">
                            Optional Subjects
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Examinations (Mitihani) -->
            <div class="space-y-1">
                <button type="button" onclick="toggleSubmenu('exams-menu', this)"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/70 transition-colors">
                    <div class="flex items-center gap-3">
                        <i data-lucide="clipboard-check" class="w-4 h-4 text-slate-400"></i>
                        <span>Examinations <span class="text-[11px] text-slate-500 font-normal">/ Mitihani</span></span>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform duration-200 chevron"></i>
                </button>
                <div id="exams-menu" class="submenu pl-9 pr-2 space-y-1" style="max-height: 220px;">
                    <a href="<?= e(BASE_URL) ?>/exams.php"
                       class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('exams') ?>">
                        <?= can('manage_exams') ? 'Manage Exams' : 'View Exams' ?>
                    </a>
                    <a href="<?= e(BASE_URL) ?>/results_entry.php"
                       class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('results_entry') ?>">
                        Enter / Upload Results
                    </a>
                    <a href="<?= e(BASE_URL) ?>/results_reports.php"
                       class="block w-full text-left px-3 py-1.5 rounded-md text-xs font-medium transition-colors <?= $navClass('results_reports') ?>">
                        Results & Reports
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </nav>

    <!-- Sidebar Footer -->
    <div class="p-4 border-t border-slate-800/80 bg-[#0b1120]">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-blue-600 flex items-center justify-center text-white text-xs font-semibold shrink-0">
                <?= e($user['initials']) ?>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-white truncate"><?= e($user['name']) ?></p>
                <p class="text-[11px] text-slate-400 truncate"><?= e($user['role']) ?></p>
            </div>
        </div>
    </div>
</aside>

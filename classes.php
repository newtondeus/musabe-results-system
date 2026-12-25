<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireRole(['admin', 'teacher']);

$pdo = getDB();
$forms = formLevels();

$streamsRows = $pdo->query("SELECT * FROM class_streams ORDER BY form_level, stream_name")->fetchAll();
$streamsByForm = [];
foreach ($streamsRows as $r) {
    $streamsByForm[$r['form_level']][] = $r;
}

$studentCounts = $pdo->query("SELECT form_level, COUNT(*) AS cnt FROM students GROUP BY form_level")->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Manage Classes';
$activeNav = 'classes';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Manage Classes <span class="text-slate-400 font-normal text-base">/ Madarasa</span></h1>
        <p class="text-xs text-slate-500 mt-0.5">Academic levels and enrolled student distribution.</p>
    </div>
    <?php if (can('manage_streams')): ?>
        <a href="<?= e(BASE_URL) ?>/streams.php"
           class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium rounded-lg transition-colors">
            Assign Class Teachers
        </a>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <?php foreach ($forms as $f): ?>
        <?php
            $formStreams = $streamsByForm[$f] ?? [];
            $count = (int) ($studentCounts[$f] ?? 0);
        ?>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900"><?= e($f) ?></h3>
                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[11px] font-medium"><?= count($formStreams) ?> Streams</span>
                </div>
                <p class="text-2xl font-bold text-slate-900 mt-4">
                    <?= $count ?> <span class="text-xs font-normal text-slate-500">students</span>
                </p>
            </div>
            <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap gap-1.5">
                <?php foreach ($formStreams as $st): ?>
                    <a href="<?= e(BASE_URL) ?>/students.php?form=<?= urlencode($f) ?>&stream=<?= urlencode($st['stream_name']) ?>"
                       class="px-2 py-0.5 bg-slate-100 hover:bg-blue-50 hover:text-blue-700 text-slate-600 rounded text-[11px] transition-colors">
                        Stream <?= e($st['stream_name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

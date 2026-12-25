<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireRole(['admin']);

$pdo = getDB();

// Add new stream
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_stream') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('Invalid security token.', 'error');
        redirect('streams.php');
    }
    $form = $_POST['form_level'] ?? 'Form 1';
    $stream = strtoupper(trim($_POST['stream_name'] ?? ''));
    if (!in_array($form, formLevels(), true) || $stream === '') {
        setFlash('Please provide a valid Form and Stream name.', 'error');
        redirect('streams.php');
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO class_streams (form_level, stream_name) VALUES (?, ?)");
        $stmt->execute([$form, $stream]);
        setFlash("Added {$form} Stream {$stream}.");
    } catch (PDOException $e) {
        setFlash("Stream {$stream} already exists for {$form}.", 'error');
    }
    redirect('streams.php');
}

$streams = $pdo->query("
    SELECT cs.*,
           (SELECT COUNT(*) FROM students s WHERE s.form_level = cs.form_level AND s.stream_name = cs.stream_name) AS student_count
    FROM class_streams cs
    ORDER BY cs.form_level, cs.stream_name
")->fetchAll();

$teachers = $pdo->query("SELECT id, full_name FROM teachers ORDER BY full_name ASC")->fetchAll();

$pageTitle = 'Streams & Assignment';
$activeNav = 'streams';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Streams & Class Teacher Assignment</h1>
        <p class="text-xs text-slate-500 mt-0.5">Select a teacher from the dropdown to assign them as the Class Teacher for each stream (auto-saved to MySQL).</p>
    </div>
    <button type="button" onclick="openModal('stream-modal')"
            class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg flex items-center gap-2 transition-colors shadow-sm">
        <i data-lucide="plus" class="w-4 h-4"></i> Add Stream
    </button>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-100">
                <tr>
                    <th class="px-5 py-3">Class / Form</th>
                    <th class="px-5 py-3">Stream / Mkondo</th>
                    <th class="px-5 py-3">Enrolled Students</th>
                    <th class="px-5 py-3">Assigned Class Teacher</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($streams as $st): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-5 py-3 font-semibold text-slate-900"><?= e($st['form_level']) ?></td>
                        <td class="px-5 py-3">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">Stream <?= e($st['stream_name']) ?></span>
                        </td>
                        <td class="px-5 py-3 text-slate-600"><?= (int) $st['student_count'] ?> students</td>
                        <td class="px-5 py-3">
                            <select onchange="assignClassTeacher(<?= (int) $st['id'] ?>, this.value)"
                                    class="w-full max-w-xs px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                                <option value="">-- Unassigned --</option>
                                <?php foreach ($teachers as $t): ?>
                                    <option value="<?= (int) $t['id'] ?>" <?= (int) $st['class_teacher_id'] === (int) $t['id'] ? 'selected' : '' ?>>
                                        <?= e($t['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Add Stream -->
<div id="stream-modal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-sm overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <h3 class="text-base font-semibold text-slate-900">Add New Stream</h3>
            <button type="button" onclick="closeModal('stream-modal')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form method="post" class="p-5 space-y-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_stream">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Form / Level</label>
                <select name="form_level" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white">
                    <?php foreach (formLevels() as $f): ?>
                        <option value="<?= e($f) ?>"><?= e($f) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Stream Name</label>
                <input type="text" name="stream_name" required maxlength="10" placeholder="e.g., C"
                       class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg uppercase">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('stream-modal')" class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Add Stream</button>
            </div>
        </form>
    </div>
</div>

<script>
async function assignClassTeacher(streamId, teacherId) {
    try {
        const res = await fetch(`${BASE_URL}/api/teacher_assign.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ stream_id: streamId, teacher_id: teacherId || null, csrf_token: CSRF_TOKEN })
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
        } else {
            showToast(data.message || 'Could not update assignment', 'error');
        }
    } catch (err) {
        showToast('Network error while saving assignment', 'error');
    }
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>

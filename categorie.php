<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_team();

$teamId = current_team_id();
$catId = (int)($_GET['id'] ?? 0);
$cat = get_category($catId);
if (!$cat) { header('Location: ' . url('/dashboard.php')); exit; }

if (!category_is_unlocked($teamId, $cat) && !category_is_completed($teamId, $catId)) {
    header('Location: ' . url('/dashboard.php'));
    exit;
}

$tasks = get_tasks_by_category($catId);
$prog = category_progress_count($teamId, $catId);

$PAGE_TITLE = 'Categoria ' . (int)$cat['position'] . ' – ' . $cat['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="task-header">
    <div class="breadcrumb">
        <a href="<?= url('/dashboard.php') ?>">← Dashboard</a>
    </div>
    <h1>Categoria <?= (int)$cat['position'] ?> – <?= e($cat['title']) ?></h1>
    <p class="intro"><?= nl2br(e($cat['intro_text'])) ?></p>
    <p class="text-muted" style="margin-top:10px;">
        <strong>Progres:</strong> <?= (int)$prog['done'] ?> / <?= (int)$prog['total'] ?> task-uri finalizate
    </p>
</div>

<div class="task-list">
    <?php foreach ($tasks as $t):
        $taskId = (int)$t['id'];
        $tp = get_task_progress($teamId, $taskId);
        $done = $tp && $tp['status'] === 'completed';
        $pending = $tp && $tp['status'] === 'pending_validation';
        $unlocked = task_is_unlocked($teamId, $t);
        $isPlaceholder = $t['type'] === 'placeholder';
    ?>
        <div class="task-card <?= $done ? 'completed' : ($unlocked ? '' : 'locked') ?>">
            <div class="flex between items-center" style="flex-wrap:wrap; gap:8px;">
                <div>
                    <div class="task-title">Task <?= (int)$t['position'] ?> – <?= e($t['title']) ?></div>
                </div>
                <?php if ($done): ?>
                    <span class="status-badge badge-completed">Finalizat</span>
                <?php elseif ($pending): ?>
                    <span class="status-badge badge-pending">În validare</span>
                <?php elseif ($isPlaceholder): ?>
                    <span class="status-badge badge-locked">În pregătire</span>
                <?php elseif ($unlocked): ?>
                    <span class="status-badge badge-available">Disponibil</span>
                <?php else: ?>
                    <span class="status-badge badge-locked">Blocat</span>
                <?php endif; ?>
            </div>
            <?php if ($isPlaceholder): ?>
                <button class="btn btn-disabled btn-sm" disabled>În pregătire</button>
            <?php elseif ($done): ?>
                <a href="<?= url('/task.php?id=' . $taskId) ?>" class="btn btn-ghost btn-sm">Vizualizează</a>
            <?php elseif ($pending): ?>
                <a href="<?= url('/task.php?id=' . $taskId) ?>" class="btn btn-accent btn-sm">Vezi statusul</a>
            <?php elseif ($unlocked): ?>
                <a href="<?= url('/task.php?id=' . $taskId) ?>" class="btn btn-primary btn-sm">Începe</a>
            <?php else: ?>
                <button class="btn btn-disabled btn-sm" disabled>Finalizează task-ul anterior</button>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

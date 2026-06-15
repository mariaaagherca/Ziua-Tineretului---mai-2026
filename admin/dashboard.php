<?php
$_active = 'dashboard';
$PAGE_TITLE = 'Dashboard';
require __DIR__ . '/_head.php';
require_once __DIR__ . '/../includes/db.php';

$totalTeams = (int)db()->query('SELECT COUNT(*) FROM teams')->fetchColumn();
$totalMembers = (int)db()->query('SELECT COUNT(*) FROM members')->fetchColumn();

// Echipe care au finalizat toate categoriile active
$cats = db()->query('SELECT id FROM categories WHERE is_active=1')->fetchAll();
$activeIds = array_map(fn($c) => (int)$c['id'], $cats);
$completedAll = 0;
foreach (db()->query('SELECT id FROM teams') as $t) {
    $allDone = !empty($activeIds);
    foreach ($activeIds as $cid) {
        if (!category_is_completed((int)$t['id'], $cid)) { $allDone = false; break; }
    }
    if ($allDone) $completedAll++;
}

// Validari in asteptare
$pendingVal = (int)db()->query("SELECT COUNT(*) FROM task_progress WHERE status='pending_validation'")->fetchColumn();
?>

<h1 style="color:var(--primary);">Dashboard administrator</h1>
<p class="text-muted">Bun venit, <?= e(current_admin_username()) ?>!</p>

<div class="stat-grid">
    <div class="stat-card"><div class="num"><?= $totalTeams ?></div><div class="lbl">Echipe înscrise</div></div>
    <div class="stat-card"><div class="num"><?= $totalMembers ?></div><div class="lbl">Participanți totali</div></div>
    <div class="stat-card"><div class="num"><?= $completedAll ?></div><div class="lbl">Echipe care au finalizat tot</div></div>
</div>

<?php if ($pendingVal > 0): ?>
    <div class="alert alert-warn">
        <strong>Atenție:</strong> sunt <?= $pendingVal ?> imagini în așteptarea validării.
        <a href="<?= url('/admin/validari.php') ?>">Mergi la validări →</a>
    </div>
<?php endif; ?>

<div class="card">
    <h3>Acțiuni rapide</h3>
    <div class="bottom-actions">
        <a href="<?= url('/admin/echipe.php') ?>" class="btn btn-primary">Vezi echipele</a>
        <a href="<?= url('/admin/participanti.php') ?>" class="btn btn-ghost">Vezi participanții</a>
        <a href="<?= url('/admin/validari.php') ?>" class="btn btn-accent">Validări (<?= $pendingVal ?>)</a>
    </div>
</div>

<?php require __DIR__ . '/_foot.php'; ?>

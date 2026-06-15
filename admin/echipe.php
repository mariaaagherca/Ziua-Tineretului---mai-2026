<?php
$_active = 'echipe';
$PAGE_TITLE = 'Echipe';
require __DIR__ . '/_head.php';
require_once __DIR__ . '/../includes/db.php';

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM teams';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE name LIKE ?';
    $params[] = '%' . $q . '%';
}
$sql .= ' ORDER BY created_at DESC';
$st = db()->prepare($sql);
$st->execute($params);
$teams = $st->fetchAll();

$totalCats = (int)db()->query('SELECT COUNT(*) FROM categories WHERE is_active=1')->fetchColumn();
?>
<h1 style="color:var(--primary);">Echipe înscrise</h1>

<form method="get" class="card" style="display:flex; gap:10px; align-items:flex-end;">
    <div class="form-group" style="flex:1; margin-bottom:0;">
        <label>Caută echipă</label>
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Nume echipă...">
    </div>
    <button class="btn btn-primary" type="submit">Caută</button>
    <?php if ($q !== ''): ?><a href="<?= url('/admin/echipe.php') ?>" class="btn btn-ghost">Reset</a><?php endif; ?>
</form>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Nume echipă</th>
                    <th>Telefon</th>
                    <th>Membri</th>
                    <th>Progres</th>
                    <th>Înscrisă la</th>
                    <th>Detalii</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($teams)): ?>
                    <tr><td colspan="6" class="text-center text-muted" style="padding:20px;">Nicio echipă înregistrată.</td></tr>
                <?php else: foreach ($teams as $t):
                    $tid = (int)$t['id'];
                    $members = get_team_members($tid);
                    $ovr = teams_overall_progress($tid);
                ?>
                    <tr>
                        <td><strong><?= e($t['name']) ?></strong></td>
                        <td><?= e($t['phone']) ?></td>
                        <td><?= count($members) ?></td>
                        <td><?= (int)$ovr['done'] ?> / <?= (int)$ovr['total'] ?></td>
                        <td><?= fmt_dt($t['created_at']) ?></td>
                        <td><a class="btn btn-ghost btn-sm" href="<?= url('/admin/echipa.php?id=' . $tid) ?>">Vezi</a></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/_foot.php'; ?>

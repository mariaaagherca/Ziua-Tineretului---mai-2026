<?php
$_active = 'part';
$PAGE_TITLE = 'Participanți';
require __DIR__ . '/_head.php';
require_once __DIR__ . '/../includes/db.php';

$sort = $_GET['sort'] ?? 'name';
switch ($sort) {
    case 'parish':
        $orderSql = 'm.parish ASC, m.last_name ASC, m.first_name ASC';
        break;
    case 'team':
        $orderSql = 't.name ASC, m.position ASC';
        break;
    default:
        $orderSql = 'm.last_name ASC, m.first_name ASC';
}

$rows = db()->query("
    SELECT m.*, t.name AS team_name
    FROM members m
    JOIN teams t ON t.id = m.team_id
    ORDER BY $orderSql
")->fetchAll();
?>
<h1 style="color:var(--primary);">Participanți</h1>
<p class="text-muted">Total: <?= count($rows) ?> participanți</p>

<div class="bottom-actions" style="margin-bottom:14px;">
    <a class="btn <?= $sort==='name'?'btn-primary':'btn-ghost' ?> btn-sm" href="?sort=name">Alfabetic</a>
    <a class="btn <?= $sort==='parish'?'btn-primary':'btn-ghost' ?> btn-sm" href="?sort=parish">După parohie</a>
    <a class="btn <?= $sort==='team'?'btn-primary':'btn-ghost' ?> btn-sm" href="?sort=team">După echipă</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>#</th><th>Nume</th><th>Prenume</th><th>Vârstă</th><th>Parohie</th><th>Echipă</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($r['last_name']) ?></td>
                    <td><?= e($r['first_name']) ?></td>
                    <td><?= (int)$r['age'] ?></td>
                    <td><?= e($r['parish']) ?></td>
                    <td><a href="<?= url('/admin/echipa.php?id=' . (int)$r['team_id']) ?>"><?= e($r['team_name']) ?></a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="text-center text-muted" style="padding:20px;">Niciun participant.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/_foot.php'; ?>

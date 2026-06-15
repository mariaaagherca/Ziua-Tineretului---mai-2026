<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_team();

$pdo = db();
$teams = $pdo->query('SELECT id, name, created_at FROM teams')->fetchAll();

// Calculeaza pentru fiecare echipa: numar categorii finalizate + ora ultimei finalizari
$rows = [];
foreach ($teams as $t) {
    $tid = (int)$t['id'];
    $ovr = teams_overall_progress($tid);
    // Ora ultimei finalizari de task
    $st = $pdo->prepare(
        'SELECT MAX(completed_at) AS last_done
         FROM task_progress
         WHERE team_id=? AND status="completed"'
    );
    $st->execute([$tid]);
    $row = $st->fetch();
    $lastDone = $row ? $row['last_done'] : null;

    $rows[] = [
        'id'         => $tid,
        'name'       => $t['name'],
        'done'       => (int)$ovr['done'],
        'total'      => (int)$ovr['total'],
        'last_done'  => $lastDone,
    ];
}

// Sortare: progres DESC, apoi ora ultimei finalizari ASC (mai rapid = mai sus)
usort($rows, function ($a, $b) {
    if ($a['done'] !== $b['done']) return $b['done'] - $a['done'];
    if ($a['last_done'] === null && $b['last_done'] === null) return 0;
    if ($a['last_done'] === null) return 1;
    if ($b['last_done'] === null) return -1;
    return strcmp($a['last_done'], $b['last_done']);
});

$myTeamId = current_team_id();

$PAGE_TITLE = 'Top echipe';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
    <h2 style="margin-top:0;">Top echipe</h2>
    <p class="text-muted">Sortare după număr de categorii finalizate, iar la egalitate, după ora finalizării (mai rapid = mai sus).</p>

    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>#</th><th>Echipă</th><th>Progres</th><th>Ultimă finalizare</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
                <tr <?= $r['id'] === $myTeamId ? 'style="background:#fdf3e0;font-weight:600;"' : '' ?>>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($r['name']) ?><?= $r['id'] === $myTeamId ? ' <span class="status-badge badge-available">tu</span>' : '' ?></td>
                    <td><?= $r['done'] ?> / <?= $r['total'] ?></td>
                    <td><?= $r['last_done'] ? fmt_dt($r['last_done']) : '—' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
                <tr><td colspan="4" class="text-muted text-center" style="padding:20px;">Nicio echipă încă.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

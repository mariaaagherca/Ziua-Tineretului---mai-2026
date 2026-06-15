<?php
$_active = 'val';
$PAGE_TITLE = 'Validări';
require __DIR__ . '/_head.php';
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tpId = (int)$_POST['tp_id'];
    $action = $_POST['action'] ?? '';
    if ($action === 'approve') {
        $st = db()->prepare("UPDATE task_progress SET status='completed', completed_at=NOW() WHERE id=?");
        $st->execute([$tpId]);
    } elseif ($action === 'reject') {
        $st = db()->prepare("UPDATE task_progress SET status='in_progress', image_path=NULL WHERE id=?");
        $st->execute([$tpId]);
    }
    header('Location: ' . url('/admin/validari.php'));
    exit;
}

$rows = db()->query("
    SELECT tp.*, t.name AS team_name, ta.title AS task_title, ta.type AS task_type
    FROM task_progress tp
    JOIN teams t ON t.id = tp.team_id
    JOIN tasks ta ON ta.id = tp.task_id
    WHERE tp.status='pending_validation'
    ORDER BY tp.started_at ASC
")->fetchAll();

function is_video_file(string $name): bool {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return in_array($ext, ['mp4','mov','avi','webm','3gp','mkv','m4v'], true);
}
?>
<h1 style="color:var(--primary);">Validări</h1>
<p class="text-muted">Imagini încărcate care așteaptă aprobare. Total: <?= count($rows) ?></p>

<?php if (empty($rows)): ?>
    <div class="card text-center"><em>Nimic de validat momentan.</em></div>
<?php endif; ?>

<?php foreach ($rows as $r): ?>
    <div class="card">
        <div class="flex between items-center" style="flex-wrap:wrap; gap:8px;">
            <div>
                <strong>Echipa:</strong> <a href="<?= url('/admin/echipa.php?id=' . (int)$r['team_id']) ?>"><?= e($r['team_name']) ?></a><br>
                <small class="text-muted">Task: <?= e($r['task_title']) ?> · Încărcat: <?= fmt_dt($r['started_at']) ?></small>
            </div>
        </div>
        <?php if ($r['image_path']): ?>
            <?php if ($r['task_type'] === 'video' || is_video_file($r['image_path'])): ?>
                <video controls preload="metadata" style="max-width:100%; max-height:400px; border-radius:10px; margin:12px 0; display:block;">
                    <source src="<?= UPLOAD_URL . '/' . e($r['image_path']) ?>">
                    Browserul tău nu suportă redarea video.
                </video>
            <?php else: ?>
                <img class="image-preview" src="<?= UPLOAD_URL . '/' . e($r['image_path']) ?>" alt="Imagine de validat">
            <?php endif; ?>
        <?php endif; ?>
        <div class="bottom-actions">
            <form method="post">
                <input type="hidden" name="tp_id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="action" value="approve">
                <button class="btn btn-success" type="submit">Aprobă</button>
            </form>
            <form method="post" onsubmit="return confirm('Respingi imaginea? Echipa va trebui să încarce alta.');">
                <input type="hidden" name="tp_id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <button class="btn btn-danger" type="submit">Respinge</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/_foot.php'; ?>

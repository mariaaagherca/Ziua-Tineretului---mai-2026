<?php
/**
 * TASK IMAGE - selfie + validare admin
 * Variabile: $teamId, $taskId, $task, $cat, $tp
 */

$message = '';
$messageType = '';
$completed = $tp['status'] === 'completed';
$pending = $tp['status'] === 'pending_validation';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$completed && !$pending) {
    if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $message = 'Vă rugăm încărcați o imagine.';
        $messageType = 'error';
    } else {
        $f = $_FILES['image'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic'];
        $info = @getimagesize($f['tmp_name']);
        $mime = $info ? $info['mime'] : ($f['type'] ?? '');
        if (!isset($allowed[$mime])) {
            $message = 'Format imagine neacceptat. Folosiți JPG, PNG sau WebP.';
            $messageType = 'error';
        } elseif ($f['size'] > 10 * 1024 * 1024) {
            $message = 'Imaginea este prea mare (max 10 MB).';
            $messageType = 'error';
        } else {
            // Sigur: extensie noua, nume randomizat
            if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
            $ext = $allowed[$mime];
            $fname = 'team' . $teamId . '_task' . $taskId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = UPLOAD_DIR . '/' . $fname;
            if (!move_uploaded_file($f['tmp_name'], $dest)) {
                $message = 'Nu am putut salva imaginea. Reîncercați.';
                $messageType = 'error';
            } else {
                @chmod($dest, 0644);
                $st = db()->prepare(
                    'UPDATE task_progress
                     SET image_path=?, status="pending_validation"
                     WHERE team_id=? AND task_id=?'
                );
                $st->execute([$fname, $teamId, $taskId]);
                header('Location: ' . url('/task.php?id=' . $taskId));
                exit;
            }
        }
    }
}

// reload tp
$tp = ensure_task_progress($teamId, $taskId);
$completed = $tp['status'] === 'completed';
$pending = $tp['status'] === 'pending_validation';

$PAGE_TITLE = 'Task – ' . $task['title'];
require __DIR__ . '/../includes/header.php';
?>
<div class="task-header">
    <div class="breadcrumb">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>">← Înapoi la categorie</a>
    </div>
    <h1>Task <?= (int)$task['position'] ?> – <?= e($task['title']) ?></h1>
    <p class="intro"><?= nl2br(e($task['intro_text'])) ?></p>
</div>

<?php if (!empty($task['image_url'])): ?>
    <div class="card text-center">
        <p class="text-muted" style="margin-top:0;">Imagine de referință:</p>
        <img src="<?= url('/assets/images/' . e($task['image_url'])) ?>"
             alt="Imagine de referință"
             style="max-width:100%; max-height:360px; margin:0 auto; border-radius:10px;"
             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
        <small style="display:none; color:var(--text-muted);">(imagine indisponibilă - căutați manual)</small>
    </div>
<?php endif; ?>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($completed): ?>
    <div class="alert alert-success">
        <strong>Task finalizat!</strong> Imaginea voastră a fost validată.
    </div>
    <?php if ($tp['image_path']): ?>
        <img class="image-preview" src="<?= UPLOAD_URL . '/' . e($tp['image_path']) ?>" alt="Selfie">
    <?php endif; ?>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
        <?php
        $st = db()->prepare('SELECT id FROM tasks WHERE category_id=? AND position>? ORDER BY position ASC LIMIT 1');
        $st->execute([$cat['id'], $task['position']]);
        $next = $st->fetch();
        if ($next): ?>
            <a href="<?= url('/task.php?id=' . $next['id']) ?>" class="btn btn-primary">Task-ul următor →</a>
        <?php endif; ?>
    </div>
<?php elseif ($pending): ?>
    <div class="alert alert-warn">
        <strong>În așteptare.</strong> Imaginea a fost încărcată cu succes. Așteptați validarea
        din partea admin-ului pentru a putea trece mai departe (nu va dura mai mult de câteva minute).
    </div>
    <?php if ($tp['image_path']): ?>
        <img class="image-preview" src="<?= UPLOAD_URL . '/' . e($tp['image_path']) ?>" alt="Selfie">
    <?php endif; ?>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
        <button class="btn btn-primary" onclick="location.reload()">Reîncarcă</button>
    </div>
<?php else: ?>
    <div class="card">
        <form method="post" enctype="multipart/form-data" novalidate>
            <div class="form-group">
                <label for="image">Selfie cu echipa</label>
                <input type="file" id="image" name="image" accept="image/*" capture="environment" required>
                <span class="hint">JPG, PNG sau WebP. Maxim 10 MB.</span>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Încarcă imaginea</button>
        </form>
    </div>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

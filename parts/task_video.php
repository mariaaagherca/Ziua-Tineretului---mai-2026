<?php
/**
 * TASK VIDEO - upload videoclip + validare admin
 * Variabile: $teamId, $taskId, $task, $cat, $tp
 */

$message = '';
$messageType = '';
$completed = $tp['status'] === 'completed';
$pending = $tp['status'] === 'pending_validation';

// Marime maxima 100 MB
$MAX_VIDEO_BYTES = 100 * 1024 * 1024;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$completed && !$pending) {
    if (empty($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        $err = $_FILES['video']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            $message = 'Videoclipul este prea mare. Filmați mai scurt sau folosiți rezoluție mai mică.';
        } else {
            $message = 'Vă rugăm încărcați un videoclip.';
        }
        $messageType = 'error';
    } else {
        $f = $_FILES['video'];
        $allowed = [
            'video/mp4'        => 'mp4',
            'video/quicktime'  => 'mov',
            'video/x-msvideo'  => 'avi',
            'video/webm'       => 'webm',
            'video/3gpp'       => '3gp',
            'video/x-matroska' => 'mkv',
        ];
        // mime type vine de la browser/PHP — pe unele telefoane poate fi blank
        $mime = $f['type'] ?? '';
        if (!isset($allowed[$mime])) {
            // fallback dupa extensie
            $extOrig = strtolower(pathinfo($f['name'] ?? '', PATHINFO_EXTENSION));
            $extMap = ['mp4'=>'mp4','mov'=>'mov','avi'=>'avi','webm'=>'webm','3gp'=>'3gp','mkv'=>'mkv','m4v'=>'mp4'];
            if (isset($extMap[$extOrig])) {
                $ext = $extMap[$extOrig];
            } else {
                $message = 'Format video neacceptat. Folosiți MP4, MOV, WebM sau 3GP.';
                $messageType = 'error';
                $ext = null;
            }
        } else {
            $ext = $allowed[$mime];
        }

        if ($ext !== null) {
            if ($f['size'] > $MAX_VIDEO_BYTES) {
                $message = 'Videoclipul este prea mare (max 100 MB). Filmați mai scurt.';
                $messageType = 'error';
            } else {
                if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
                $fname = 'team' . $teamId . '_task' . $taskId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = UPLOAD_DIR . '/' . $fname;
                if (!move_uploaded_file($f['tmp_name'], $dest)) {
                    $message = 'Nu am putut salva videoclipul. Reîncercați.';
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

<?php if (!empty($task['extra_text'])): ?>
    <div class="alert alert-info"><?= nl2br(e($task['extra_text'])) ?></div>
<?php endif; ?>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($completed): ?>
    <div class="alert alert-success">
        <strong>Task finalizat!</strong> Videoclipul a fost validat.
    </div>
    <?php if ($tp['image_path']): ?>
        <video controls style="max-width:100%; border-radius:10px; margin:12px 0;">
            <source src="<?= UPLOAD_URL . '/' . e($tp['image_path']) ?>">
            Browserul tău nu suportă redarea video.
        </video>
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
        <strong>În așteptare.</strong> Videoclipul a fost încărcat. Așteptați validarea
        din partea admin-ului pentru a putea trece mai departe.
    </div>
    <?php if ($tp['image_path']): ?>
        <video controls style="max-width:100%; border-radius:10px; margin:12px 0;">
            <source src="<?= UPLOAD_URL . '/' . e($tp['image_path']) ?>">
        </video>
    <?php endif; ?>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
        <button class="btn btn-primary" onclick="location.reload()">Reîncarcă</button>
    </div>
<?php else: ?>
    <div class="card">
        <form method="post" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= $MAX_VIDEO_BYTES ?>">
            <div class="form-group">
                <label for="video">Videoclip</label>
                <input type="file" id="video" name="video" accept="video/*" capture="environment" required>
                <span class="hint">MP4, MOV, WebM sau 3GP. Maxim 100 MB. Filmați scurt (10–30s) ca să se încarce repede.</span>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Încarcă videoclipul</button>
        </form>
    </div>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

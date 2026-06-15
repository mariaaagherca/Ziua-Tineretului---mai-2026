<?php
/**
 * TASK TEXT - raspuns cu casuta de text + 3 incercari + penalizare 5 min + indiciu
 *
 * Variabile disponibile: $teamId, $taskId, $task, $cat, $tp
 */

$message = '';
$messageType = '';
$showHint = false;
$completed = $tp['status'] === 'completed';
$penaltySec = penalty_remaining_seconds($tp['penalty_until']);
$attempts = (int)$tp['attempts'];
$maxAttempts = (int)$task['max_attempts'];
$canAnswer = !$completed && $penaltySec === 0;

// Hint apare DUPA ce a expirat penalizarea (a trecut prin cele 5 min) si user-ul a depasit incercarile
$hintAvailable = !$completed && $attempts >= $maxAttempts && $penaltySec === 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canAnswer) {
    $given = trim((string)($_POST['answer'] ?? ''));
    if ($given === '') {
        $message = 'Vă rugăm scrieți un răspuns.';
        $messageType = 'error';
    } else {
    if (check_text_answer($given, $task['accepted_answers'])) {

    // marcheaza ca finalizat
    $st = db()->prepare(
        'UPDATE task_progress 
         SET status="completed", answer_text=?, completed_at=NOW(), penalty_until=NULL
         WHERE team_id=? AND task_id=?'
    );
    $st->execute([$given, $teamId, $taskId]);

    // 🔥 DACA E CATEGORIA 4 → FINAL
    if ((int)$cat['position'] === 4) {
        header('Location: ' . url('/winner.php'));
        exit;
    }

    // normal flow pentru restul
    header('Location: ' . url('/task.php?id=' . $taskId . '&done=1'));
    exit;
}    
    else {
            // Gresit
            $newAttempts = $attempts + 1;
            $update = db()->prepare(
                'UPDATE task_progress SET attempts=?, answer_text=? WHERE team_id=? AND task_id=?'
            );
            $update->execute([$newAttempts, $given, $teamId, $taskId]);
            $attempts = $newAttempts;

            if ($newAttempts >= $maxAttempts) {
                set_task_penalty($teamId, $taskId, (int)$task['penalty_seconds']);
                header('Location: ' . url('/task.php?id=' . $taskId));
                exit;
            } else {
                $message = 'Răspuns greșit. Mai aveți ' . ($maxAttempts - $newAttempts) . ' încercări.';
                $messageType = 'error';
            }
        }
    }
    // Refresh task progress dupa update
    $tp = ensure_task_progress($teamId, $taskId);
    if ($tp['status'] === 'completed' && (int)$cat['position'] === 4) {
    header('Location: ' . url('/winner.php'));
    exit;
}
    $penaltySec = penalty_remaining_seconds($tp['penalty_until']);
    $canAnswer = !$completed && $penaltySec === 0;
    $hintAvailable = !$completed && $attempts >= $maxAttempts && $penaltySec === 0;
}

if (!empty($_GET['done'])) {
    $message = 'Felicitări! Răspuns corect.';
    $messageType = 'success';
}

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
        <img src="<?= url('/assets/images/' . e($task['image_url'])) ?>"
             alt="Indiciu vizual"
             style="max-width:100%; max-height:360px; margin:0 auto; border-radius:10px;"
             onerror="this.style.display='none'">
    </div>
<?php endif; ?>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType==='success'?'success':'error' ?>"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($task['extra_text']): ?>
    <div class="terms-box"><?= nl2br(e($task['extra_text'])) ?></div>
<?php endif; ?>

<?php if ($completed): ?>
    <div class="alert alert-success">
        <strong>Task finalizat!</strong> Răspunsul vostru: <em><?= e($tp['answer_text']) ?></em>
    </div>
    <?php if (!empty($task['explanation'])): ?>
        <div class="card">
            <h3 style="color:var(--primary);">Explicație</h3>
            <p><?= nl2br(e($task['explanation'])) ?></p>
        </div>
    <?php endif; ?>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
        <?php
        // Auto-next
        $st = db()->prepare('SELECT id FROM tasks WHERE category_id=? AND position>? ORDER BY position ASC LIMIT 1');
        $st->execute([$cat['id'], $task['position']]);
        $next = $st->fetch();
        if ($next): ?>
            <a href="<?= url('/task.php?id=' . $next['id']) ?>" class="btn btn-primary">Task-ul următor →</a>
        <?php endif; ?>
    </div>
<?php elseif ($penaltySec > 0): ?>
    <div class="penalty-box">
        <div>Penalizare activă. Reveniți în:</div>
        <span class="timer" data-penalty-until="<?= time() + $penaltySec ?>"><?= format_seconds($penaltySec) ?></span>
        <p style="font-size:0.92rem; margin-top:10px; font-weight:400;">
            Penalizarea se menține și dacă reîncărcați pagina.
        </p>
    </div>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
    </div>
<?php else: ?>
    <div class="card">
        <form method="post" novalidate>
            <div class="form-group">
                <label for="answer">Răspunsul tău:</label>
                <input type="text" id="answer" name="answer" required autocomplete="off"
                       <?= $hintAvailable ? '' : '' ?>>
                <span class="hint">Încercări rămase: <?= max(0, $maxAttempts - $attempts) ?> din <?= $maxAttempts ?>.</span>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Trimite răspunsul</button>
        </form>
    </div>

    <?php if ($hintAvailable && !empty($task['hint_text'])): ?>
        <div class="card">
            <h3 style="color:var(--warning); margin-top:0;">Indiciu</h3>
            <p style="font-style:italic; white-space:pre-line;"><?= e($task['hint_text']) ?></p>
        </div>
    <?php endif; ?>

    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

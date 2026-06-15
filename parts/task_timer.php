<?php
/**
 * TASK TIMER - cronometru obligatoriu, dupa care echipa scrie o stare/cuvant.
 * Variabile: $teamId, $taskId, $task, $cat, $tp
 */

$completed = $tp['status'] === 'completed';
$timerSeconds = max(10, (int)($task['timer_seconds'] ?? 120));

// La prima accesare, salvam un "started_at" persistent in answer_text temporar (formatul: "TIMER:<unixstart>")
// daca nu exista deja
$startedAt = null;
if (!empty($tp['answer_text']) && strpos($tp['answer_text'], 'TIMER:') === 0) {
    $startedAt = (int)substr($tp['answer_text'], 6);
}

if (!$completed && $startedAt === null) {
    $startedAt = time();
    $st = db()->prepare('UPDATE task_progress SET answer_text=? WHERE team_id=? AND task_id=?');
    $st->execute(['TIMER:' . $startedAt, $teamId, $taskId]);
}

$elapsed = $startedAt ? max(0, time() - $startedAt) : 0;
$remaining = max(0, $timerSeconds - $elapsed);
$timerExpired = $remaining === 0;

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$completed && $timerExpired) {
    $given = trim((string)($_POST['answer'] ?? ''));
    if ($given === '') {
        $message = 'Vă rugăm scrieți o stare, un cuvânt sau un gând.';
        $messageType = 'error';
    } else {
        $st = db()->prepare(
            'UPDATE task_progress SET status="completed", answer_text=?, completed_at=NOW(), penalty_until=NULL
             WHERE team_id=? AND task_id=?'
        );
        $st->execute([$given, $teamId, $taskId]);
        header('Location: ' . url('/task.php?id=' . $taskId));
        exit;
    }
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

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($completed): ?>
    <div class="alert alert-success">
        <strong>Task finalizat!</strong> Răspunsul vostru:
        <em><?= e($tp['answer_text']) ?></em>
    </div>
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
<?php elseif (!$timerExpired): ?>
    <div class="penalty-box" style="background:#eef3fb; border-color:#c6d8ee; color:var(--primary);">
        <div>Reflectați. Mai aveți:</div>
        <span class="timer" data-penalty-until="<?= time() + $remaining ?>" style="color:var(--primary);">
            <?= format_seconds($remaining) ?>
        </span>
        <p style="font-size:0.92rem; margin-top:10px; font-weight:400;">
            Pagina se va reîncărca automat când timpul expiră.<br>
            Cronometrul rulează chiar dacă închideți pagina.
        </p>
    </div>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
    </div>
<?php else: ?>
    <div class="alert alert-success">
        <strong>Timpul s-a scurs.</strong> Acum scrieți starea, cuvântul sau gândul vostru.
    </div>
    <div class="card">
        <form method="post" novalidate>
            <div class="form-group">
                <label for="answer">Răspunsul vostru:</label>
                <input type="text" id="answer" name="answer" autocomplete="off" required maxlength="200">
                <span class="hint">Orice răspuns este acceptat. Scrieți ce ați simțit / gândit / observat.</span>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Trimite și finalizează</button>
        </form>
    </div>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * TASK QUIZ - cate o intrebare pe pagina, penalizare 1 min/raspuns gresit
 * Variabile: $teamId, $taskId, $task, $cat, $tp
 */

$completed = $tp['status'] === 'completed';
$questions = get_questions_by_task($taskId);

if (empty($questions)) {
    require __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-warn">Quiz-ul nu are întrebări configurate.</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// Gaseste prima intrebare nerezolvata
$current = null;
$currentIdx = 0;
$totalQ = count($questions);
$doneQ = 0;
foreach ($questions as $i => $q) {
    $qp = get_question_progress($teamId, (int)$q['id']);
    if ($qp && $qp['is_correct']) { $doneQ++; continue; }
    if ($current === null) { $current = $q; $currentIdx = $i; }
}

// Daca nu mai e niciuna nerezolvata -> finalizeaza task-ul
if ($current === null && !$completed) {
    $st = db()->prepare(
        'UPDATE task_progress SET status="completed", completed_at=NOW(), penalty_until=NULL
         WHERE team_id=? AND task_id=?'
    );
    $st->execute([$teamId, $taskId]);
    header('Location: ' . url('/task.php?id=' . $taskId));
    exit;
}

// Vizualizare cand e finalizat
if ($completed) {
    $PAGE_TITLE = 'Task ' . (int)$task['position'];
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="task-header">
        <div class="breadcrumb">
            <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>">← Înapoi la categorie</a>
        </div>
        <h1>Task <?= (int)$task['position'] ?> – <?= e($task['title']) ?></h1>
        <p class="intro"><?= nl2br(e($task['intro_text'])) ?></p>
    </div>
    <div class="alert alert-success"><strong>Task finalizat!</strong></div>
    <?php foreach ($questions as $i => $q):
        $qp = get_question_progress($teamId, (int)$q['id']);
        $given = $qp ? $qp['answer_given'] : '';
        
        $opts = $q['options_json'] ? json_decode($q['options_json'], true) : null;
    ?>
        <div class="card">
            <h3>Întrebarea <?= $i + 1 ?></h3>
            <p><?= nl2br(e($q['question_text'])) ?></p>
            <?php if ($opts): ?>
                <ul>
                    <?php foreach ($opts as $opt): ?>
                        <li><strong><?= e($opt['key']) ?>)</strong> <?= e($opt['text']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <p><strong>Răspunsul vostru:</strong> <em><?= e($given) ?></em></p>
        </div>
    <?php endforeach; ?>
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
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// Procesare intrebare curenta
$qId = (int)$current['id'];
$qp = ensure_question_progress($teamId, $qId);
$penaltySec = penalty_remaining_seconds($qp['penalty_until']);
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $penaltySec === 0) {
    $given = trim((string)($_POST['answer'] ?? ''));
    $isCorrect = false;
    if ($given === '') {
        $message = 'Vă rugăm dați un răspuns.';
        $messageType = 'error';
    } else {
        if ($current['type'] === 'multiple_choice') {
            // raspuns corect = cheia corecta (A, B, C...)
            $isCorrect = (strtoupper($given) === strtoupper($current['correct_answer']));
        } else {
            // text
            $accepted = $current['accepted_answers'] ?: $current['correct_answer'];
            $isCorrect = check_text_answer($given, $accepted);
        }

        if ($isCorrect) {
            $st = db()->prepare(
                'UPDATE question_progress SET answer_given=?, is_correct=1, completed_at=NOW(), penalty_until=NULL
                 WHERE team_id=? AND question_id=?'
            );
            $st->execute([$given, $teamId, $qId]);
            header('Location: ' . url('/task.php?id=' . $taskId));
            exit;
        } else {
            // Gresit: penalizare + raspuns salvat
            $newAttempts = (int)$qp['attempts'] + 1;
            $until = date('Y-m-d H:i:s', time() + (int)$current['penalty_per_wrong']);
            $st = db()->prepare(
                'UPDATE question_progress SET attempts=?, answer_given=?, penalty_until=?
                 WHERE team_id=? AND question_id=?'
            );
            $st->execute([$newAttempts, $given, $until, $teamId, $qId]);
            header('Location: ' . url('/task.php?id=' . $taskId));
            exit;
        }
    }
}

// Reload progress
$qp = ensure_question_progress($teamId, $qId);
$penaltySec = penalty_remaining_seconds($qp['penalty_until']);

$PAGE_TITLE = 'Task ' . (int)$task['position'];
require __DIR__ . '/../includes/header.php';
$opts = $current['options_json'] ? json_decode($current['options_json'], true) : null;
?>
<div class="task-header">
    <div class="breadcrumb">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>">← Înapoi la categorie</a>
    </div>
<h1>Task <?= (int)$task['position'] ?></h1>
    <?php if ($currentIdx === 0 && (int)$qp['attempts'] === 0): ?>
        <p class="intro"><?= nl2br(e($task['intro_text'])) ?></p>
    <?php endif; ?>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($penaltySec > 0): ?>
    <div class="penalty-box">
        <div>Răspuns greșit. Penalizare:</div>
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
        <p class="q-counter">Întrebarea <?= $currentIdx + 1 ?> din <?= $totalQ ?></p>
        <h3 style="margin-top:0;"><?= nl2br(e($current['question_text'])) ?></h3>
        <form method="post" novalidate>
            <?php if ($opts): ?>
                <div class="quiz-options">
                    <?php foreach ($opts as $opt): ?>
                        <label class="quiz-option">
                            <input type="radio" name="answer" value="<?= e($opt['key']) ?>" required>
                            <strong><?= e($opt['key']) ?>)</strong> <?= e($opt['text']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="form-group">
                    <input type="text" name="answer" autocomplete="off" required>
                    <?php if ((int)$qp['attempts'] >= 1 && !empty($current['hint_text'])): ?>
                        <span class="hint"><strong>Indiciu:</strong> <?= e($current['hint_text']) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary btn-block">Trimite răspunsul</button>
        </form>
    </div>
    <div class="bottom-actions">
        <a href="<?= url('/categorie.php?id=' . $cat['id']) ?>" class="btn btn-ghost">Înapoi la categorie</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

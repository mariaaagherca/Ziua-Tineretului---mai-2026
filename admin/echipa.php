<?php
$_active = 'echipe';
$PAGE_TITLE = 'Detalii echipă';
require __DIR__ . '/_head.php';
require_once __DIR__ . '/../includes/db.php';

$tid = (int)($_GET['id'] ?? 0);
$team = get_team($tid);
if (!$team) { echo '<div class="alert alert-error">Echipa nu există.</div>'; require __DIR__ . '/_foot.php'; exit; }

// Actiuni admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_task_completed') {
        $taskId = (int)$_POST['task_id'];
        $st = db()->prepare(
            "INSERT INTO task_progress (team_id,task_id,status,completed_at)
             VALUES (?,?,'completed',NOW())
             ON DUPLICATE KEY UPDATE status='completed', completed_at=NOW(), penalty_until=NULL"
        );
        $st->execute([$tid, $taskId]);
    } elseif ($action === 'mark_task_pending') {
        // re-deschide
        $taskId = (int)$_POST['task_id'];
        $st = db()->prepare(
            "UPDATE task_progress SET status='in_progress', completed_at=NULL WHERE team_id=? AND task_id=?"
        );
        $st->execute([$tid, $taskId]);
    } elseif ($action === 'mark_question_correct') {
        $qid = (int)$_POST['question_id'];
        $st = db()->prepare(
            "INSERT INTO question_progress (team_id,question_id,is_correct,completed_at,answer_given)
             VALUES (?,?,1,NOW(),'[admin override]')
             ON DUPLICATE KEY UPDATE is_correct=1, completed_at=NOW(), penalty_until=NULL"
        );
        $st->execute([$tid, $qid]);
    } elseif ($action === 'clear_penalty') {
        $taskId = (int)$_POST['task_id'];
        $st = db()->prepare("UPDATE task_progress SET penalty_until=NULL, attempts=0 WHERE team_id=? AND task_id=?");
        $st->execute([$tid, $taskId]);
        $st = db()->prepare("UPDATE question_progress qp JOIN questions q ON q.id=qp.question_id SET qp.penalty_until=NULL WHERE qp.team_id=? AND q.task_id=?");
        $st->execute([$tid, $taskId]);
    } elseif ($action === 'mark_category_completed') {
        $catId = (int)$_POST['category_id'];
        $tasks = get_tasks_by_category($catId);
        $st = db()->prepare(
            "INSERT INTO task_progress (team_id,task_id,status,completed_at)
             VALUES (?,?,'completed',NOW())
             ON DUPLICATE KEY UPDATE status='completed', completed_at=NOW(), penalty_until=NULL"
        );
        foreach ($tasks as $t) {
            if ($t['type'] === 'placeholder') continue;
            $st->execute([$tid, (int)$t['id']]);
        }
    }
    header('Location: ' . url('/admin/echipa.php?id=' . $tid));
    exit;
}

$members = get_team_members($tid);
$cats = get_categories();
$ovr = teams_overall_progress($tid);
?>
<div class="card">
    <a href="<?= url('/admin/echipe.php') ?>">← Înapoi la lista echipe</a>
    <h1 style="color:var(--primary); margin:8px 0;"><?= e($team['name']) ?></h1>
    <p class="text-muted">Înscrisă la: <?= fmt_dt($team['created_at']) ?></p>
    <table class="data" style="margin-top:10px;">
        <tr><th>Username</th><td><?= e($team['name']) ?></td></tr>
        <tr><th>Parolă</th><td>
            <span id="pwdSpan" data-real="<?= e($team['password_plain']) ?>" data-hidden="1">••••••</span>
            <button class="pwd-toggle" data-target="pwdSpan" type="button">Afișează</button>
        </td></tr>
        <tr><th>Telefon</th><td><?= e($team['phone']) ?></td></tr>
        <tr><th>Progres general</th><td><?= (int)$ovr['done'] ?> / <?= (int)$ovr['total'] ?> categorii</td></tr>
    </table>
</div>

<div class="card">
    <h3>Membrii echipei</h3>
    <table class="data">
        <thead><tr><th>#</th><th>Nume</th><th>Prenume</th><th>Vârstă</th><th>Parohie</th></tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
            <tr>
                <td><?= (int)$m['position'] ?></td>
                <td><?= e($m['last_name']) ?></td>
                <td><?= e($m['first_name']) ?></td>
                <td><?= (int)$m['age'] ?></td>
                <td><?= e($m['parish']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php foreach ($cats as $cat):
    if (!$cat['is_active']) continue;
    $catId = (int)$cat['id'];
    $tasks = get_tasks_by_category($catId);
?>
    <div class="card">
        <div class="flex between items-center" style="flex-wrap:wrap; gap:8px;">
            <h3 style="margin:0;">Categoria <?= (int)$cat['position'] ?> – <?= e($cat['title']) ?></h3>
            <form method="post" onsubmit="return confirm('Marchezi întreaga categorie ca fiind finalizată?');">
                <input type="hidden" name="action" value="mark_category_completed">
                <input type="hidden" name="category_id" value="<?= $catId ?>">
                <button class="btn btn-success btn-sm" type="submit">Marchează categoria ca finalizată</button>
            </form>
        </div>
        <table class="data" style="margin-top:10px;">
            <thead><tr><th>Task</th><th>Status</th><th>Răspuns</th><th>Finalizat la</th><th>Acțiuni</th></tr></thead>
            <tbody>
            <?php foreach ($tasks as $t):
                $taskId = (int)$t['id'];
                $tp = get_task_progress($tid, $taskId);
                $status = $tp['status'] ?? '—';
                $penaltyLeft = $tp ? penalty_remaining_seconds($tp['penalty_until']) : 0;
            ?>
                <tr>
                    <td><strong><?= (int)$t['position'] ?>. <?= e($t['title']) ?></strong>
                        <br><span class="text-muted" style="font-size:0.82rem;"><?= e($t['type']) ?></span>
                    </td>
                    <td>
                        <?php if ($status === 'completed'): ?><span class="status-badge badge-completed">Finalizat</span>
                        <?php elseif ($status === 'pending_validation'): ?><span class="status-badge badge-pending">Validare</span>
                        <?php elseif ($status === 'in_progress'): ?><span class="status-badge badge-progress">În curs</span>
                        <?php else: ?><span class="status-badge badge-locked">—</span><?php endif; ?>
                        <?php if ($penaltyLeft > 0): ?>
                            <br><small style="color:var(--warning);">Penalizare: <?= format_seconds($penaltyLeft) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (($t['type'] === 'image' || $t['type'] === 'video') && $tp && $tp['image_path']): ?>
                            <a href="<?= UPLOAD_URL . '/' . e($tp['image_path']) ?>" target="_blank">
                                Vezi <?= $t['type'] === 'video' ? 'videoclip' : 'imagine' ?>
                            </a>
                        <?php elseif ($t['type'] === 'timer' && $tp && $tp['answer_text'] && strpos($tp['answer_text'], 'TIMER:') !== 0): ?>
                            <em><?= e(mb_substr($tp['answer_text'], 0, 80)) ?></em>
                        <?php elseif ($tp && $tp['answer_text'] && strpos($tp['answer_text'], 'TIMER:') !== 0): ?>
                            <em><?= e(mb_substr($tp['answer_text'], 0, 80)) ?></em>
                        <?php elseif ($t['type'] === 'quiz'): ?>
                            <?php
                            $qs = get_questions_by_task($taskId);
                            $doneQ = 0; $totalQ = count($qs);
                            foreach ($qs as $q) {
                                $qp = get_question_progress($tid, (int)$q['id']);
                                if ($qp && $qp['is_correct']) $doneQ++;
                            }
                            echo "$doneQ / $totalQ întrebări";
                            ?>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?= $tp && $tp['completed_at'] ? fmt_dt($tp['completed_at']) : '—' ?></td>
                    <td>
                        <?php if ($status !== 'completed' && $t['type'] !== 'placeholder'): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="mark_task_completed">
                                <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                <button class="btn btn-success btn-sm" type="submit">Marchează finalizat</button>
                            </form>
                        <?php else: ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="mark_task_pending">
                                <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                <button class="btn btn-ghost btn-sm" type="submit" onclick="return confirm('Re-deschide task-ul?')">Re-deschide</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($penaltyLeft > 0 || ($tp && $tp['attempts'] > 0)): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="clear_penalty">
                                <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                <button class="btn btn-ghost btn-sm" type="submit">Resetează penalizare</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($t['type'] === 'quiz'):
                    $qs = get_questions_by_task($taskId);
                    foreach ($qs as $q):
                        $qp = get_question_progress($tid, (int)$q['id']);
                ?>
                    <tr>
                        <td colspan="5" style="background:#fafbfd; padding:8px 14px;">
                            <small><strong>Q<?= (int)$q['position'] ?>:</strong> <?= e(mb_substr($q['question_text'], 0, 80)) ?>...</small>
                            <?php if ($qp && $qp['is_correct']): ?>
                                <span class="status-badge badge-completed">Corect</span>
                            <?php else: ?>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="action" value="mark_question_correct">
                                    <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                                    <button class="btn btn-success btn-sm" type="submit">Marchează corect</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($qp && $qp['answer_given']): ?>
                                <small class="text-muted">— Ultim răspuns: <em><?= e($qp['answer_given']) ?></em> · încercări: <?= (int)$qp['attempts'] ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/_foot.php'; ?>

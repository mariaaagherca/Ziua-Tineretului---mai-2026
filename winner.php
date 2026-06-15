<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_team();

$teamId = current_team_id();

// ora finalizarii
$st = db()->prepare("
    SELECT completed_at 
    FROM task_progress tp
    JOIN tasks t ON t.id = tp.task_id
    JOIN categories c ON c.id = t.category_id
    WHERE tp.team_id = ? AND c.position = 4
    LIMIT 1
");
$st->execute([$teamId]);
$row = $st->fetch();

require __DIR__ . '/includes/header.php';
?>

<div class="card text-center">
    <h1>Felicitări! 🎉</h1>
    <p>Ați finalizat toate task-urile.</p>
    <p><strong>Ora finalizării:</strong> <?= fmt_dt($row['completed_at'] ?? null) ?></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
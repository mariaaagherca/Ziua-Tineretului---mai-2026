<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_team();

$teamId = current_team_id();
$taskId = (int)($_GET['id'] ?? 0);
$task = get_task($taskId);
if (!$task) { header('Location: ' . url('/dashboard.php')); exit; }

$cat = get_category((int)$task['category_id']);
if (!$cat) { header('Location: ' . url('/dashboard.php')); exit; }

// Check unlock
if (!task_is_unlocked($teamId, $task)) {
    header('Location: ' . url('/categorie.php?id=' . $cat['id']));
    exit;
}

// Make sure progress entry exists
$tp = ensure_task_progress($teamId, $taskId);

// Routing pe tip
switch ($task['type']) {
    case 'text':
        require __DIR__ . '/parts/task_text.php';
        break;
    case 'image':
        require __DIR__ . '/parts/task_image.php';
        break;
    case 'video':
        require __DIR__ . '/parts/task_video.php';
        break;
    case 'quiz':
        require __DIR__ . '/parts/task_quiz.php';
        break;
    case 'timer':
        require __DIR__ . '/parts/task_timer.php';
        break;
    default:
        header('Location: ' . url('/categorie.php?id=' . $cat['id']));
        exit;
}

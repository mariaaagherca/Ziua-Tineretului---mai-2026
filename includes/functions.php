<?php
require_once __DIR__ . '/db.php';

function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string {
    return BASE_URL . $path;
}

function now_dt(): string {
    return date('Y-m-d H:i:s');
}

/* ============================================================
 * CATEGORII / TASK-URI / PROGRES
 * ============================================================ */

function get_categories(): array {
    return db()->query('SELECT * FROM categories ORDER BY position ASC')->fetchAll();
}

function get_category(int $id): ?array {
    $st = db()->prepare('SELECT * FROM categories WHERE id=?');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function get_category_by_position(int $pos): ?array {
    $st = db()->prepare('SELECT * FROM categories WHERE position=?');
    $st->execute([$pos]);
    $r = $st->fetch();
    return $r ?: null;
}

function get_tasks_by_category(int $catId): array {
    $st = db()->prepare('SELECT * FROM tasks WHERE category_id=? ORDER BY position ASC');
    $st->execute([$catId]);
    return $st->fetchAll();
}

function get_task(int $id): ?array {
    $st = db()->prepare('SELECT * FROM tasks WHERE id=?');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function get_questions_by_task(int $taskId): array {
    $st = db()->prepare('SELECT * FROM questions WHERE task_id=? ORDER BY position ASC');
    $st->execute([$taskId]);
    return $st->fetchAll();
}

function get_question(int $id): ?array {
    $st = db()->prepare('SELECT * FROM questions WHERE id=?');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

/* ============================================================
 * TASK PROGRESS (echipa <-> task)
 * ============================================================ */

function get_task_progress(int $teamId, int $taskId): ?array {
    $st = db()->prepare('SELECT * FROM task_progress WHERE team_id=? AND task_id=?');
    $st->execute([$teamId, $taskId]);
    $r = $st->fetch();
    return $r ?: null;
}

function ensure_task_progress(int $teamId, int $taskId): array {
    $tp = get_task_progress($teamId, $taskId);
    if ($tp) return $tp;
    $st = db()->prepare('INSERT INTO task_progress (team_id,task_id,status,started_at) VALUES (?,?,?,NOW())');
    $st->execute([$teamId, $taskId, 'in_progress']);
    return get_task_progress($teamId, $taskId);
}

function task_is_unlocked(int $teamId, array $task): bool {
    // Un task e disponibil daca toate task-urile anterioare din aceeasi categorie sunt completate.
    if ((int)$task['position'] === 1) return true;
    $st = db()->prepare(
        'SELECT t.id FROM tasks t
         WHERE t.category_id = ? AND t.position < ?
         ORDER BY t.position ASC'
    );
    $st->execute([$task['category_id'], $task['position']]);
    $prevTasks = $st->fetchAll();
    foreach ($prevTasks as $pt) {
        $tp = get_task_progress($teamId, (int)$pt['id']);
        if (!$tp || $tp['status'] !== 'completed') return false;
    }
    return true;
}

function category_is_unlocked(int $teamId, array $category): bool {
    if (!$category['is_active']) return false;
    if ((int)$category['position'] === 1) return true;
    $st = db()->prepare(
        'SELECT id FROM categories WHERE position < ? AND is_active=1 ORDER BY position ASC'
    );
    $st->execute([$category['position']]);
    foreach ($st->fetchAll() as $prev) {
        if (!category_is_completed($teamId, (int)$prev['id'])) return false;
    }
    return true;
}

function category_is_completed(int $teamId, int $catId): bool {
    $tasks = get_tasks_by_category($catId);
    if (empty($tasks)) return false;
    foreach ($tasks as $t) {
        if ($t['type'] === 'placeholder') continue; // placeholder = completed automat
        $tp = get_task_progress($teamId, (int)$t['id']);
        if (!$tp || $tp['status'] !== 'completed') return false;
    }
    return true;
}

function category_progress_count(int $teamId, int $catId): array {
    $tasks = get_tasks_by_category($catId);
    $total = 0; $done = 0;
    foreach ($tasks as $t) {
        if ($t['type'] === 'placeholder') continue;
        $total++;
        $tp = get_task_progress($teamId, (int)$t['id']);
        if ($tp && $tp['status'] === 'completed') $done++;
    }
    return ['done' => $done, 'total' => $total];
}

function teams_overall_progress(int $teamId): array {
    $cats = get_categories();
    $total = count($cats);
    $done  = 0;
    foreach ($cats as $c) {
        if (!$c['is_active']) continue;
        if (category_is_completed($teamId, (int)$c['id'])) $done++;
    }
    return ['done' => $done, 'total' => $total];
}

/* ============================================================
 * PENALIZARI
 * ============================================================ */

function penalty_remaining_seconds(?string $until): int {
    if (!$until) return 0;
    $diff = strtotime($until) - time();
    return $diff > 0 ? $diff : 0;
}

function set_task_penalty(int $teamId, int $taskId, int $seconds, string $hintText = null): void {
    $until = date('Y-m-d H:i:s', time() + $seconds);
    $st = db()->prepare('UPDATE task_progress SET penalty_until=? WHERE team_id=? AND task_id=?');
    $st->execute([$until, $teamId, $taskId]);
}

function set_question_penalty(int $teamId, int $questionId, int $seconds): void {
    $until = date('Y-m-d H:i:s', time() + $seconds);
    $st = db()->prepare(
        'INSERT INTO question_progress (team_id,question_id,attempts,penalty_until)
         VALUES (?,?,1,?)
         ON DUPLICATE KEY UPDATE attempts=attempts+1, penalty_until=VALUES(penalty_until)'
    );
    $st->execute([$teamId, $questionId, $until]);
}

function get_question_progress(int $teamId, int $questionId): ?array {
    $st = db()->prepare('SELECT * FROM question_progress WHERE team_id=? AND question_id=?');
    $st->execute([$teamId, $questionId]);
    $r = $st->fetch();
    return $r ?: null;
}

function ensure_question_progress(int $teamId, int $questionId): array {
    $qp = get_question_progress($teamId, $questionId);
    if ($qp) return $qp;
    $st = db()->prepare('INSERT INTO question_progress (team_id,question_id) VALUES (?,?)');
    $st->execute([$teamId, $questionId]);
    return get_question_progress($teamId, $questionId);
}

/* ============================================================
 * VALIDARE RASPUNS TEXT (case-insensitive)
 * ============================================================ */

function normalize_text(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');
    // Inlocuieste diacriticele romanesti
    $repl = [
        'ă'=>'a','â'=>'a','î'=>'i','ș'=>'s','ț'=>'t',
        'ş'=>'s','ţ'=>'t', // codificare veche
        'Ă'=>'a','Â'=>'a','Î'=>'i','Ș'=>'s','Ț'=>'t',
        'Ş'=>'s','Ţ'=>'t',
    ];
    return strtr($s, $repl);
}

function check_text_answer(string $given, ?string $accepted): bool {
    if (!$accepted) return false;
    $g = normalize_text($given);
    if ($g === '') return false;
    foreach (explode('|', $accepted) as $a) {
        $a = normalize_text($a);
        if ($a !== '' && $a === $g) return true;
    }
    return false;
}

/* ============================================================
 * FORMATARE TIMP
 * ============================================================ */

function format_seconds(int $sec): string {
    if ($sec <= 0) return '00:00';
    $m = floor($sec / 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d', $m, $s);
}

function fmt_dt(?string $dt): string {
    if (!$dt) return '—';
    return date('d.m.Y H:i:s', strtotime($dt));
}

/* ============================================================
 * MEMBRI
 * ============================================================ */

function get_team_members(int $teamId): array {
    $st = db()->prepare('SELECT * FROM members WHERE team_id=? ORDER BY position ASC');
    $st->execute([$teamId]);
    return $st->fetchAll();
}

function get_team(int $id): ?array {
    $st = db()->prepare('SELECT * FROM teams WHERE id=?');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

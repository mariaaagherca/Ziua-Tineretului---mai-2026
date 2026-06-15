<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

if (current_team_id()) { header('Location: ' . url('/dashboard.php')); exit; }

$err = '';
$teamName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teamName = trim($_POST['team_name'] ?? '');
    $pwd      = (string)($_POST['password'] ?? '');

    if ($teamName === '' || $pwd === '') {
        $err = 'Introduceți numele echipei și parola.';
    } else {
        $st = db()->prepare('SELECT * FROM teams WHERE name=?');
        $st->execute([$teamName]);
        $row = $st->fetch();
        if ($row && password_verify($pwd, $row['password_hash'])) {
            login_team((int)$row['id'], $row['name']);
            header('Location: ' . url('/dashboard.php'));
            exit;
        }
        $err = 'Nume de echipă sau parolă incorectă.';
    }
}

$PAGE_TITLE = 'Autentificare – Ziua Tineretului 2026';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:420px; margin:24px auto;">
    <h2 style="text-align:center;">Autentificare</h2>
    <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <div class="form-group">
            <label for="team_name">Nume echipă</label>
            <input type="text" id="team_name" name="team_name" value="<?= e($teamName) ?>"
                   maxlength="<?= TEAM_NAME_MAX ?>" autocomplete="username" required>
        </div>
        <div class="form-group">
            <label for="password">Parolă</label>
            <input type="password" id="password" name="password"
                   maxlength="<?= PASSWORD_MAX ?>" autocomplete="current-password" required>
            <button type="button" class="pwd-toggle" data-target="password" style="margin-top:6px;">Afișează</button>
        </div>
        <button type="submit" class="btn btn-primary btn-block">AUTENTIFICARE</button>
    </form>
    <p class="text-center" style="margin-top:14px;">
        <a href="<?= url('/inscriere.php') ?>">Nu ai cont? Înscrie echipa.</a>
    </p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

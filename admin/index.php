<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

if (current_admin_id()) { header('Location: ' . url('/admin/dashboard.php')); exit; }

$err = '';
$user = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pwd  = (string)($_POST['password'] ?? '');
    if ($user === '' || $pwd === '') {
        $err = 'Completați toate câmpurile.';
    } else {
        $st = db()->prepare('SELECT * FROM admins WHERE username=?');
        $st->execute([$user]);
        $row = $st->fetch();
        if ($row && password_verify($pwd, $row['password_hash'])) {
            login_admin((int)$row['id'], $row['username']);
            header('Location: ' . url('/admin/dashboard.php'));
            exit;
        }
        $err = 'Date de autentificare incorecte.';
    }
}

$PAGE_TITLE = 'Admin – Autentificare';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:420px; margin:30px auto;">
    <h2 style="text-align:center; color: var(--primary-dark);">Acces administrator</h2>
    <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" value="<?= e($user) ?>" autocomplete="username" required>
        </div>
        <div class="form-group">
            <label>Parolă</label>
            <input type="password" name="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">AUTENTIFICARE</button>
    </form>
    <p class="text-center" style="margin-top:14px;">
        <a href="<?= url('/') ?>">← Înapoi la site</a>
    </p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Daca user-ul echipa este deja logat, du-l in dashboard
if (current_team_id()) {
    header('Location: ' . url('/dashboard.php'));
    exit;
}

$PAGE_TITLE = 'Ziua Tineretului – 2 mai 2026';
require __DIR__ . '/includes/header.php';
?>
<section class="home-hero">
    <div class="logo">
        <img src="<?= url('/assets/images/logo.png') ?>" alt="Logo Ziua Tineretului"
             onerror="this.parentNode.innerHTML='<span class=&quot;placeholder&quot;>ZT</span>'">
    </div>
    <h1>Ziua Tineretului – 2 mai 2026</h1>
    <p class="theme">„Cu Isus, speranța devine mărturie"</p>
    <p class="welcome">Bine ai venit!</p>
    <div class="home-buttons">
        <a href="<?= url('/inscriere.php') ?>" class="btn btn-primary">ÎNSCRIERE ECHIPĂ</a>
        <a href="<?= url('/login.php') ?>"     class="btn btn-ghost">AVEM DEJA CONT</a>
    </div>
    <p class="text-muted" style="margin-top:24px; font-size:0.85rem;">
        <a href="<?= url('/admin/index.php') ?>" style="color: var(--text-muted);">Acces administrator</a>
    </p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

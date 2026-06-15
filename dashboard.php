<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_team();

$teamId   = current_team_id();
$teamName = current_team_name();
$members  = get_team_members($teamId);

$cats = get_categories();
$overall = teams_overall_progress($teamId);

$PAGE_TITLE = 'Dashboard – ' . $teamName;
require __DIR__ . '/includes/header.php';
?>

<section class="welcome-block">
    <h1>Hello, <?= e($teamName) ?>!</h1>
    <p><strong>Bine ați venit!</strong></p>
    <p style="margin-top:6px;">Ne bucurăm că sunteți aici. Sperăm ca această experiență să fie una frumoasă,
        provocatoare și plină de momente care să vă rămână în minte.</p>
    <div class="progress-line">Progresul echipei: <?= (int)$overall['done'] ?> / <?= (int)$overall['total'] ?></div>
</section>

<div class="card">
    <h3 style="margin-top:0;">Mesaj de responsabilitate</h3>
    <p class="text-muted" style="margin-bottom:0;">
        Vă încurajăm să fiți corecți, implicați și să lucrați în echipă. Nu este vorba doar despre a termina,
        ci despre cum parcurgeți drumul. Încercați să vă folosiți propria gândire și creativitate.
    </p>
</div>

<div class="card">
    <h3>Echipa voastră</h3>
    <ul style="margin:0; padding-left:18px;">
        <?php foreach ($members as $m): ?>
            <li><strong><?= e($m['last_name'] . ' ' . $m['first_name']) ?></strong>,
                <?= (int)$m['age'] ?> ani · <em><?= e($m['parish']) ?></em></li>
        <?php endforeach; ?>
    </ul>
</div>

<h2 style="color:var(--primary); margin-top:22px;">Categorii</h2>
<div class="cat-list">
    <?php foreach ($cats as $cat):
        $catId = (int)$cat['id'];
        $unlocked = category_is_unlocked($teamId, $cat);
        $completed = category_is_completed($teamId, $catId);
        $prog = category_progress_count($teamId, $catId);
    ?>
        <div class="cat-card <?= $completed ? 'completed' : ($unlocked ? '' : 'locked') ?>">
            <div class="flex between items-center" style="flex-wrap:wrap; gap:8px;">
                <div>
                    <div class="cat-title">Categoria <?= (int)$cat['position'] ?> – <?= e($cat['title']) ?></div>
                    <?php if ($cat['is_active']): ?>
                        <div class="cat-meta"><?= (int)$prog['done'] ?> / <?= (int)$prog['total'] ?> task-uri</div>
                    <?php else: ?>
                        <div class="cat-meta">Indisponibilă momentan</div>
                    <?php endif; ?>
                </div>
                <?php if ($completed): ?>
                    <span class="status-badge badge-completed">Finalizată</span>
                <?php elseif (!$cat['is_active']): ?>
                    <span class="status-badge badge-locked">În pregătire</span>
                <?php elseif ($unlocked): ?>
                    <span class="status-badge badge-available">Disponibilă</span>
                <?php else: ?>
                    <span class="status-badge badge-locked">Blocată</span>
                <?php endif; ?>
            </div>
            <?php if ($completed): ?>
                <a href="<?= url('/categorie.php?id=' . $catId) ?>" class="btn btn-ghost btn-sm">Vizualizează</a>
            <?php elseif ($unlocked): ?>
                <a href="<?= url('/categorie.php?id=' . $catId) ?>" class="btn btn-primary btn-sm">Începe acum</a>
            <?php elseif (!$cat['is_active']): ?>
                <button class="btn btn-disabled btn-sm" disabled>Indisponibil</button>
            <?php else: ?>
                <button class="btn btn-disabled btn-sm" disabled>Termină categoria anterioară</button>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

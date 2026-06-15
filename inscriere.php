<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

if (current_team_id()) { header('Location: ' . url('/dashboard.php')); exit; }

$errors = [];
$old = [
    'team_name' => '', 'phone' => '',
    'members' => [['last_name'=>'','first_name'=>'','age'=>'','parish'=>'']]
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teamName = trim($_POST['team_name'] ?? '');
    $pwd      = (string)($_POST['password'] ?? '');
    $pwd2     = (string)($_POST['password2'] ?? '');
    $phone    = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));

    $membersIn = $_POST['members'] ?? [];
    if (!is_array($membersIn)) $membersIn = [];
    $members = [];
    foreach ($membersIn as $m) {
        if (!is_array($m)) continue;
        $ln = trim($m['last_name']  ?? '');
        $fn = trim($m['first_name'] ?? '');
        $ag = trim($m['age']        ?? '');
        $pa = trim($m['parish']     ?? '');
        if ($ln === '' && $fn === '' && $ag === '' && $pa === '') continue;
        $members[] = ['last_name'=>$ln,'first_name'=>$fn,'age'=>$ag,'parish'=>$pa];
    }

    $old = [
        'team_name'=>$teamName,'phone'=>$phone,
        'members'=>$members ?: [['last_name'=>'','first_name'=>'','age'=>'','parish'=>'']]
    ];

    // ----- VALIDARI -----
    if ($teamName === '') {
        $errors['team_name'] = 'Numele echipei este obligatoriu.';
    } elseif (mb_strlen($teamName) > TEAM_NAME_MAX) {
        $errors['team_name'] = 'Numele echipei trebuie să aibă maxim ' . TEAM_NAME_MAX . ' caractere.';
    } elseif (!preg_match('/^[A-Za-zĂÂÎȘȚăâîșț0-9]+$/u', $teamName)) {
        $errors['team_name'] = 'Numele echipei trebuie să fie un singur cuvânt, fără spații sau caractere speciale.';
    } else {
        $st = db()->prepare('SELECT id FROM teams WHERE name=?');
        $st->execute([$teamName]);
        if ($st->fetch()) $errors['team_name'] = 'Există deja o echipă cu acest nume. Alegeți altul.';
    }

    if ($pwd === '') {
        $errors['password'] = 'Parola este obligatorie.';
    } elseif (mb_strlen($pwd) > PASSWORD_MAX) {
        $errors['password'] = 'Parola trebuie să aibă maxim ' . PASSWORD_MAX . ' caractere.';
    } elseif (!preg_match('/[A-Za-z]/', $pwd) || !preg_match('/\d/', $pwd)) {
        $errors['password'] = 'Parola trebuie să conțină cel puțin o literă și o cifră.';
    }
    if ($pwd2 !== $pwd) {
        $errors['password2'] = 'Parolele nu coincid.';
    }

    if (!preg_match('/^\d{' . PHONE_LENGTH . '}$/', $phone)) {
        $errors['phone'] = 'Numărul de telefon trebuie să aibă exact ' . PHONE_LENGTH . ' cifre.';
    }

    if (empty($members)) {
        $errors['members'] = 'Trebuie să adăugați cel puțin un membru.';
    } elseif (count($members) > MEMBERS_MAX) {
        $errors['members'] = 'Maxim ' . MEMBERS_MAX . ' membri.';
    } else {
        foreach ($members as $i => $m) {
            $idx = $i + 1;
            if ($m['last_name'] === '' || $m['first_name'] === '' || $m['age'] === '' || $m['parish'] === '') {
                $errors['members_' . $i] = "Toate câmpurile pentru Membrul $idx sunt obligatorii.";
                continue;
            }
            if (!ctype_digit($m['age']) || (int)$m['age'] < 5 || (int)$m['age'] > 99) {
                $errors['members_' . $i] = "Vârsta Membrului $idx este invalidă.";
            }
            if (!in_array($m['parish'], $GLOBALS['PAROHII'], true)) {
                $errors['members_' . $i] = "Parohia Membrului $idx trebuie aleasă din listă.";
            }
        }
    }

    if (empty($errors)) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('INSERT INTO teams (name,password_hash,password_plain,phone) VALUES (?,?,?,?)');
            $st->execute([$teamName, password_hash($pwd, PASSWORD_DEFAULT), $pwd, $phone]);
            $teamId = (int)$pdo->lastInsertId();

            $stm = $pdo->prepare('INSERT INTO members (team_id,position,last_name,first_name,age,parish) VALUES (?,?,?,?,?,?)');
            foreach ($members as $i => $m) {
                $stm->execute([$teamId, $i + 1, $m['last_name'], $m['first_name'], (int)$m['age'], $m['parish']]);
            }
            $pdo->commit();
            login_team($teamId, $teamName);
            header('Location: ' . url('/dashboard.php'));
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors['_global'] = 'Eroare la salvare: ' . $e->getMessage();
        }
    }
}

$PAGE_TITLE = 'Înscriere echipă – Ziua Tineretului 2026';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
    <h2 style="text-align:center;">Înscriere echipă</h2>
    <p class="text-muted text-center" style="margin-top:0;">Completați datele echipei și ale membrilor.</p>

    <?php if (!empty($errors['_global'])): ?>
        <div class="alert alert-error"><?= e($errors['_global']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= url('/inscriere.php') ?>" novalidate>

        <div class="form-group">
            <label for="team_name">NUME ECHIPĂ</label>
            <input type="text" id="team_name" name="team_name" maxlength="<?= TEAM_NAME_MAX ?>"
                   value="<?= e($old['team_name']) ?>"
                   class="<?= isset($errors['team_name']) ? 'invalid' : '' ?>"
                   inputmode="text" autocomplete="off" required>
            <span class="hint">Alegeți un nume scurt, dintr-un singur cuvânt, ușor de reținut. Max <?= TEAM_NAME_MAX ?> caractere.</span>
            <?php if (!empty($errors['team_name'])): ?><div class="field-error"><?= e($errors['team_name']) ?></div><?php endif; ?>
        </div>

        <div class="form-row two">
            <div class="form-group">
                <label for="password">PAROLĂ</label>
                <input type="password" id="password" name="password"
                       maxlength="<?= PASSWORD_MAX ?>"
                       class="<?= isset($errors['password']) ? 'invalid' : '' ?>"
                       autocomplete="new-password" required>
                <span class="hint">Maxim <?= PASSWORD_MAX ?> caractere, minim o cifră și minim o literă. Notați-o undeva pentru a nu pierde accesul.</span>
                <?php if (!empty($errors['password'])): ?><div class="field-error"><?= e($errors['password']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="password2">RESCRIE PAROLĂ</label>
                <input type="password" id="password2" name="password2"
                       maxlength="<?= PASSWORD_MAX ?>"
                       class="<?= isset($errors['password2']) ? 'invalid' : '' ?>"
                       autocomplete="new-password" required>
                <?php if (!empty($errors['password2'])): ?><div class="field-error"><?= e($errors['password2']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="phone">NUMĂR DE TELEFON</label>
            <input type="tel" id="phone" name="phone" maxlength="<?= PHONE_LENGTH ?>"
                   value="<?= e($old['phone']) ?>"
                   class="<?= isset($errors['phone']) ? 'invalid' : '' ?>"
                   inputmode="numeric" pattern="\d{<?= PHONE_LENGTH ?>}" required>
            <span class="hint">În cazul în care intervine vreo problemă, avem nevoie de un număr de telefon pentru contact. <?= PHONE_LENGTH ?> cifre.</span>
            <?php if (!empty($errors['phone'])): ?><div class="field-error"><?= e($errors['phone']) ?></div><?php endif; ?>
        </div>

        <h3 style="color:var(--primary); margin-top:18px;">Membrii echipei</h3>
        <p class="text-muted" style="margin-top:0;">Minim 1, maxim <?= MEMBERS_MAX ?> membri. Se încurajează formula de 3.</p>
        <?php if (!empty($errors['members'])): ?><div class="alert alert-error"><?= e($errors['members']) ?></div><?php endif; ?>

        <div id="membersContainer">
            <?php foreach ($old['members'] as $i => $m): $idx = $i + 1; ?>
                <div class="member-block">
                    <?php if ($i > 0): ?><button type="button" class="remove-member" title="Șterge">×</button><?php endif; ?>
                    <h4>Membru <span class="member-num"><?= $idx ?></span></h4>
                    <div class="form-row two">
                        <div class="form-group">
                            <label>Nume</label>
                            <input type="text" name="members[<?= $i ?>][last_name]" value="<?= e($m['last_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Prenume</label>
                            <input type="text" name="members[<?= $i ?>][first_name]" value="<?= e($m['first_name']) ?>" required>
                        </div>
                    </div>
                    <div class="form-row two">
                        <div class="form-group">
                            <label>Vârsta</label>
                            <input type="number" name="members[<?= $i ?>][age]" min="5" max="99"
                                   value="<?= e($m['age']) ?>" inputmode="numeric" required>
                        </div>
                        <div class="form-group">
                            <label>Parohia de proveniență</label>
                            <select name="members[<?= $i ?>][parish]" required>
                                <option value="">— alege —</option>
                                <?php foreach ($PAROHII as $p): ?>
                                    <option value="<?= e($p) ?>" <?= $m['parish']===$p?'selected':'' ?>><?= e($p) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php if (!empty($errors['members_' . $i])): ?>
                        <div class="field-error"><?= e($errors['members_' . $i]) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="button" id="addMemberBtn" class="btn btn-ghost btn-sm" style="margin-bottom:16px;">+ Adaugă membru</button>

        <button type="submit" class="btn btn-primary btn-block">CREEAZĂ ECHIPA</button>

        <p class="text-center" style="margin-top:16px;">
            <a href="<?= url('/login.php') ?>">Avem deja cont</a>
        </p>
    </form>
</div>

<template id="memberTemplate">
    <div class="member-block">
        <button type="button" class="remove-member" title="Șterge">×</button>
        <h4>Membru <span class="member-num">{{IDX}}</span></h4>
        <div class="form-row two">
            <div class="form-group">
                <label>Nume</label>
                <input type="text" name="members[{{IDX}}][last_name]" required>
            </div>
            <div class="form-group">
                <label>Prenume</label>
                <input type="text" name="members[{{IDX}}][first_name]" required>
            </div>
        </div>
        <div class="form-row two">
            <div class="form-group">
                <label>Vârsta</label>
                <input type="number" name="members[{{IDX}}][age]" min="5" max="99" inputmode="numeric" required>
            </div>
            <div class="form-group">
                <label>Parohia de proveniență</label>
                <select name="members[{{IDX}}][parish]" required>
                    <option value="">— alege —</option>
                    <?php foreach ($PAROHII as $p): ?>
                        <option value="<?= e($p) ?>"><?= e($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</template>
<?php require __DIR__ . '/includes/footer.php'; ?>

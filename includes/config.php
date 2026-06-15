<?php


$db_host = "localhost";
$db_user = "YOUR_USERNAME";
$db_pass = "YOUR_PASSWORD";
$db_name = "YOUR_DATABASE";

// --- TIMEZONE ROMANIA ---
date_default_timezone_set('Europe/Bucharest');

// --- CAI ---
// Daca aplicatia ruleaza intr-un subfolder (ex: /ZT/), modificati BASE_URL
// Sub-folder pe DirectAdmin: public_html/ZT/  -> BASE_URL = '/ZT'
define('BASE_URL', '/ZT2');

// Folderul fizic pentru upload-uri (relativ la radacina aplicatiei)
define('UPLOAD_DIR', __DIR__ . '/../uploads/submissions');
define('UPLOAD_URL', BASE_URL . '/uploads/submissions');

// --- SECURITATE ---
define('SESSION_NAME', 'ZTSESS');

// --- CONFIG ECHIPA ---
define('TEAM_NAME_MAX', 15);
define('PASSWORD_MAX', 6);
define('PHONE_LENGTH', 10);
define('MEMBERS_MAX', 3);

// --- LISTA PAROHII ---
$PAROHII = [
    'Butea','Fărcăşeni','Hălăuceşti','Iugani','Izvoarele','Luncaşi',
    'Mirceşti','Mogoşeşti-Siret','Oţeleni','Paşcani','Răchiteni','Şcheia'
];

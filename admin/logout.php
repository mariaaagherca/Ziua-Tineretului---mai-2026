<?php
require_once __DIR__ . '/includes/auth.php';

start_session();

// Sterge toate datele din sesiune
$_SESSION = [];

// Sterge cookie-ul de sesiune
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path']     ?? '/',
        $params['domain']   ?? '',
        $params['secure']   ?? false,
        $params['httponly'] ?? false
    );
}

// Distruge sesiunea
session_destroy();

header('Location: ' . url('/'));
exit;
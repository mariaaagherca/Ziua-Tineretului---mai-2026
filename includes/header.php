<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

if (!isset($PAGE_TITLE)) $PAGE_TITLE = 'Ziua Tineretului 2026';
$IS_TEAM_LOGGED  = (bool)current_team_id();
$IS_ADMIN_LOGGED = (bool)current_admin_id();
?><!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta name="theme-color" content="#1f3a68">
    <title><?= e($PAGE_TITLE) ?></title>
    <link rel="icon" type="image/png" href="<?= url('/assets/images/logo.png') ?>">
    <link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
</head>
<body>
<?php if ($IS_TEAM_LOGGED): ?>
<header class="topbar">
    <a href="<?= url('/dashboard.php') ?>" class="brand">
        <img src="<?= url('/assets/images/logo.png') ?>" alt="ZT" onerror="this.style.display='none'">
        <span>Ziua Tineretului</span>
    </a>
    <button class="menu-toggle" id="menuToggle" aria-label="Meniu">
        <span></span><span></span><span></span>
    </button>
    <nav class="topnav" id="topnav">
        <a href="<?= url('/dashboard.php') ?>">Dashboard</a>
        <a href="<?= url('/despre.php') ?>">Despre eveniment</a>
        <a href="<?= url('/top.php') ?>">Top echipe</a>
        <a href="<?= url('/logout.php') ?>" class="btn-logout">Logout</a>
    </nav>
</header>
<?php endif; ?>
<main class="container">

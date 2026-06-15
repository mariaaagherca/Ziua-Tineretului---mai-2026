<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if (!isset($PAGE_TITLE)) $PAGE_TITLE = 'Admin';
$_active = $_active ?? '';
?><!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($PAGE_TITLE) ?> – Admin ZT</title>
    <link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
</head>
<body>
<header class="admin-topbar">
    <div class="brand">⚙ Admin – Ziua Tineretului 2026</div>
    <nav>
        <a href="<?= url('/admin/dashboard.php') ?>"     class="<?= $_active==='dashboard'?'active':'' ?>">Dashboard</a>
        <a href="<?= url('/admin/echipe.php') ?>"        class="<?= $_active==='echipe'?'active':'' ?>">Echipe</a>
        <a href="<?= url('/admin/participanti.php') ?>"  class="<?= $_active==='part'?'active':'' ?>">Participanți</a>
        <a href="<?= url('/admin/validari.php') ?>"      class="<?= $_active==='val'?'active':'' ?>">Validări</a>
        <a href="<?= url('/admin/logout.php') ?>">Logout</a>
    </nav>
</header>
<main class="container" style="max-width:1100px;">

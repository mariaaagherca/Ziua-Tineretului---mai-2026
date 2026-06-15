<?php
require_once __DIR__ . '/config.php';

function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

// --- TEAM ---
function login_team(int $teamId, string $teamName): void {
    start_session();
    $_SESSION['team_id']   = $teamId;
    $_SESSION['team_name'] = $teamName;
}

function current_team_id(): ?int {
    start_session();
    return $_SESSION['team_id'] ?? null;
}

function current_team_name(): ?string {
    start_session();
    return $_SESSION['team_name'] ?? null;
}

function require_team(): void {
    if (!current_team_id()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function logout_team(): void {
    start_session();
    unset($_SESSION['team_id'], $_SESSION['team_name']);
}

// --- ADMIN ---
function login_admin(int $adminId, string $username): void {
    start_session();
    $_SESSION['admin_id']       = $adminId;
    $_SESSION['admin_username'] = $username;
}

function current_admin_id(): ?int {
    start_session();
    return $_SESSION['admin_id'] ?? null;
}

function current_admin_username(): ?string {
    start_session();
    return $_SESSION['admin_username'] ?? null;
}

function require_admin(): void {
    if (!current_admin_id()) {
        header('Location: ' . BASE_URL . '/admin/index.php');
        exit;
    }
}

function logout_admin(): void {
    start_session();
    unset($_SESSION['admin_id'], $_SESSION['admin_username']);
}

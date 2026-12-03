<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}
require_once dirname(__DIR__, 2) . '/config/database.php';

function admin_escape(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function admin_logged_in(): bool {
    return isset($_SESSION['admin_id'], $_SESSION['admin_name']);
}
function require_admin(): void {
    if (!admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verify_csrf(): void {
    $sent = (string)($_POST['csrf_token'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Requête refusée. Rechargez la page et réessayez.');
    }
}
function admin_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
function make_slug(string $title): string {
    $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
    $value = strtolower((string)$value);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim($value, '-') ?: 'publication-' . bin2hex(random_bytes(4));
}

function admin_header(string $title): void {
    $name = admin_escape($_SESSION['admin_name'] ?? 'Administrateur');

    echo '<!doctype html>
    <html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>' . admin_escape($title) . ' — MHDP</title>
        <link rel="stylesheet" href="assets/admin.css">
    </head>

    <body>
    <div class="admin-shell">

        <aside class="sidebar">

            <a class="side-brand" href="dashboard.php">
                <span class="logo-box">
                    <img src="../images/logo-mhdp.png" alt="Logo MHDP">
                </span>

                <span class="brand-copy">
                    <b>MHDP</b>
                    <small>ESPACE ADMINISTRATION</small>
                </span>
            </a>

            <div class="sidebar-user">
                <span class="avatar">' . strtoupper(substr($name, 0, 1)) . '</span>
                <span>
                    <b>' . $name . '</b>
                    <small>Administrateur</small>
                </span>
            </div>

            <nav>

                <a href="dashboard.php">
                    <span class="nav-icon">▦</span>
                    Tableau de bord
                </a>

                <a href="publications.php">
                    <span class="nav-icon">▤</span>
                    Publications
                </a>

                <a href="messages.php">
                    <span class="nav-icon">✉</span>
                    Messagerie
                </a>

                <a href="agents.php">
                    <span class="nav-icon">👥</span>
                    Gestion des agents
                </a>

                <a href="cartes.php">
                    <span class="nav-icon">▣</span>
                    Cartes de service
                </a>

                <a href="../index.php" target="_blank" rel="noopener">
                    <span class="nav-icon">↗</span>
                    Voir le site public
                </a>

            </nav>

            <div class="side-bottom">
                <a href="logout.php">
                    <span class="nav-icon">⇥</span>
                    Déconnexion
                </a>
            </div>

        </aside>

        <main class="main-area">

            <header class="topbar">
                <div class="topbar-left">
                    <span class="topbar-mark">☰</span>

                    <div>
                        <span class="eyebrow">
                            MISSION FOR HUMAN DIGNITY AND PROTECTION
                        </span>

                        <h1>' . admin_escape($title) . '</h1>
                    </div>
                </div>

                <span class="user-pill">
                    <span class="user-dot">●</span>
                    ' . $name . '
                </span>
            </header>';

    $flash = get_flash();

    if ($flash) {
        echo '<div class="alert ' .
            ($flash['type'] === 'success' ? 'success' : 'error') .
            '">' . admin_escape($flash['message']) . '</div>';
    }
}

function admin_footer(): void { echo '</main></div></body></html>'; }

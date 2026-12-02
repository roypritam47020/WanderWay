<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) session_start();
define('BASE_URL', '/WanderWay_Complete/public');
require_once __DIR__ . '/database.php';
try {
    $database = new Database();
    $db = $database->connect();
} catch (Throwable $e) {
    http_response_code(500);
    exit("Database connection failed. Check config/database.php and import database/schema.sql. Details: " . htmlspecialchars($e->getMessage()));
}
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . BASE_URL . '/' . ltrim($path, '/')); exit; }
function is_logged_in(): bool { return isset($_SESSION['user_id']); }
function require_login(): void { if (!is_logged_in()) redirect('login.php'); }
function is_admin(): bool { return is_logged_in() && (int)($_SESSION['role_id'] ?? 0) === 1; }
function require_admin(): void { require_login(); if (!is_admin()) { http_response_code(403); exit('Access denied. Admin only.'); } }
function flash(string $message, string $type='success'): void { $_SESSION['flash'] = [$message, $type]; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Invalid request token. Please go back and try again.');
    }
}

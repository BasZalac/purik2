<?php
declare(strict_types=1);

// -----------------------------------------------------------------------------
// API közös init + helper függvények
// -----------------------------------------------------------------------------

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('html_errors', '0');
error_reporting(E_ALL);

// Session cookie hardening (alap)
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $params = session_get_cookie_params();

    // PHP 7.3+ kompatibilis (Debian alatt jellemzően OK)
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $params['path'] ?? '/',
        'domain' => $params['domain'] ?? '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// DB kapcsolat (mysqli) - $conn változó jön létre
try {
    require_once __DIR__ . '/../db.php';
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Adatbázis hiba: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function require_method(string $method): void {
    $req = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
    if ($req !== strtoupper($method)) {
        json_response(['error' => 'Nem támogatott metódus (várt: ' . strtoupper($method) . ')'], 405);
    }
}

function read_json(): array {
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_response(['error' => 'Érvénytelen JSON törzs.'], 400);
    }
    return $data;
}

function current_user(): ?array {
    if (!isset($_SESSION['uid'], $_SESSION['name'])) {
        return null;
    }
    return [
        'uid' => (int)$_SESSION['uid'],
        'name' => (string)$_SESSION['name'],
        'role' => (string)($_SESSION['role'] ?? 'user'),
    ];
}

function require_login(): array {
    $u = current_user();
    if ($u === null) {
        json_response(['error' => 'Bejelentkezés szükséges.'], 401);
    }
    return $u;
}

function require_admin(): array {
    $u = require_login();
    if (($u['role'] ?? 'user') !== 'admin') {
        json_response(['error' => 'Admin jogosultság szükséges.'], 403);
    }
    return $u;
}

function client_ip(): string {
    return (string)($_SERVER['REMOTE_ADDR'] ?? '');
}

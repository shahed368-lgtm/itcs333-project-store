<?php
declare(strict_types=1);

$rest = $GLOBALS['__route']['rest'] ?? '';
$rest   = basename(trim((string)($GLOBALS['__route']['rest'] ?? ''), '/'));
$method = $_SERVER['REQUEST_METHOD'];
$in     = json_decode(file_get_contents('php://input'), true) ?: [];

function out(int $status, array $data): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

if (session_status() === PHP_SESSION_NONE) session_start();

if ($rest === 'register' && $method === 'POST') {
    $user  = trim((string)($in['username'] ?? ''));
    $pass  = (string)($in['password'] ?? '');
    $admin = empty($in['is_admin']) ? 0 : 1;

    $fields = [];
    if ($user === '') $fields['username'] = 'required';
    if ($pass === '') $fields['password'] = 'required';
    if ($fields) send_error(422, 'VALIDATION', ['fields' => $fields]);

    $st = db()->prepare('SELECT id FROM users WHERE username = ?');
    $st->execute([$user]);
    if ($st->fetch()) send_error(409, 'USERNAME_TAKEN');

    $id = db_insert_and_get_id(db(), 'users', [
        'username'      => $user,
        'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
        'is_admin'      => $admin,
    ]);

    out(201, ['id' => $id, 'username' => $user, 'is_admin' => $admin]);
}

if ($rest === 'login' && $method === 'POST') {
    $st = db()->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([trim((string)($in['username'] ?? ''))]);
    $u = $st->fetch(PDO::FETCH_ASSOC);

    if (!$u || !password_verify((string)($in['password'] ?? ''), $u['password_hash'])) {
        send_error(401, 'INVALID_CREDENTIALS');
    }

    session_regenerate_id(true);
    $_SESSION['user_id']  = (int)$u['id'];
    $_SESSION['username'] = $u['username'];
    $_SESSION['csrf']     = bin2hex(random_bytes(32));

    out(200, [
        'id' => (int)$u['id'], 'username' => $u['username'],
        'is_admin' => (int)$u['is_admin'], 'token' => $_SESSION['csrf'],
    ]);
}

if ($rest === 'logout' && $method === 'POST') {
    $_SESSION = [];
    session_destroy();
    out(200, ['ok' => true]);
}

if ($rest === 'me' && $method === 'GET') {
    if (empty($_SESSION['user_id'])) send_error(401, 'AUTH_REQUIRED');

    $st = db()->prepare('SELECT id, username, is_admin FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch(PDO::FETCH_ASSOC);

    out(200, ['id' => (int)$u['id'], 'username' => $u['username'], 'is_admin' => (int)$u['is_admin']]);
}

send_error(501, 'NOT_IMPLEMENTED', ['module' => 'm1_auth', 'rest' => $rest, 'method' => $method]);

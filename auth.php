<?php
require_once __DIR__ . '/functions.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function currentUser()
{
    return $_SESSION['user'] ?? null;
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function requireLogin()
{
    if (!currentUser()) {
        redirect('login.php');
    }
}

function hasRole($roles)
{
    $user = currentUser();
    return $user !== null && in_array($user['role'], $roles, true);
}

function denyAccess()
{
    http_response_code(403);
    $title = 'Нет доступа';
    $error = 'У вас нет прав для этого действия или раздела.';
    require __DIR__ . '/header.php';
    require __DIR__ . '/footer.php';
    exit;
}

function requireRole($roles)
{
    requireLogin();
    if (!hasRole($roles)) {
        denyAccess();
    }
}

function attemptLogin($conn, $login, $password)
{
    $user = fetchOne($conn, 'SELECT id, login, password_hash, role, fio, is_active FROM users WHERE login = ?', 's', [$login]);
    if (!$user || !$user['is_active'] || !password_verify($password, $user['password_hash'])) {
        usleep(400000);
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => $user['id'], 'login' => $user['login'], 'role' => $user['role'], 'fio' => $user['fio']];
    return true;
}

function csrfToken()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function checkCsrf()
{
    if (!hash_equals(csrfToken(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Недействительный токен формы. Обновите страницу и повторите действие.');
    }
}

function setFlash($type, $text)
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function takeFlash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

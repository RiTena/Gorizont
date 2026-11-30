<?php
require_once 'auth.php';

if (currentUser()) {
    redirect('index.php');
}

$title = 'Вход';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($login === '' || $password === '') {
        $error = 'Введите логин и пароль.';
    } elseif (attemptLogin($conn, $login, $password)) {
        redirect('index.php');
    } else {
        $error = 'Неверный логин или пароль.';
    }
}

require 'header.php';
?>
<section class="auth-card">
    <p class="handwritten">Рады видеть!</p>
    <h1 class="page-title">Вход в систему</h1>
    <form method="POST" class="booking-form">
        <?= csrfField() ?>
        <input type="text" name="login" placeholder="Логин" autocomplete="username" required autofocus>
        <input type="password" name="password" placeholder="Пароль" autocomplete="current-password" required>
        <button class="btn btn-primary">Войти</button>
    </form>
</section>
<?php require 'footer.php'; ?>

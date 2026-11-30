<?php
require_once __DIR__ . '/functions.php';

$user = currentUser();
$menu = [
    'index.php'    => 'Главная',
    'tours.php'    => 'Туры',
    'orders.php'   => 'Заявки',
    'clients.php'  => 'Клиенты',
    'contacts.php' => 'Команда',
];
if ($user && $user['role'] === 'admin') {
    $menu['catalog.php'] = 'Каталог';
    $menu['users.php'] = 'Пользователи';
}
$currentPage = basename($_SERVER['PHP_SELF']);

$flash = takeFlash();
if ($flash) {
    if ($flash['type'] === 'error') {
        $error = $flash['text'];
    } else {
        $success = $flash['text'];
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Горизонт') ?> — турагентство «Горизонт»</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;800&family=Caveat:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="container site-header-inner">
        <a href="index.php" class="logo"><i></i>Горизонт</a>
        <?php if ($user): ?>
            <nav>
                <?php foreach ($menu as $file => $label): ?>
                    <a href="<?= $file ?>" <?= $currentPage === $file ? 'class="active" aria-current="page"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="user-box">
                <span><?= e($user['fio']) ?> · <?= e(ROLE_NAMES[$user['role']] ?? $user['role']) ?></span>
                <form method="POST" action="logout.php">
                    <?= csrfField() ?>
                    <button class="btn btn-secondary btn-small">Выйти</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
<main class="container">
<?php if (!empty($error)): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="alert alert-success" role="status"><?= e($success) ?></div>
<?php endif; ?>

<?php
require_once __DIR__ . '/functions.php';

$menu = [
    'index.php'    => 'Главная',
    'tours.php'    => 'Туры',
    'orders.php'   => 'Заявки',
    'clients.php'  => 'Клиенты',
    'contacts.php' => 'Команда',
];
$currentPage = basename($_SERVER['PHP_SELF']);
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
        <nav>
            <?php foreach ($menu as $file => $label): ?>
                <a href="<?= $file ?>" <?= $currentPage === $file ? 'class="active" aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<main class="container">
<?php if (!empty($error)): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="alert alert-success" role="status"><?= e($success) ?></div>
<?php endif; ?>

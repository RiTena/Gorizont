<?php
require_once 'auth.php';
requireLogin();

$title = 'Главная';

$stats = fetchOne($conn, "
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status <> 'Отменена'), 0) AS not_cancelled,
        COALESCE(SUM(CASE WHEN status IN ('Оплачена', 'Завершена') THEN total_sum END), 0) AS revenue
    FROM orders
");
$almostSoldOut = fetchAll($conn, 'SELECT * FROM tours WHERE seats > 0 ORDER BY seats ASC LIMIT 3');

require 'header.php';
?>
<section class="hero">
    <div class="sun" aria-hidden="true"></div>
    <p class="handwritten">Привет!</p>
    <h1>Куда сегодня отправим людей отдыхать?</h1>
    <p>Выберите тур и запишите клиента. Договор и платёж мы оформим сами, как только вы поменяете статус заявки.</p>
    <div class="hero-actions">
        <a href="tours.php" class="btn btn-primary">Посмотреть туры</a>
        <a href="orders.php" class="btn btn-secondary">Мои заявки</a>
    </div>
</section>

<section class="facts">
    <div><b><?= (int)$stats['total'] ?></b><span>заявок всего</span></div>
    <div><b><?= (int)$stats['not_cancelled'] ?></b><span>не отменено</span></div>
    <div><b><?= rub($stats['revenue']) ?></b><span>уже заплатили клиенты</span></div>
</section>

<section>
    <div class="section-head">
        <h2>Пока есть места, но немного</h2>
        <a href="tours.php" class="link">Все туры</a>
    </div>
    <div class="card-grid">
        <?php foreach ($almostSoldOut as $tour): ?>
            <a class="tour-card" href="tours.php?country=<?= urlencode($tour['country']) ?>">
                <small><?= e($tour['country']) ?></small>
                <h3><?= e($tour['title']) ?></h3>
                <div class="tour-bottom">
                    <b><?= rub($tour['price']) ?></b>
                    <span class="badge badge-ok">осталось <?= (int)$tour['seats'] ?></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <h2>Как живёт заявка</h2>
    <ol class="steps">
        <li><b>Новая</b>Записали клиента и придержали место</li>
        <li><b>Подтверждена</b>Составили договор</li>
        <li><b>Оплачена</b>Приняли оплату</li>
        <li><b>Завершена</b>Клиент съездил и вернулся</li>
    </ol>
    <p class="note">Передумали? Заявку можно отменить до оплаты, и место снова станет свободным.</p>
</section>
<?php require 'footer.php'; ?>

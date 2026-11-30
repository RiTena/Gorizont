<?php
require_once 'auth.php';
requireLogin();

$title = 'Туры';
$country = trim($_GET['country'] ?? '');
$back = 'tours.php' . ($country !== '' ? '?country=' . urlencode($country) : '');
$canBook = hasRole(['manager', 'admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_tour'])) {
    checkCsrf();
    if (!$canBook) {
        denyAccess();
    }
    try {
        bookTour($conn, (int)$_POST['tour_id'], (string)($_POST['fio'] ?? ''), (string)($_POST['phone'] ?? ''));
        setFlash('success', 'Заявка оформлена, место зарезервировано.');
    } catch (RuntimeException $exception) {
        setFlash('error', $exception->getMessage());
    }
    redirect($back);
}

$tours = fetchAll($conn, 'SELECT * FROM tours WHERE country LIKE ? ORDER BY id', 's', ["%$country%"]);

require 'header.php';
?>
<div class="section-head">
    <h1 class="page-title">Куда поедем?</h1>
    <form method="GET" class="search-form">
        <input type="text" name="country" placeholder="Например, Греция" value="<?= e($country) ?>" aria-label="Поиск по стране">
        <button class="btn btn-primary btn-small">Найти</button>
        <?php if ($country !== ''): ?>
            <a href="tours.php" class="btn btn-secondary btn-small">Сбросить</a>
        <?php endif; ?>
    </form>
</div>

<div class="card-grid">
    <?php foreach ($tours as $tour): ?>
        <?php $hasSeats = $tour['seats'] > 0; ?>
        <article class="tour-card">
            <small><?= e($tour['country']) ?></small>
            <h3><?= e($tour['title']) ?></h3>
            <div class="tour-bottom">
                <b><?= rub($tour['price']) ?></b>
                <span class="badge <?= $hasSeats ? 'badge-ok' : 'badge-none' ?>">
                    <?= $hasSeats ? 'мест: ' . (int)$tour['seats'] : 'мест нет' ?>
                </span>
            </div>
            <?php if ($hasSeats && $canBook): ?>
                <details>
                    <summary class="btn btn-primary">Записать клиента</summary>
                    <form method="POST" class="booking-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="tour_id" value="<?= (int)$tour['id'] ?>">
                        <input type="text" name="fio" placeholder="ФИО клиента" maxlength="150" required>
                        <input type="text" name="phone" placeholder="+7 (999) 000-00-00" maxlength="30" required>
                        <button type="submit" name="book_tour" class="btn btn-primary">Записать</button>
                    </form>
                </details>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>

<?php if (!$tours): ?>
    <p class="empty-message">Про «<?= e($country) ?>» пока ничего нет. Попробуйте другую страну или сбросьте поиск.</p>
<?php endif; ?>
<?php require 'footer.php'; ?>

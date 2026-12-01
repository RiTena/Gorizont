<?php
require_once 'auth.php';
requireLogin();

$title = 'Клиенты';
$search = trim($_GET['q'] ?? '');

$clients = fetchAll($conn, "
    SELECT c.fio, c.phone, COUNT(o.id) AS orders_count,
           COALESCE(SUM(CASE WHEN o.status IN ('Оплачена', 'Завершена') THEN o.total_sum END), 0) AS paid
    FROM clients c
    LEFT JOIN orders o ON o.client_id = c.id
    WHERE c.fio LIKE ? OR c.phone LIKE ? OR " . phoneDigitsSql('c.phone') . " LIKE ?
    GROUP BY c.id
    ORDER BY paid DESC, c.fio
", 'sss', ["%$search%", "%$search%", digitsPattern($search)]);

require 'header.php';
?>
<div class="section-head">
    <h1 class="page-title">Наши клиенты</h1>
    <form method="GET" class="search-form">
        <input type="text" name="q" placeholder="ФИО или телефон" value="<?= e($search) ?>" aria-label="Поиск клиента">
        <button class="btn btn-primary btn-small">Найти</button>
        <?php if ($search !== ''): ?>
            <a href="clients.php" class="btn btn-secondary btn-small">Сбросить</a>
        <?php endif; ?>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>ФИО</th><th>Телефон</th><th>Заявок</th><th>Оплачено</th></tr>
        </thead>
        <tbody>
            <?php if (!$clients): ?>
                <tr><td colspan="4" class="empty-message">Клиентов не найдено. Они добавляются при оформлении заявки.</td></tr>
            <?php endif; ?>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= e($client['fio']) ?></td>
                    <td><?= e($client['phone']) ?></td>
                    <td><?= (int)$client['orders_count'] ?></td>
                    <td><?= rub($client['paid']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require 'footer.php'; ?>

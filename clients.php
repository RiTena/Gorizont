<?php
require_once 'functions.php';

$title = 'Клиенты';

$clients = fetchAll($conn, "
    SELECT c.fio, c.phone, COUNT(o.id) AS orders_count,
           COALESCE(SUM(CASE WHEN o.status IN ('Оплачена', 'Завершена') THEN o.total_sum END), 0) AS paid
    FROM clients c
    LEFT JOIN orders o ON o.client_id = c.id
    GROUP BY c.id
    ORDER BY paid DESC, c.fio
");

require 'header.php';
?>
<h1 class="page-title">Наши клиенты</h1>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>ФИО</th><th>Телефон</th><th>Заявок</th><th>Оплачено</th></tr>
        </thead>
        <tbody>
            <?php if (!$clients): ?>
                <tr><td colspan="4" class="empty-message">Клиентов пока нет. Они добавляются при оформлении заявки.</td></tr>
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

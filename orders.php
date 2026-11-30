<?php
require_once 'functions.php';

$title = 'Заявки';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $orderId = (int)$_POST['order_id'];
    $newStatus = $_POST['new_status'];
    try {
        changeOrderStatus($conn, $orderId, $newStatus);
        $success = "Заявка №{$orderId}: статус изменён на «{$newStatus}».";
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}

$allStatuses = ['Новая', 'Подтверждена', 'Оплачена', 'Завершена', 'Отменена'];
$selectedStatus = in_array($_GET['status'] ?? '', $allStatuses) ? $_GET['status'] : '';

$sql = "
    SELECT o.id, o.created_at, o.status, o.total_sum,
           c.fio, c.phone, t.title, t.country, ct.contract_number
    FROM orders o
    JOIN clients c ON o.client_id = c.id
    JOIN tours t ON o.tour_id = t.id
    LEFT JOIN contracts ct ON ct.order_id = o.id
";
if ($selectedStatus !== '') {
    $orders = fetchAll($conn, $sql . ' WHERE o.status = ? ORDER BY o.id DESC', 's', [$selectedStatus]);
} else {
    $orders = fetchAll($conn, $sql . ' ORDER BY o.id DESC');
}

require 'header.php';
?>
<h1 class="page-title">Заявки</h1>

<div class="tabs">
    <a href="orders.php" <?= $selectedStatus === '' ? 'class="active"' : '' ?>>Все</a>
    <?php foreach ($allStatuses as $status): ?>
        <a href="?status=<?= urlencode($status) ?>" <?= $selectedStatus === $status ? 'class="active"' : '' ?>><?= $status ?></a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>№</th>
                <th>Клиент</th>
                <th>Тур</th>
                <th>Дата</th>
                <th>Сумма</th>
                <th>Договор</th>
                <th>Статус</th>
                <th>Действие</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="8" class="empty-message">Здесь пока пусто. Запишите клиента на тур, и заявка появится в списке.</td></tr>
            <?php endif; ?>

            <?php foreach ($orders as $order): ?>
                <?php $nextStatuses = getAllowedTransitions($order['status']); ?>
                <tr>
                    <td><?= (int)$order['id'] ?></td>
                    <td><?= e($order['fio']) ?><br><small><?= e($order['phone']) ?></small></td>
                    <td><?= e($order['title']) ?><br><small><?= e($order['country']) ?></small></td>
                    <td><?= date('d.m.Y', strtotime($order['created_at'])) ?></td>
                    <td><?= rub($order['total_sum']) ?></td>
                    <td><?= $order['contract_number'] ? e($order['contract_number']) : '—' ?></td>
                    <td><span class="status status-<?= mb_strtolower($order['status']) ?>"><?= e($order['status']) ?></span></td>
                    <td>
                        <?php if (!$nextStatuses): ?>
                            <small>Закрыта</small>
                        <?php endif; ?>
                        <?php foreach ($nextStatuses as $nextStatus): ?>
                            <form method="POST" class="inline-form">
                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                <input type="hidden" name="new_status" value="<?= e($nextStatus) ?>">
                                <button name="change_status" class="btn btn-small <?= $nextStatus === 'Отменена' ? 'btn-danger' : 'btn-primary' ?>">
                                    <?= e($nextStatus) ?>
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require 'footer.php'; ?>

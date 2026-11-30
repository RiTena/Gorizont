<?php
require_once 'auth.php';
requireLogin();

$title = 'Заявки';
$role = currentUser()['role'];
$allStatuses = ['Новая', 'Подтверждена', 'Оплачена', 'Завершена', 'Отменена'];
$selectedStatus = in_array($_GET['status'] ?? '', $allStatuses) ? $_GET['status'] : '';
$search = trim($_GET['q'] ?? '');
$filters = array_filter(['status' => $selectedStatus, 'q' => $search], fn($value) => $value !== '');
$back = 'orders.php' . ($filters ? '?' . http_build_query($filters) : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    checkCsrf();
    $orderId = (int)$_POST['order_id'];
    $newStatus = $_POST['new_status'] ?? '';
    try {
        $before = fetchOne($conn, 'SELECT status FROM orders WHERE id = ?', 'i', [$orderId]);
        changeOrderStatus($conn, $orderId, $newStatus, $role);
        setFlash('success', "Заявка №{$orderId}: статус изменён на «{$before['status']}».");
    } catch (RuntimeException $exception) {
        setFlash('error', $exception->getMessage());
    }
    redirect($back);
}

$sql = "
    SELECT o.id, o.created_at, o.status, o.total_sum,
           c.fio, c.phone, t.title, t.country, ct.contract_number
    FROM orders o
    JOIN clients c ON o.client_id = c.id
    JOIN tours t ON o.tour_id = t.id
    LEFT JOIN contracts ct ON ct.order_id = o.id
";
$conditions = [];
$types = '';
$params = [];
if ($selectedStatus !== '') {
    $conditions[] = 'o.status = ?';
    $types .= 's';
    $params[] = $selectedStatus;
}
if ($search !== '') {
    $conditions[] = '(c.fio LIKE ? OR c.phone LIKE ? OR o.id = ?)';
    $types .= 'ssi';
    array_push($params, "%$search%", "%$search%", (int)$search);
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$orders = fetchAll($conn, $sql . $where . ' ORDER BY o.id DESC', $types, $params);

require 'header.php';
?>
<div class="section-head">
    <h1 class="page-title">Заявки</h1>
    <form method="GET" class="search-form">
        <?php if ($selectedStatus !== ''): ?><input type="hidden" name="status" value="<?= e($selectedStatus) ?>"><?php endif; ?>
        <input type="text" name="q" placeholder="Клиент, телефон или №" value="<?= e($search) ?>" aria-label="Поиск по заявкам">
        <button class="btn btn-primary btn-small">Найти</button>
        <?php if ($search !== ''): ?>
            <a href="<?= $selectedStatus !== '' ? 'orders.php?status=' . urlencode($selectedStatus) : 'orders.php' ?>" class="btn btn-secondary btn-small">Сбросить</a>
        <?php endif; ?>
    </form>
</div>

<div class="tabs">
    <a href="orders.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>" <?= $selectedStatus === '' ? 'class="active"' : '' ?>>Все</a>
    <?php foreach ($allStatuses as $status): ?>
        <a href="?<?= http_build_query(array_filter(['status' => $status, 'q' => $search])) ?>" <?= $selectedStatus === $status ? 'class="active"' : '' ?>><?= $status ?></a>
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
                <tr><td colspan="8" class="empty-message">Здесь пока пусто. Измените поиск или запишите клиента на тур.</td></tr>
            <?php endif; ?>

            <?php foreach ($orders as $order): ?>
                <?php
                $nextStatuses = getAllowedTransitions($order['status']);
                $mine = array_filter($nextStatuses, fn($next) => roleCanSetStatus($role, $next));
                ?>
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
                        <?php elseif (!$mine): ?>
                            <small>Ждёт другого сотрудника</small>
                        <?php endif; ?>
                        <?php foreach ($mine as $nextStatus): ?>
                            <form method="POST" class="inline-form"
                                <?= $nextStatus === 'Отменена' ? 'onsubmit="return confirm(\'Отменить заявку №' . (int)$order['id'] . '?\');"' : '' ?>>
                                <?= csrfField() ?>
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

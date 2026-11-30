<?php
require_once __DIR__ . '/db.php';

const DEFAULT_MANAGER_ID = 1;

function e($text)
{
    return htmlspecialchars((string)$text);
}

function rub($amount)
{
    return number_format((float)$amount, 0, ',', ' ') . ' ₽';
}

function runQuery($conn, $sql, $types = '', $params = [])
{
    $statement = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($statement, $types, ...$params);
    }
    mysqli_stmt_execute($statement);
    return $statement;
}

function fetchAll($conn, $sql, $types = '', $params = [])
{
    $statement = runQuery($conn, $sql, $types, $params);
    return mysqli_fetch_all(mysqli_stmt_get_result($statement), MYSQLI_ASSOC);
}

function fetchOne($conn, $sql, $types = '', $params = [])
{
    return fetchAll($conn, $sql, $types, $params)[0] ?? null;
}

function findOrCreateClient($conn, $fio, $phone)
{
    $client = fetchOne($conn, 'SELECT id FROM clients WHERE phone = ?', 's', [$phone]);
    if ($client) {
        return $client['id'];
    }
    runQuery($conn, 'INSERT INTO clients (fio, phone) VALUES (?, ?)', 'ss', [$fio, $phone]);
    return mysqli_insert_id($conn);
}

function bookTour($conn, $tourId, $fio, $phone)
{
    if ($fio === '' || $phone === '') {
        throw new RuntimeException('Заполните ФИО и телефон клиента.');
    }

    $tour = fetchOne($conn, 'SELECT price, seats FROM tours WHERE id = ?', 'i', [$tourId]);
    if (!$tour) {
        throw new RuntimeException('Тур не найден.');
    }
    if ($tour['seats'] <= 0) {
        throw new RuntimeException('На этот тур не осталось мест.');
    }

    mysqli_begin_transaction($conn);
    try {
        $clientId = findOrCreateClient($conn, $fio, $phone);
        runQuery($conn, 'UPDATE tours SET seats = seats - 1 WHERE id = ?', 'i', [$tourId]);
        runQuery(
            $conn,
            'INSERT INTO orders (client_id, tour_id, employee_id, created_at, status, total_sum) VALUES (?, ?, ?, ?, ?, ?)',
            'iiissd',
            [$clientId, $tourId, DEFAULT_MANAGER_ID, date('Y-m-d'), 'Новая', $tour['price']]
        );
        mysqli_commit($conn);
    } catch (Exception $exception) {
        mysqli_rollback($conn);
        throw new RuntimeException('Не удалось сохранить заявку, попробуйте ещё раз.');
    }
}

function changeOrderStatus($conn, $orderId, $newStatus)
{
    $order = fetchOne($conn, 'SELECT status, tour_id, total_sum FROM orders WHERE id = ?', 'i', [$orderId]);
    if (!$order) {
        throw new RuntimeException('Заявка не найдена.');
    }
    if (!in_array($newStatus, getAllowedTransitions($order['status']))) {
        throw new RuntimeException("Из статуса «{$order['status']}» нельзя перейти в «{$newStatus}».");
    }

    $today = date('Y-m-d');

    mysqli_begin_transaction($conn);
    try {
        runQuery($conn, 'UPDATE orders SET status = ? WHERE id = ?', 'si', [$newStatus, $orderId]);

        if ($newStatus === 'Подтверждена') {
            $contractNumber = 'ДОГ-' . date('Y') . '/' . str_pad($orderId, 4, '0', STR_PAD_LEFT);
            runQuery(
                $conn,
                'INSERT IGNORE INTO contracts (order_id, contract_number, signed_at) VALUES (?, ?, ?)',
                'iss',
                [$orderId, $contractNumber, $today]
            );
        }

        if ($newStatus === 'Оплачена') {
            runQuery(
                $conn,
                'INSERT INTO payments (order_id, amount, paid_at) VALUES (?, ?, ?)',
                'ids',
                [$orderId, $order['total_sum'], $today]
            );
        }

        if ($newStatus === 'Отменена') {
            runQuery($conn, 'UPDATE tours SET seats = seats + 1 WHERE id = ?', 'i', [$order['tour_id']]);
        }

        mysqli_commit($conn);
    } catch (Exception $exception) {
        mysqli_rollback($conn);
        throw new RuntimeException('Не удалось изменить статус заявки.');
    }
}

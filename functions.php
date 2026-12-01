<?php
require_once __DIR__ . '/db.php';

const DEFAULT_MANAGER_ID = 1;

const ROLE_NAMES = [
    'admin'      => 'Администратор',
    'manager'    => 'Менеджер',
    'accountant' => 'Бухгалтер',
];

const ROLE_STATUSES = [
    'admin'      => ['Подтверждена', 'Оплачена', 'Завершена', 'Отменена'],
    'manager'    => ['Подтверждена', 'Отменена'],
    'accountant' => ['Оплачена', 'Завершена'],
];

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

function roleCanSetStatus($role, $status)
{
    return in_array($status, ROLE_STATUSES[$role] ?? [], true);
}

function normalizeFio($fio)
{
    return preg_replace('/\s+/u', ' ', trim($fio));
}

function validateFio($fio)
{
    if ($fio === '') {
        return 'Введите ФИО клиента.';
    }
    if (mb_strlen($fio) < 5 || mb_strlen($fio) > 150) {
        return 'ФИО должно содержать от 5 до 150 символов.';
    }
    if (!preg_match('/^[\p{L}\s\-\.]+$/u', $fio)) {
        return 'ФИО может содержать только буквы, пробелы, дефис и точку.';
    }
    if (!preg_match('/\p{L}{2}/u', $fio)) {
        return 'ФИО должно содержать буквы.';
    }
    return null;
}

function normalizePhone($phone)
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) === 11 && ($digits[0] === '8' || $digits[0] === '7')) {
        $digits = '7' . substr($digits, 1);
    }
    if (strlen($digits) === 10) {
        $digits = '7' . $digits;
    }
    return $digits;
}

function validatePhone($phone)
{
    $digits = normalizePhone($phone);
    if ($digits === '') {
        return 'Введите телефон клиента.';
    }
    if (strlen($digits) < 10 || strlen($digits) > 11) {
        return 'Телефон должен содержать от 10 до 11 цифр.';
    }
    return null;
}

function formatPhone($phone)
{
    $digits = normalizePhone($phone);
    if (strlen($digits) === 11) {
        return sprintf('+7 (%s) %s-%s-%s', substr($digits, 1, 3), substr($digits, 4, 3), substr($digits, 7, 2), substr($digits, 9, 2));
    }
    return $digits;
}

function phoneDigitsSql($column)
{
    return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($column, ' ', ''), '(', ''), ')', ''), '-', ''), '+', '')";
}

function digitsPattern($text)
{
    $digits = preg_replace('/\D+/', '', $text);
    return $digits === '' ? '#' : "%$digits%";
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

function bookTour($conn, $tourId, $fio, $phone, $employeeId = DEFAULT_MANAGER_ID)
{
    $fio = normalizeFio($fio);
    $problem = validateFio($fio) ?? validatePhone($phone);
    if ($problem !== null) {
        throw new RuntimeException($problem);
    }
    $phone = formatPhone($phone);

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
            [$clientId, $tourId, $employeeId, date('Y-m-d'), 'Новая', $tour['price']]
        );
        mysqli_commit($conn);
    } catch (Exception $exception) {
        mysqli_rollback($conn);
        throw new RuntimeException('Не удалось сохранить заявку, попробуйте ещё раз.');
    }
}

function changeOrderStatus($conn, $orderId, $newStatus, $role)
{
    $order = fetchOne($conn, 'SELECT status, tour_id, total_sum FROM orders WHERE id = ?', 'i', [$orderId]);
    if (!$order) {
        throw new RuntimeException('Заявка не найдена.');
    }
    if (!roleCanSetStatus($role, $newStatus)) {
        throw new RuntimeException("Ваша роль не может установить статус «{$newStatus}».");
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

function validateTour($title, $country, $price, $seats)
{
    if (mb_strlen($title) < 2 || mb_strlen($title) > 150) {
        return 'Название тура должно содержать от 2 до 150 символов.';
    }
    if (mb_strlen($country) < 2 || mb_strlen($country) > 100) {
        return 'Страна должна содержать от 2 до 100 символов.';
    }
    if (!is_numeric($price) || $price <= 0 || $price > 10000000) {
        return 'Цена должна быть числом больше 0 и не более 10 000 000.';
    }
    if (!ctype_digit((string)$seats) || $seats > 500) {
        return 'Число мест должно быть целым числом от 0 до 500.';
    }
    return null;
}

function addTour($conn, $title, $country, $price, $seats)
{
    $problem = validateTour($title, $country, $price, $seats);
    if ($problem !== null) {
        throw new RuntimeException($problem);
    }
    runQuery($conn, 'INSERT INTO tours (title, country, price, seats) VALUES (?, ?, ?, ?)', 'ssdi', [$title, $country, $price, (int)$seats]);
}

function updateTour($conn, $id, $title, $country, $price, $seats)
{
    $problem = validateTour($title, $country, $price, $seats);
    if ($problem !== null) {
        throw new RuntimeException($problem);
    }
    runQuery($conn, 'UPDATE tours SET title = ?, country = ?, price = ?, seats = ? WHERE id = ?', 'ssdii', [$title, $country, $price, (int)$seats, $id]);
}

function deleteTour($conn, $id)
{
    $used = fetchOne($conn, 'SELECT COUNT(*) AS n FROM orders WHERE tour_id = ?', 'i', [$id]);
    if ($used['n'] > 0) {
        throw new RuntimeException('Нельзя удалить тур, по которому есть заявки.');
    }
    runQuery($conn, 'DELETE FROM tours WHERE id = ?', 'i', [$id]);
}

function createUser($conn, $login, $password, $role, $fio)
{
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $login)) {
        throw new RuntimeException('Логин: от 3 до 30 символов, строчные латинские буквы, цифры и подчёркивание.');
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        throw new RuntimeException('Пароль: не короче 8 символов, должен содержать букву и цифру.');
    }
    if (!isset(ROLE_NAMES[$role])) {
        throw new RuntimeException('Выберите роль из списка.');
    }
    $fio = normalizeFio($fio);
    if (validateFio($fio) !== null) {
        throw new RuntimeException('Введите корректное ФИО сотрудника.');
    }
    if (fetchOne($conn, 'SELECT id FROM users WHERE login = ?', 's', [$login])) {
        throw new RuntimeException('Пользователь с таким логином уже существует.');
    }
    runQuery(
        $conn,
        'INSERT INTO users (login, password_hash, role, fio, created_at) VALUES (?, ?, ?, ?, ?)',
        'sssss',
        [$login, password_hash($password, PASSWORD_DEFAULT), $role, $fio, date('Y-m-d')]
    );
}

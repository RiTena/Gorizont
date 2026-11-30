<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'tour_agency';

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die('Ошибка подключения к базе данных: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

function getAllowedTransitions($currentStatus) {
    $flow = [
        'Новая'        => ['Подтверждена', 'Отменена'],
        'Подтверждена' => ['Оплачена', 'Отменена'],
        'Оплачена'     => ['Завершена'],
        'Отменена'     => [],
        'Завершена'    => []
    ];

    return $flow[$currentStatus] ?? [];
}
?>
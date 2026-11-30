<?php
require_once 'auth.php';
requireRole(['admin']);

$title = 'Пользователи';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    try {
        createUser($conn, trim($_POST['login'] ?? ''), $_POST['password'] ?? '', $_POST['role'] ?? '', $_POST['fio'] ?? '');
        setFlash('success', 'Пользователь создан.');
    } catch (RuntimeException $exception) {
        setFlash('error', $exception->getMessage());
    }
    redirect('users.php');
}

$users = fetchAll($conn, 'SELECT login, fio, role, is_active, created_at FROM users ORDER BY id');

require 'header.php';
?>
<h1 class="page-title">Пользователи системы</h1>

<form method="POST" class="add-form">
    <?= csrfField() ?>
    <input type="text" name="fio" placeholder="ФИО сотрудника" maxlength="150" required>
    <input type="text" name="login" placeholder="Логин (латиница)" maxlength="30" required>
    <input type="password" name="password" placeholder="Пароль от 8 символов" autocomplete="new-password" required>
    <select name="role" required>
        <?php foreach (ROLE_NAMES as $code => $name): ?>
            <option value="<?= e($code) ?>"><?= e($name) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary">Создать</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>ФИО</th><th>Логин</th><th>Роль</th><th>Создан</th><th>Статус</th></tr>
        </thead>
        <tbody>
            <?php foreach ($users as $row): ?>
                <tr>
                    <td><?= e($row['fio']) ?></td>
                    <td><?= e($row['login']) ?></td>
                    <td><?= e(ROLE_NAMES[$row['role']] ?? $row['role']) ?></td>
                    <td><?= date('d.m.Y', strtotime($row['created_at'])) ?></td>
                    <td><?= $row['is_active'] ? 'Активен' : 'Отключён' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require 'footer.php'; ?>

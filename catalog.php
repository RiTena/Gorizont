<?php
require_once 'auth.php';
requireRole(['admin']);

$title = 'Каталог туров';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $fields = [
        trim($_POST['title'] ?? ''),
        trim($_POST['country'] ?? ''),
        str_replace(',', '.', trim($_POST['price'] ?? '')),
        trim($_POST['seats'] ?? ''),
    ];
    try {
        if ($action === 'add') {
            addTour($conn, ...$fields);
            setFlash('success', 'Тур добавлен в каталог.');
        } elseif ($action === 'update') {
            updateTour($conn, $id, ...$fields);
            setFlash('success', 'Изменения сохранены.');
        } elseif ($action === 'delete') {
            deleteTour($conn, $id);
            setFlash('success', 'Тур удалён из каталога.');
        }
    } catch (RuntimeException $exception) {
        setFlash('error', $exception->getMessage());
    }
    redirect('catalog.php');
}

$tours = fetchAll($conn, 'SELECT * FROM tours ORDER BY id');

require 'header.php';
?>
<h1 class="page-title">Управление каталогом</h1>

<form method="POST" class="add-form">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="add">
    <input type="text" name="title" placeholder="Название тура" maxlength="150" required>
    <input type="text" name="country" placeholder="Страна" maxlength="100" required>
    <input type="number" name="price" placeholder="Цена, ₽" min="1" step="0.01" required>
    <input type="number" name="seats" placeholder="Мест" min="0" max="500" required>
    <button class="btn btn-primary">Добавить</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>№</th><th>Название</th><th>Страна</th><th>Цена, ₽</th><th>Мест</th><th>Действия</th></tr>
        </thead>
        <tbody>
            <?php foreach ($tours as $tour): ?>
                <?php $f = 'row' . (int)$tour['id']; ?>
                <tr>
                    <td>
                        <?= (int)$tour['id'] ?>
                        <form id="<?= $f ?>" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$tour['id'] ?>">
                        </form>
                    </td>
                    <td><input form="<?= $f ?>" type="text" name="title" value="<?= e($tour['title']) ?>" maxlength="150" required></td>
                    <td><input form="<?= $f ?>" type="text" name="country" value="<?= e($tour['country']) ?>" maxlength="100" required></td>
                    <td><input form="<?= $f ?>" type="number" name="price" value="<?= e($tour['price']) ?>" min="1" step="0.01" required></td>
                    <td><input form="<?= $f ?>" type="number" name="seats" value="<?= (int)$tour['seats'] ?>" min="0" max="500" required></td>
                    <td>
                        <div class="row-actions">
                            <button form="<?= $f ?>" name="action" value="update" class="btn btn-primary btn-small">Сохранить</button>
                            <button form="<?= $f ?>" name="action" value="delete" class="btn btn-danger btn-small"
                                onclick="return confirm('Удалить тур «<?= e($tour['title']) ?>»?');">Удалить</button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require 'footer.php'; ?>

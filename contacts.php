<?php
require_once 'auth.php';
requireLogin();

$title = 'Команда';

$employees = fetchAll($conn, "
    SELECT e.fio, e.role, COUNT(o.id) AS orders_count
    FROM employees e
    LEFT JOIN orders o ON o.employee_id = e.id
    GROUP BY e.id
    ORDER BY e.id
");

require 'header.php';
?>
<h1 class="page-title">Наша команда</h1>
<p class="note">Новые заявки сейчас достаются первому менеджеру из списка.</p>

<div class="card-grid">
    <?php foreach ($employees as $employee): ?>
        <article class="tour-card">
            <small><?= e($employee['role']) ?></small>
            <h3><?= e($employee['fio']) ?></h3>
            <div class="tour-bottom">
                <span>Ведёт заявок</span>
                <b><?= (int)$employee['orders_count'] ?></b>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php require 'footer.php'; ?>

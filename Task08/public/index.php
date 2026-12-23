<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

$error = null;
$masters = [];
$notice = isset($_GET['notice']) ? (string) $_GET['notice'] : '';

try {
    $pdo = getDb();
    $stmt = $pdo->query(
        'SELECT id, last_name, first_name, middle_name, phone, specialization, salary_percent, hire_date, fire_date, is_active
         FROM masters
         ORDER BY last_name COLLATE NOCASE ASC, first_name COLLATE NOCASE ASC, id ASC'
    );
    $masters = $stmt->fetchAll();
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Парикмахерская — Мастера</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; background: #f8fafc; color: #0f172a; }
        .wrap { max-width: 1100px; margin: 0 auto; background: #fff; padding: 1.5rem 2rem; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .nav { display: flex; gap: .75rem; margin-bottom: 1.25rem; flex-wrap: wrap; }
        .btn { display: inline-block; padding: .45rem .8rem; border-radius: 6px; text-decoration: none; border: 1px solid #cbd5e1; color: #0f172a; background: #f1f5f9; font-size: .9rem; }
        .btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
        .btn-danger { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }
        table { width: 100%; border-collapse: collapse; margin-top: .75rem; }
        th, td { border: 1px solid #e2e8f0; padding: .55rem .7rem; text-align: left; vertical-align: middle; }
        th { background: #f8fafc; }
        .actions { display: flex; gap: .35rem; flex-wrap: wrap; }
        .badge-fired { color: #b91c1c; font-weight: 600; }
        .notice { padding: .7rem 1rem; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; margin-bottom: 1rem; }
        .error { padding: .7rem 1rem; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 6px; margin-bottom: 1rem; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Мастера парикмахерской</h1>

    <div class="nav">
        <a class="btn btn-primary" href="appointment.php">Предварительная запись</a>
        <a class="btn" href="master_form.php">Добавить мастера</a>
    </div>

    <?php if ($notice !== ''): ?>
        <div class="notice"><?= h($notice) ?></div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="error"><?= h($error) ?></div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>№</th>
                <th>ФИО</th>
                <th>Телефон</th>
                <th>Специализация</th>
                <th>% ЗП</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($masters as $m): ?>
                <?php
                $id = (int) $m['id'];
                $fio = trim($m['last_name'] . ' ' . $m['first_name'] . ' ' . ($m['middle_name'] ?? ''));
                ?>
                <tr>
                    <td><?= $id ?></td>
                    <td><?= h($fio) ?></td>
                    <td><?= h($m['phone']) ?></td>
                    <td><?= h(specializationLabel((string) $m['specialization'])) ?></td>
                    <td><?= h((string) $m['salary_percent']) ?>%</td>
                    <td>
                        <?php if ((int) $m['is_active'] === 1): ?>
                            Работает
                        <?php else: ?>
                            <span class="badge-fired">Уволен<?= $m['fire_date'] ? ' (' . h($m['fire_date']) . ')' : '' ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a class="btn" href="master_form.php?id=<?= $id ?>">Редактировать</a>
                        <a class="btn btn-danger" href="master_delete.php?id=<?= $id ?>">Удалить</a>
                        <a class="btn" href="schedule.php?master_id=<?= $id ?>">График</a>
                        <a class="btn" href="completed_works.php?master_id=<?= $id ?>">Выполненные работы</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div style="margin-top: 1.25rem;">
        <a class="btn btn-primary" href="master_form.php">Добавить</a>
    </div>
</div>
</body>
</html>

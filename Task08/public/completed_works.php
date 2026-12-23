<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

$pdo = getDb();
$masterId = isset($_GET['master_id']) && filter_var($_GET['master_id'], FILTER_VALIDATE_INT) ? (int) $_GET['master_id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM masters WHERE id = :id');
$stmt->execute([':id' => $masterId]);
$master = $stmt->fetch();
if (!$master) {
    redirect('index.php?notice=' . urlencode('Мастер не найден'));
}

$worksStmt = $pdo->prepare(
    'SELECT cw.work_datetime, s.name AS service_name, cw.actual_price, cw.applied_salary_percent
     FROM completed_works cw
     JOIN services s ON s.id = cw.service_id
     WHERE cw.master_id = :mid
     ORDER BY cw.work_datetime DESC, cw.id DESC'
);
$worksStmt->execute([':mid' => $masterId]);
$works = $worksStmt->fetchAll();

$totalRevenue = 0.0;
$totalSalary = 0.0;
foreach ($works as $w) {
    $price = (float) $w['actual_price'];
    $pct = (float) $w['applied_salary_percent'];
    $totalRevenue += $price;
    $totalSalary += $price * $pct / 100.0;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Выполненные работы</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; background: #f8fafc; }
        .wrap { max-width: 820px; margin: 0 auto; background: #fff; padding: 1.5rem 2rem; border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        th, td { border: 1px solid #e2e8f0; padding: .5rem .7rem; text-align: left; }
        .num { text-align: right; }
        .btn { display: inline-block; padding: .45rem .8rem; border-radius: 6px; border: 1px solid #cbd5e1; background: #f1f5f9; text-decoration: none; color: #0f172a; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Выполненные работы: <?= h($master['last_name'] . ' ' . $master['first_name']) ?></h1>
    <p><a class="btn" href="index.php">К списку мастеров</a></p>

    <table>
        <thead>
        <tr><th>Дата и время</th><th>Услуга</th><th>Стоимость</th><th>% ЗП</th></tr>
        </thead>
        <tbody>
        <?php foreach ($works as $w): ?>
            <tr>
                <td><?= h($w['work_datetime']) ?></td>
                <td><?= h($w['service_name']) ?></td>
                <td class="num"><?= number_format((float) $w['actual_price'], 2, '.', ' ') ?></td>
                <td class="num"><?= h((string) $w['applied_salary_percent']) ?>%</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p>
        Итого выручка: <strong><?= number_format($totalRevenue, 2, '.', ' ') ?></strong> |
        Начислено по %: <strong><?= number_format($totalSalary, 2, '.', ' ') ?></strong>
    </p>
</div>
</body>
</html>

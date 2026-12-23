<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

$pdo = getDb();
$id = isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM masters WHERE id = :id');
$stmt->execute([':id' => $id]);
$master = $stmt->fetch();
if (!$master) {
    redirect('index.php?notice=' . urlencode('Мастер не найден'));
}

$worksCount = (int) $pdo->query("SELECT COUNT(*) FROM completed_works WHERE master_id = {$id}")->fetchColumn();
$apptCount = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE master_id = {$id}")->fetchColumn();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'fire') {
        $fireDate = trim((string) ($_POST['fire_date'] ?? date('Y-m-d')));
        $upd = $pdo->prepare('UPDATE masters SET is_active = 0, fire_date = :fire_date WHERE id = :id');
        $upd->execute([':fire_date' => $fireDate ?: date('Y-m-d'), ':id' => $id]);
        redirect('index.php?notice=' . urlencode('Мастер отмечен как уволенный, история сохранена'));
    }
    if ($action === 'delete') {
        try {
            $del = $pdo->prepare('DELETE FROM masters WHERE id = :id');
            $del->execute([':id' => $id]);
            redirect('index.php?notice=' . urlencode('Запись о мастере удалена'));
        } catch (PDOException) {
            $error = 'Нельзя физически удалить мастера, у которого есть записи или выполненные работы. Используйте «Уволить».';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Удаление мастера</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; background: #f8fafc; }
        .wrap { max-width: 540px; margin: 0 auto; background: #fff; padding: 1.5rem 2rem; border-radius: 10px; }
        .btn { padding: .5rem 1rem; border-radius: 6px; border: 1px solid #cbd5e1; background: #f1f5f9; text-decoration: none; color: #0f172a; cursor: pointer; }
        .btn-warn { background: #fef3c7; border-color: #f59e0b; color: #92400e; }
        .btn-danger { background: #dc2626; border-color: #dc2626; color: #fff; }
        .error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: .75rem; border-radius: 6px; margin-bottom: 1rem; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Удаление записи о мастере</h1>
    <p><strong><?= h($master['last_name'] . ' ' . $master['first_name']) ?></strong> (ID: <?= $id ?>)</p>
    <p>Выполненных работ: <strong><?= $worksCount ?></strong>, записей: <strong><?= $apptCount ?></strong>.</p>

    <?php if ($error !== null): ?>
        <div class="error"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" style="display: flex; flex-direction: column; gap: .75rem;">
        <label>
            Дата увольнения:
            <input type="date" name="fire_date" value="<?= h($master['fire_date'] ?: date('Y-m-d')) ?>">
        </label>
        <div style="display: flex; gap: .5rem; flex-wrap: wrap;">
            <button class="btn btn-warn" type="submit" name="action" value="fire">Уволить (сохранить историю)</button>
            <button class="btn btn-danger" type="submit" name="action" value="delete">Удалить из БД</button>
            <a class="btn" href="index.php">Отмена</a>
        </div>
    </form>
</div>
</body>
</html>

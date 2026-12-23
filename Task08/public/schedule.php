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

$errors = [];
$editId = isset($_GET['edit_id']) && filter_var($_GET['edit_id'], FILTER_VALIDATE_INT) ? (int) $_GET['edit_id'] : null;
$editing = ['id' => null, 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '18:00'];

if ($editId !== null) {
    $s = $pdo->prepare('SELECT * FROM master_schedules WHERE id = :id AND master_id = :mid');
    $s->execute([':id' => $editId, ':mid' => $masterId]);
    if ($row = $s->fetch()) {
        $editing = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $op = (string) ($_POST['op'] ?? 'save');

    if ($op === 'delete') {
        $rowId = (int) ($_POST['schedule_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM master_schedules WHERE id = :id AND master_id = :mid');
        $del->execute([':id' => $rowId, ':mid' => $masterId]);
        redirect("schedule.php?master_id={$masterId}");
    }

    $day = (int) ($_POST['day_of_week'] ?? 0);
    $start = trim((string) ($_POST['start_time'] ?? ''));
    $end = trim((string) ($_POST['end_time'] ?? ''));
    $rowId = isset($_POST['schedule_id']) && $_POST['schedule_id'] !== '' ? (int) $_POST['schedule_id'] : null;

    if ($day < 1 || $day > 7) {
        $errors[] = 'День недели должен быть от 1 до 7.';
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end) || $end <= $start) {
        $errors[] = 'Укажите корректные интервалы времени (окончание позже начала).';
    }

    if ($errors === []) {
        try {
            if ($rowId !== null) {
                $upd = $pdo->prepare(
                    'UPDATE master_schedules SET day_of_week = :day, start_time = :start, end_time = :end
                     WHERE id = :id AND master_id = :mid'
                );
                $upd->execute([':day' => $day, ':start' => $start, ':end' => $end, ':id' => $rowId, ':mid' => $masterId]);
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO master_schedules (master_id, day_of_week, start_time, end_time)
                     VALUES (:mid, :day, :start, :end)'
                );
                $ins->execute([':mid' => $masterId, ':day' => $day, ':start' => $start, ':end' => $end]);
            }
            redirect("schedule.php?master_id={$masterId}");
        } catch (PDOException) {
            $errors[] = 'Для этого мастера уже задан график на выбранный день недели.';
        }
    }
    $editing = ['id' => $rowId, 'day_of_week' => $day, 'start_time' => $start, 'end_time' => $end];
}

$listStmt = $pdo->prepare('SELECT * FROM master_schedules WHERE master_id = :mid ORDER BY day_of_week ASC');
$listStmt->execute([':mid' => $masterId]);
$schedules = $listStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>График мастера</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; background: #f8fafc; }
        .wrap { max-width: 820px; margin: 0 auto; background: #fff; padding: 1.5rem 2rem; border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        th, td { border: 1px solid #e2e8f0; padding: .5rem .7rem; text-align: left; }
        .btn { padding: .4rem .75rem; border-radius: 6px; border: 1px solid #cbd5e1; background: #f1f5f9; text-decoration: none; color: #0f172a; cursor: pointer; }
        .btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
        .btn-danger { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }
        .errors { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: .75rem; border-radius: 6px; margin-bottom: 1rem; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>График: <?= h($master['last_name'] . ' ' . $master['first_name']) ?></h1>
    <p><a class="btn" href="index.php">К списку мастеров</a></p>

    <?php if ($errors !== []): ?>
        <div class="errors">
            <?php foreach ($errors as $err): ?><?= h($err) ?><br><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <table>
        <thead>
        <tr><th>День недели</th><th>Начало</th><th>Окончание</th><th>Действия</th></tr>
        </thead>
        <tbody>
        <?php foreach ($schedules as $row): ?>
            <tr>
                <td><?= h(dayOfWeekLabel((int) $row['day_of_week'])) ?></td>
                <td><?= h($row['start_time']) ?></td>
                <td><?= h($row['end_time']) ?></td>
                <td style="display:flex; gap:.4rem;">
                    <a class="btn" href="schedule.php?master_id=<?= $masterId ?>&edit_id=<?= (int) $row['id'] ?>">Редактировать</a>
                    <form method="post" style="margin:0;">
                        <input type="hidden" name="op" value="delete">
                        <input type="hidden" name="schedule_id" value="<?= (int) $row['id'] ?>">
                        <button class="btn btn-danger" type="submit">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2><?= $editing['id'] ? 'Редактировать слот' : 'Добавить день в график' ?></h2>
    <form method="post" style="display:flex; gap:.75rem; flex-wrap:wrap; align-items:end;">
        <input type="hidden" name="op" value="save">
        <?php if ($editing['id']): ?>
            <input type="hidden" name="schedule_id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>
        <label>День
            <select name="day_of_week">
                <?php for ($d = 1; $d <= 7; $d++): ?>
                    <option value="<?= $d ?>" <?= (int) $editing['day_of_week'] === $d ? 'selected' : '' ?>><?= h(dayOfWeekLabel($d)) ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label>С <input type="time" name="start_time" required value="<?= h($editing['start_time']) ?>"></label>
        <label>До <input type="time" name="end_time" required value="<?= h($editing['end_time']) ?>"></label>
        <button class="btn btn-primary" type="submit">Сохранить</button>
    </form>
</div>
</body>
</html>

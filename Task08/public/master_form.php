<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

$pdo = getDb();
$id = isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT) ? (int) $_GET['id'] : null;
$errors = [];

$master = [
    'last_name' => '',
    'first_name' => '',
    'middle_name' => '',
    'phone' => '',
    'specialization' => 'universal',
    'salary_percent' => '40',
    'hire_date' => date('Y-m-d'),
    'fire_date' => '',
    'is_active' => 1,
];

if ($id !== null) {
    $stmt = $pdo->prepare('SELECT * FROM masters WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $found = $stmt->fetch();
    if (!$found) {
        redirect('index.php?notice=' . urlencode('Мастер не найден'));
    }
    $master = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $master['last_name'] = trim((string) ($_POST['last_name'] ?? ''));
    $master['first_name'] = trim((string) ($_POST['first_name'] ?? ''));
    $master['middle_name'] = trim((string) ($_POST['middle_name'] ?? ''));
    $master['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $master['specialization'] = (string) ($_POST['specialization'] ?? 'universal');
    $master['salary_percent'] = trim((string) ($_POST['salary_percent'] ?? ''));
    $master['hire_date'] = trim((string) ($_POST['hire_date'] ?? date('Y-m-d')));
    $master['fire_date'] = trim((string) ($_POST['fire_date'] ?? ''));
    $master['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    if ($master['last_name'] === '' || $master['first_name'] === '') {
        $errors[] = 'Фамилия и имя обязательны.';
    }
    if ($master['phone'] === '') {
        $errors[] = 'Телефон обязателен.';
    }
    if (!in_array($master['specialization'], ['male', 'female', 'universal'], true)) {
        $errors[] = 'Некорректная специализация.';
    }
    $pct = filter_var($master['salary_percent'], FILTER_VALIDATE_FLOAT);
    if ($pct === false || $pct <= 0 || $pct > 100) {
        $errors[] = 'Процент ЗП должен быть в диапазоне (0; 100].';
    }
    if ($master['is_active'] === 0 && $master['fire_date'] === '') {
        $master['fire_date'] = date('Y-m-d');
    }
    if ($master['is_active'] === 1) {
        $master['fire_date'] = '';
    }

    if ($errors === []) {
        try {
            if ($id !== null) {
                $stmt = $pdo->prepare(
                    'UPDATE masters
                     SET last_name = :last_name,
                         first_name = :first_name,
                         middle_name = :middle_name,
                         phone = :phone,
                         specialization = :specialization,
                         salary_percent = :salary_percent,
                         hire_date = :hire_date,
                         fire_date = :fire_date,
                         is_active = :is_active
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':id' => $id,
                    ':last_name' => $master['last_name'],
                    ':first_name' => $master['first_name'],
                    ':middle_name' => $master['middle_name'] !== '' ? $master['middle_name'] : null,
                    ':phone' => $master['phone'],
                    ':specialization' => $master['specialization'],
                    ':salary_percent' => $pct,
                    ':hire_date' => $master['hire_date'],
                    ':fire_date' => $master['fire_date'] !== '' ? $master['fire_date'] : null,
                    ':is_active' => $master['is_active'],
                ]);
                redirect('index.php?notice=' . urlencode('Данные мастера обновлены'));
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO masters (last_name, first_name, middle_name, phone, specialization, salary_percent, hire_date, fire_date, is_active)
                     VALUES (:last_name, :first_name, :middle_name, :phone, :specialization, :salary_percent, :hire_date, :fire_date, :is_active)'
                );
                $stmt->execute([
                    ':last_name' => $master['last_name'],
                    ':first_name' => $master['first_name'],
                    ':middle_name' => $master['middle_name'] !== '' ? $master['middle_name'] : null,
                    ':phone' => $master['phone'],
                    ':specialization' => $master['specialization'],
                    ':salary_percent' => $pct,
                    ':hire_date' => $master['hire_date'],
                    ':fire_date' => $master['fire_date'] !== '' ? $master['fire_date'] : null,
                    ':is_active' => $master['is_active'],
                ]);
                redirect('index.php?notice=' . urlencode('Мастер добавлен'));
            }
        } catch (PDOException $e) {
            $errors[] = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $id !== null ? 'Редактирование мастера' : 'Новый мастер' ?></title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; background: #f8fafc; }
        .wrap { max-width: 560px; margin: 0 auto; background: #fff; padding: 1.5rem 2rem; border-radius: 10px; }
        .field { margin-bottom: .9rem; }
        label { display: block; font-weight: 600; margin-bottom: .25rem; }
        input[type=text], input[type=number], input[type=date], select { width: 100%; padding: .5rem; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        .errors { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: .75rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
        .btn { padding: .55rem 1rem; border-radius: 6px; border: 1px solid #cbd5e1; background: #f1f5f9; text-decoration: none; color: #0f172a; cursor: pointer; }
        .btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
    </style>
</head>
<body>
<div class="wrap">
    <h1><?= $id !== null ? 'Редактировать мастера #' . $id : 'Добавить мастера' ?></h1>

    <?php if ($errors !== []): ?>
        <div class="errors">
            <?php foreach ($errors as $err): ?>
                <div><?= h($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="field">
            <label for="last_name">Фамилия</label>
            <input id="last_name" name="last_name" type="text" required value="<?= h((string) $master['last_name']) ?>">
        </div>
        <div class="field">
            <label for="first_name">Имя</label>
            <input id="first_name" name="first_name" type="text" required value="<?= h((string) $master['first_name']) ?>">
        </div>
        <div class="field">
            <label for="middle_name">Отчество</label>
            <input id="middle_name" name="middle_name" type="text" value="<?= h((string) $master['middle_name']) ?>">
        </div>
        <div class="field">
            <label for="phone">Телефон</label>
            <input id="phone" name="phone" type="text" required value="<?= h((string) $master['phone']) ?>">
        </div>
        <div class="field">
            <label for="specialization">Специализация</label>
            <select id="specialization" name="specialization">
                <option value="male" <?= $master['specialization'] === 'male' ? 'selected' : '' ?>>Мужской</option>
                <option value="female" <?= $master['specialization'] === 'female' ? 'selected' : '' ?>>Женский</option>
                <option value="universal" <?= $master['specialization'] === 'universal' ? 'selected' : '' ?>>Универсал</option>
            </select>
        </div>
        <div class="field">
            <label for="salary_percent">Процент от выручки (%)</label>
            <input id="salary_percent" name="salary_percent" type="number" step="0.5" min="0.5" max="100" required value="<?= h((string) $master['salary_percent']) ?>">
        </div>
        <div class="field">
            <label for="hire_date">Дата приёма</label>
            <input id="hire_date" name="hire_date" type="date" required value="<?= h((string) $master['hire_date']) ?>">
        </div>
        <div class="field">
            <label><input type="checkbox" name="is_active" value="1" <?= (int) $master['is_active'] === 1 ? 'checked' : '' ?>> Работает в штате</label>
        </div>
        <div class="field">
            <label for="fire_date">Дата увольнения (если не работает)</label>
            <input id="fire_date" name="fire_date" type="date" value="<?= h((string) $master['fire_date']) ?>">
        </div>
        <button class="btn btn-primary" type="submit">Сохранить</button>
        <a class="btn" href="index.php">Назад</a>
    </form>
</div>
</body>
</html>

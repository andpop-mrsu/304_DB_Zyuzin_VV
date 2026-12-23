<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

$pdo = getDb();
$services = $pdo->query('SELECT id, name, target_gender, duration_minutes, price FROM services ORDER BY name ASC')->fetchAll();
$clients = $pdo->query('SELECT id, last_name, first_name, phone, gender FROM clients ORDER BY last_name ASC, first_name ASC')->fetchAll();

$errors = [];
$createdMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientId = (int) ($_POST['client_id'] ?? 0);
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $masterId = (int) ($_POST['master_id'] ?? 0);
    $date = trim((string) ($_POST['work_date'] ?? ''));
    $slot = trim((string) ($_POST['slot_time'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? ''));

    $svcStmt = $pdo->prepare('SELECT * FROM services WHERE id = :id');
    $svcStmt->execute([':id' => $serviceId]);
    $service = $svcStmt->fetch();

    $mstStmt = $pdo->prepare('SELECT * FROM masters WHERE id = :id AND is_active = 1');
    $mstStmt->execute([':id' => $masterId]);
    $master = $mstStmt->fetch();

    if (!$service) {
        $errors[] = 'Выберите услугу.';
    }
    if (!$master) {
        $errors[] = 'Выберите активного мастера.';
    }
    if ($service && $master && $master['specialization'] !== 'universal' && $master['specialization'] !== $service['target_gender']) {
        $errors[] = 'Выбранный мастер не подходит под профиль услуги.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $slot)) {
        $errors[] = 'Выберите дату и доступное время.';
    }

    if ($errors === []) {
        $startDt = $date . ' ' . $slot;
        $endDt = date('Y-m-d H:i', strtotime($startDt) + ((int) $service['duration_minutes']) * 60);

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare(
                'INSERT INTO appointments (client_id, master_id, start_datetime, end_datetime, status, notes)
                 VALUES (:cid, :mid, :start_dt, :end_dt, \'scheduled\', :notes)'
            );
            $ins->execute([
                ':cid' => $clientId,
                ':mid' => $masterId,
                ':start_dt' => $startDt,
                ':end_dt' => $endDt,
                ':notes' => $notes !== '' ? $notes : null,
            ]);
            $apptId = (int) $pdo->lastInsertId();

            $link = $pdo->prepare(
                'INSERT INTO appointment_services (appointment_id, service_id) VALUES (:aid, :sid)'
            );
            $link->execute([':aid' => $apptId, ':sid' => $serviceId]);

            $pdo->commit();
            $createdMessage = "Запись #{$apptId} создана на {$startDt} — {$endDt}.";
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Ошибка при сохранении записи: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Предварительная запись</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem; background: #f8fafc; }
        .wrap { max-width: 600px; margin: 0 auto; background: #fff; padding: 1.5rem 2rem; border-radius: 10px; }
        .field { margin-bottom: .9rem; }
        label { display: block; font-weight: 600; margin-bottom: .25rem; }
        select, input[type=date], input[type=text] { width: 100%; padding: .5rem; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        .btn { padding: .55rem 1rem; border-radius: 6px; border: 1px solid #cbd5e1; background: #f1f5f9; text-decoration: none; color: #0f172a; cursor: pointer; }
        .btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
        .ok { background: #ecfdf5; border: 1px solid #a7f3d0; padding: .75rem; border-radius: 6px; margin-bottom: 1rem; }
        .errors { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: .75rem; border-radius: 6px; margin-bottom: 1rem; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Предварительная запись</h1>
    <p><a class="btn" href="index.php">К списку мастеров</a></p>

    <?php if ($createdMessage !== null): ?>
        <div class="ok"><?= h($createdMessage) ?></div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="errors">
            <?php foreach ($errors as $err): ?><div><?= h($err) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="field">
            <label for="client_id">Клиент</label>
            <select id="client_id" name="client_id" required>
                <?php foreach ($clients as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= h($c['last_name'] . ' ' . $c['first_name'] . ' (' . $c['phone'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="service_id">1. Услуга</label>
            <select id="service_id" name="service_id" required>
                <option value="">— выберите услугу —</option>
                <?php foreach ($services as $s): ?>
                    <option value="<?= (int) $s['id'] ?>">
                        <?= h($s['name']) ?> (<?= h(specializationLabel((string) $s['target_gender'])) ?>, <?= (int) $s['duration_minutes'] ?> мин)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="work_date">Дата</label>
            <input id="work_date" name="work_date" type="date" required value="<?= h(date('Y-m-d', strtotime('+1 day'))) ?>">
        </div>

        <div class="field">
            <label for="master_id">2. Мастер (по профилю услуги)</label>
            <select id="master_id" name="master_id" required>
                <option value="">— сначала выберите услугу —</option>
            </select>
        </div>

        <div class="field">
            <label for="slot_time">3. Доступное время</label>
            <select id="slot_time" name="slot_time" required>
                <option value="">— выберите мастера и дату —</option>
            </select>
        </div>

        <div class="field">
            <label for="notes">Примечание</label>
            <input id="notes" name="notes" type="text">
        </div>

        <button class="btn btn-primary" type="submit">Записать</button>
    </form>
</div>

<script>
const serviceEl = document.getElementById('service_id');
const dateEl = document.getElementById('work_date');
const masterEl = document.getElementById('master_id');
const slotEl = document.getElementById('slot_time');

async function loadMasters() {
    const serviceId = serviceEl.value;
    masterEl.innerHTML = '<option value="">— выберите мастера —</option>';
    slotEl.innerHTML = '<option value="">— выберите мастера и дату —</option>';
    if (!serviceId) return;

    const res = await fetch(`api_slots.php?service_id=${encodeURIComponent(serviceId)}`);
    const data = await res.json();
    for (const m of data.masters || []) {
        const opt = document.createElement('option');
        opt.value = m.id;
        opt.textContent = `${m.last_name} ${m.first_name}`;
        masterEl.appendChild(opt);
    }
}

async function loadSlots() {
    const serviceId = serviceEl.value;
    const masterId = masterEl.value;
    const dateVal = dateEl.value;
    slotEl.innerHTML = '<option value="">— нет свободных слотов —</option>';
    if (!serviceId || !masterId || !dateVal) return;

    const res = await fetch(`api_slots.php?service_id=${encodeURIComponent(serviceId)}&master_id=${encodeURIComponent(masterId)}&date=${encodeURIComponent(dateVal)}`);
    const data = await res.json();
    slotEl.innerHTML = '';
    if (!data.slots || data.slots.length === 0) {
        slotEl.innerHTML = '<option value="">— нет свободных слотов —</option>';
        return;
    }
    for (const s of data.slots) {
        const opt = document.createElement('option');
        opt.value = s;
        opt.textContent = s;
        slotEl.appendChild(opt);
    }
}

serviceEl.addEventListener('change', loadMasters);
masterEl.addEventListener('change', loadSlots);
dateEl.addEventListener('change', loadSlots);
</script>
</body>
</html>

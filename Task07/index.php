<?php

declare(strict_types=1);

$dbPath = getenv('BARBERSHOP_DB') ?: __DIR__ . '/../Task06/barbershop.db';
$errorMessage = null;
$masters = [];
$completedWorks = [];
$selectedMasterId = null;

if (!is_file($dbPath)) {
    $errorMessage = 'Database file not found: ' . $dbPath;
} else {
    try {
        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $mastersStmt = $pdo->query(
            'SELECT id, last_name, first_name, middle_name, is_active
             FROM masters
             ORDER BY last_name ASC, first_name ASC, id ASC'
        );
        $masters = $mastersStmt->fetchAll();

        $validMasterIds = [];
        foreach ($masters as $master) {
            $validMasterIds[(int) $master['id']] = true;
        }

        $rawMasterId = $_GET['master_id'] ?? '';
        if ($rawMasterId !== '' && filter_var($rawMasterId, FILTER_VALIDATE_INT) !== false) {
            $candidateId = (int) $rawMasterId;
            if (isset($validMasterIds[$candidateId])) {
                $selectedMasterId = $candidateId;
            }
        }

        $sql = 'SELECT
                    m.id AS master_id,
                    TRIM(m.last_name || \' \' || m.first_name || \' \' || COALESCE(m.middle_name, \'\')) AS full_name,
                    cw.work_datetime,
                    s.name AS service_name,
                    cw.actual_price
                FROM completed_works AS cw
                INNER JOIN masters AS m ON m.id = cw.master_id
                INNER JOIN services AS s ON s.id = cw.service_id';

        $params = [];
        if ($selectedMasterId !== null) {
            $sql .= ' WHERE m.id = :master_id';
            $params[':master_id'] = $selectedMasterId;
        }

        $sql .= ' ORDER BY m.last_name ASC, m.first_name ASC, cw.work_datetime ASC, cw.id ASC';

        $worksStmt = $pdo->prepare($sql);
        $worksStmt->execute($params);
        $completedWorks = $worksStmt->fetchAll();
    } catch (PDOException $exception) {
        $errorMessage = 'Database error: ' . $exception->getMessage();
    }
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оказанные услуги — Парикмахерская</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            margin: 2rem;
            color: #1f2937;
            background: #f9fafb;
        }
        .container {
            max-width: 960px;
            margin: 0 auto;
            background: #ffffff;
            padding: 1.5rem 2rem;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }
        form {
            display: flex;
            gap: 0.75rem;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        select, button {
            padding: 0.5rem 0.75rem;
            font-size: 1rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 0.6rem 0.75rem;
            text-align: left;
        }
        th {
            background: #f3f4f6;
        }
        td.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .error {
            padding: 0.75rem 1rem;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            border-radius: 6px;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Список оказанных услуг</h1>

    <?php if ($errorMessage !== null): ?>
        <div class="error"><?= escapeHtml($errorMessage) ?></div>
    <?php else: ?>
        <form method="get" action="index.php">
            <label for="master_id">Мастер:</label>
            <select id="master_id" name="master_id">
                <option value="">Все мастера</option>
                <?php foreach ($masters as $master): ?>
                    <?php
                    $masterId = (int) $master['id'];
                    $fullName = trim(sprintf(
                        '%s %s %s',
                        $master['last_name'],
                        $master['first_name'],
                        $master['middle_name'] ?? ''
                    ));
                    $statusLabel = ((int) $master['is_active'] === 1) ? '' : ' (уволен)';
                    ?>
                    <option value="<?= $masterId ?>" <?= $selectedMasterId === $masterId ? 'selected' : '' ?>>
                        <?= $masterId ?> — <?= escapeHtml($fullName . $statusLabel) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Показать</button>
        </form>

        <?php if ($completedWorks === []): ?>
            <p>Записей об оказанных услугах не найдено.</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Номер мастера</th>
                    <th>ФИО</th>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th>Стоимость</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($completedWorks as $work): ?>
                    <tr>
                        <td class="num"><?= (int) $work['master_id'] ?></td>
                        <td><?= escapeHtml((string) $work['full_name']) ?></td>
                        <td><?= escapeHtml((string) $work['work_datetime']) ?></td>
                        <td><?= escapeHtml((string) $work['service_name']) ?></td>
                        <td class="num"><?= escapeHtml(number_format((float) $work['actual_price'], 2, '.', ' ')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>

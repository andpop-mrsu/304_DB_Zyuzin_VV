<?php

declare(strict_types=1);

$dbPath = getenv('BARBERSHOP_DB') ?: __DIR__ . '/../Task06/barbershop.db';

if (!is_file($dbPath)) {
    fwrite(STDERR, "Database file not found: {$dbPath}\n");
    fwrite(STDERR, "Create it first from Task06/db_init.sql or set BARBERSHOP_DB.\n");
    exit(1);
}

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

if ($masters === []) {
    fwrite(STDOUT, "No masters found in the database.\n");
    exit(0);
}

$validMasterIds = [];
fwrite(STDOUT, "Available masters:\n");
foreach ($masters as $master) {
    $id = (int) $master['id'];
    $validMasterIds[$id] = true;
    $fullName = trim(sprintf(
        '%s %s %s',
        $master['last_name'],
        $master['first_name'],
        $master['middle_name'] ?? ''
    ));
    $status = ((int) $master['is_active'] === 1) ? '' : ' [fired]';
    fwrite(STDOUT, sprintf("  %d — %s%s\n", $id, $fullName, $status));
}

$selectedMasterId = null;
while (true) {
    fwrite(STDOUT, "\nEnter master ID (or press Enter for all masters): ");
    $input = fgets(STDIN);
    if ($input === false) {
        exit(0);
    }
    $trimmed = trim($input);

    if ($trimmed === '') {
        break;
    }

    if (filter_var($trimmed, FILTER_VALIDATE_INT) === false) {
        fwrite(STDOUT, "Invalid input: please enter an integer master ID or press Enter.\n");
        continue;
    }

    $candidateId = (int) $trimmed;
    if (!isset($validMasterIds[$candidateId])) {
        fwrite(STDOUT, "Master with ID {$candidateId} does not exist. Try again.\n");
        continue;
    }

    $selectedMasterId = $candidateId;
    break;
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
$rows = $worksStmt->fetchAll();

if ($rows === []) {
    fwrite(STDOUT, "\nNo completed services found for the selected filter.\n");
    exit(0);
}

$headers = ['Master ID', 'Full Name', 'Work Date', 'Service', 'Price'];
$tableRows = [];
foreach ($rows as $row) {
    $tableRows[] = [
        (string) $row['master_id'],
        (string) $row['full_name'],
        (string) $row['work_datetime'],
        (string) $row['service_name'],
        number_format((float) $row['actual_price'], 2, '.', ' '),
    ];
}

$widths = [];
foreach ($headers as $colIndex => $header) {
    $widths[$colIndex] = mb_strlen($header, 'UTF-8');
}
foreach ($tableRows as $tableRow) {
    foreach ($tableRow as $colIndex => $cell) {
        $len = mb_strlen($cell, 'UTF-8');
        if ($len > $widths[$colIndex]) {
            $widths[$colIndex] = $len;
        }
    }
}

$printBorder = static function (string $left, string $mid, string $right, string $fill) use ($widths): void {
    $parts = [];
    foreach ($widths as $width) {
        $parts[] = str_repeat($fill, $width + 2);
    }
    fwrite(STDOUT, $left . implode($mid, $parts) . $right . "\n");
};

$printRow = static function (array $cells, array $aligns) use ($widths): void {
    $parts = [];
    foreach ($widths as $colIndex => $width) {
        $text = $cells[$colIndex] ?? '';
        $pad = max(0, $width - mb_strlen($text, 'UTF-8'));
        if (($aligns[$colIndex] ?? 'left') === 'right') {
            $parts[] = ' ' . str_repeat(' ', $pad) . $text . ' ';
        } else {
            $parts[] = ' ' . $text . str_repeat(' ', $pad) . ' ';
        }
    }
    fwrite(STDOUT, '│' . implode('│', $parts) . "│\n");
};

$aligns = ['right', 'left', 'left', 'left', 'right'];

fwrite(STDOUT, "\n");
$printBorder('┌', '┬', '┐', '─');
$printRow($headers, ['left', 'left', 'left', 'left', 'right']);
$printBorder('├', '┼', '┤', '─');
foreach ($tableRows as $tableRow) {
    $printRow($tableRow, $aligns);
}
$printBorder('└', '┴', '┘', '─');

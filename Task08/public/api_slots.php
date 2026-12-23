<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

header('Content-Type: application/json; charset=utf-8');

$serviceId = isset($_GET['service_id']) ? (int) $_GET['service_id'] : 0;
$date = (string) ($_GET['date'] ?? '');
$masterId = isset($_GET['master_id']) ? (int) $_GET['master_id'] : 0;

$pdo = getDb();

$svcStmt = $pdo->prepare('SELECT id, target_gender, duration_minutes FROM services WHERE id = :id');
$svcStmt->execute([':id' => $serviceId]);
$service = $svcStmt->fetch();
if (!$service) {
    echo json_encode(['masters' => [], 'slots' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$mStmt = $pdo->prepare(
    'SELECT id, last_name, first_name, specialization
     FROM masters
     WHERE is_active = 1 AND (specialization = :gender OR specialization = \'universal\')
     ORDER BY last_name ASC, first_name ASC'
);
$mStmt->execute([':gender' => $service['target_gender']]);
$masters = $mStmt->fetchAll();

$slots = [];
if ($masterId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $isoDay = (int) date('N', strtotime($date . ' 00:00:00'));

    $schStmt = $pdo->prepare(
        'SELECT start_time, end_time FROM master_schedules WHERE master_id = :mid AND day_of_week = :day'
    );
    $schStmt->execute([':mid' => $masterId, ':day' => $isoDay]);
    $schedule = $schStmt->fetch();

    if ($schedule) {
        $apptStmt = $pdo->prepare(
            'SELECT start_datetime, end_datetime FROM appointments
             WHERE master_id = :mid AND status != \'cancelled\'
               AND date(start_datetime) = :date'
        );
        $apptStmt->execute([':mid' => $masterId, ':date' => $date]);
        $busy = $apptStmt->fetchAll();

        $duration = (int) $service['duration_minutes'];
        $step = 30;
        $shiftStart = strtotime($date . ' ' . $schedule['start_time']);
        $shiftEnd = strtotime($date . ' ' . $schedule['end_time']);

        for ($t = $shiftStart; $t + $duration * 60 <= $shiftEnd; $t += $step * 60) {
            $slotEnd = $t + $duration * 60;
            $conflict = false;
            foreach ($busy as $b) {
                $bStart = strtotime($b['start_datetime']);
                $bEnd = strtotime($b['end_datetime']);
                if ($t < $bEnd && $slotEnd > $bStart) {
                    $conflict = true;
                    break;
                }
            }
            if (!$conflict) {
                $slots[] = date('H:i', $t);
            }
        }
    }
}

echo json_encode(['masters' => $masters, 'slots' => $slots], JSON_UNESCAPED_UNICODE);

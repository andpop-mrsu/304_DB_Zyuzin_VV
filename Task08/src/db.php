<?php

declare(strict_types=1);

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbPath = getenv('BARBERSHOP_DB') ?: __DIR__ . '/../data/barbershop.db';
    if (!is_file($dbPath)) {
        throw new RuntimeException('Database file not found: ' . $dbPath);
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    return $pdo;
}

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function specializationLabel(string $spec): string
{
    return match ($spec) {
        'male' => 'Мужской',
        'female' => 'Женский',
        'universal' => 'Универсал',
        default => $spec,
    };
}

function dayOfWeekLabel(int $day): string
{
    return match ($day) {
        1 => 'Понедельник',
        2 => 'Вторник',
        3 => 'Среда',
        4 => 'Четверг',
        5 => 'Пятница',
        6 => 'Суббота',
        7 => 'Воскресенье',
        default => (string) $day,
    };
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

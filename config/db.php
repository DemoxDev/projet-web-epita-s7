<?php

namespace App\Config;

use PDO;
use PDOException;

function loadEnvFile(string $path): void
{
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        $value = trim($value, "\"'");

        putenv("$key=$value");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

function loadEnv(): void
{
    static $loaded = false;

    if ($loaded) {
        return;
    }

    $root = dirname(__DIR__);
    $env = getenv('APP_ENV') ?: 'local';
    $candidates = [
        $root . '/.env.' . $env,
        $root . '/.env.local',
        $root . '/.env.prod',
    ];

    foreach ($candidates as $candidate) {
        if (is_readable($candidate)) {
            loadEnvFile($candidate);
            break;
        }
    }

    $loaded = true;
}

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return $value;
}

// Database configuration inspired by prior Architecture WEB project.
loadEnv();

defined('DB_HOST')      || define('DB_HOST', env('DB_HOST'));
defined('DB_PORT')      || define('DB_PORT', env('DB_PORT'));
defined('DB_NAME')      || define('DB_NAME', env('DB_NAME'));
defined('DB_USER')      || define('DB_USER', env('DB_USER'));
defined('DB_PASS')      || define('DB_PASS', env('DB_PASS', ''));
defined('DB_CHARSET')   || define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

defined('APP_TZ')       || define('APP_TZ', env('APP_TZ', 'UTC'));
date_default_timezone_set(APP_TZ);

defined('MAIL_FROM')      || define('MAIL_FROM', env('MAIL_FROM'));
defined('MAIL_FROM_NAME') || define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', 'Système Inscription'));

// Use this helper from controllers/models instead of duplicating PDO code.
function getDbConnection(): PDO {
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $socket = env('DB_SOCKET');
    if ($socket) {
        $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $socket, DB_NAME, DB_CHARSET);
    } else {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    }

    $missing = [];
    foreach (['DB_HOST' => DB_HOST, 'DB_NAME' => DB_NAME, 'DB_USER' => DB_USER] as $key => $value) {
        if ($value === null || $value === '') {
            $missing[] = $key;
        }
    }

    if ($missing) {
        throw new DatabaseConnectionException('Database configuration missing: ' . implode(', ', $missing));
    }

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Explicitly set charset to ensure UTF-8
        $pdo->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");

        // Align MySQL session timezone with PHP to avoid token expiry skew
        $tz = new \DateTimeZone(APP_TZ);
        $now = new \DateTimeImmutable('now', $tz);
        $offsetSeconds = $tz->getOffset($now);
        $sign = $offsetSeconds >= 0 ? '+' : '-';
        $offsetSeconds = abs($offsetSeconds);
        $hours = intdiv($offsetSeconds, 3600);
        $minutes = intdiv($offsetSeconds % 3600, 60);
        $offset = sprintf('%s%02d:%02d', $sign, $hours, $minutes);
        $pdo->exec("SET time_zone = '$offset'");
    } catch (PDOException $exception) {
        throw new DatabaseConnectionException('Database connection failed: ' . $exception->getMessage());
    }

    return $pdo;
}

<?php

namespace App\Config;

use PDO;
use PDOException;

// Database configuration inspired by prior Architecture WEB project.
const DB_HOST = 'localhost';
const DB_PORT = '3306';
const DB_NAME = 'projet_web_3';
const DB_USER = 'musicSchool';
const DB_PASS = 'N!zXbEGcVjf36*X7W5nR';
const DB_CHARSET = 'utf8mb4';

const MAIL_FROM = 'no-reply@cristian.mesina.13h37.io';
const MAIL_FROM_NAME = 'Système Inscription';

// Use this helper from controllers/models instead of duplicating PDO code.
function getDbConnection(): PDO {
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Explicitly set charset to ensure UTF-8
        $pdo->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
    } catch (PDOException $exception) {
        throw new DatabaseConnectionException('Database connection failed: ' . $exception->getMessage());
    }

    return $pdo;
}

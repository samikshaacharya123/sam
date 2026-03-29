<?php
declare(strict_types=1);

/**
 * Gharsahayogi - Database connection (PDO)
 * XAMPP-friendly defaults:
 *  - Host: localhost
 *  - User: root
 *  - Password: (empty)
 *  - DB: gharsahayogi
 */

// ---- Database configuration ----
const DB_HOST = '127.0.0.1';
const DB_NAME = 'gharsahayogi';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Returns a shared PDO instance.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}


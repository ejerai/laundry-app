<?php
/**
 * Koneksi database (PDO) — Alle Laundry Palapa
 * Sesuaikan kredensial jika XAMPP Anda memakai user/password berbeda.
 */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'alle_laundry';
const DB_USER = 'root';
const DB_PASS = '';        // XAMPP default: kosong
const DB_CHARSET = 'utf8mb4';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

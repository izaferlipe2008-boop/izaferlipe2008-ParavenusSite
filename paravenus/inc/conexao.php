<?php
/**
 * Conexão com o banco db_paravenus (PDO + MySQL/MariaDB).
 * Ajuste usuário e senha conforme o seu ambiente.
 * No XAMPP o padrão é usuário "root" e senha vazia.
 */
const DB_HOST = '127.0.0.1';
const DB_NOME = 'db_paravenus';
const DB_USER = 'root';
const DB_PASS = '';

function conectar(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // prepared statements de verdade
        ]);
    }
    return $pdo;
}

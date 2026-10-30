<?php

$isLocal = false;
if (isset($_SERVER['HTTP_HOST'])) {
    if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false) {
        $isLocal = true;
    }
}
if (strpos(str_replace('\\', '/', __DIR__), '/xampp/') !== false) {
    $isLocal = true;
}

if ($isLocal) {
    // Configuração Local (XAMPP)
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'puxirum_v2');
} else {
    // Configuração de Produção
    define('DB_HOST', 'localhost');
    define('DB_USER', 'u590214208_puxirum');
    define('DB_PASS', 'Pux1rumd@_ti');
    define('DB_NAME', 'u590214208_puxirum');
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);
    }
    return $pdo;
}

<?php
/**
 * Portal Puxirum — Configuracao de Exemplo para Producao
 *
 * Instrucoes:
 * 1. Copie este arquivo para config/database.php
 * 2. Preencha os dados do seu banco MySQL na Hostinger
 * 3. Defina APP_URL com a URL completa do site
 * 4. Em producao com HTTPS, altere 'secure' => true
 *
 * Hostinger MySQL:
 *   - Host: geralmente 'localhost' ou o hostname do painel
 *   - Database: criado no painel "MySQL Databases"
 *   - User: criado no painel e vinculado ao database
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'u590214208_puxirum');
define('DB_PASS', 'Pux1rumd@_ti');
define('DB_NAME', 'u590214208_puxirum');




local:
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'puxirum_v2');

// URL completa do site (com https em producao)
// Ex: https://puxirum.com ou https://seudominio.com
define('APP_URL', '');

// Configuracoes de sessao — altere 'secure' para true com HTTPS
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 3600,
        'path'     => '/',
        'secure'   => true,   // Altere para true com HTTPS
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

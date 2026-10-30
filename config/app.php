<?php

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';

// Detecta HTTPS automaticamente (funciona atras de proxy/reverse proxy)
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on');

if ($isSecure) {
    $protocol = 'https';
}

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseUrl = $protocol . '://' . $host;

$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']) : '';
$projDir = str_replace('\\', '/', dirname(__DIR__));

$relative = '';
if (!empty($docRoot) && stripos($projDir, $docRoot) === 0) {
    $relative = substr($projDir, strlen($docRoot));
}
$relative = '/' . ltrim(str_replace('\\', '/', $relative), '/');
$relative = rtrim($relative, '/');

define('APP_URL', $baseUrl . $relative);
define('UPLOAD_MAX_IMAGE', 10 * 1024 * 1024);
define('UPLOAD_MAX_VIDEO', 500 * 1024 * 1024);
define('UPLOAD_MAX_DOC', 50 * 1024 * 1024);
define('UPLOAD_PATH', __DIR__ . '/../public/assets/uploads');
define('SESSION_LIFETIME', 3600);

// Configurações de segurança de sessão
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);

// Detecta HTTPS automaticamente (funciona atras de proxy/reverse proxy)
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

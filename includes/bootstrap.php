<?php
// Bootstrap for Portal Puxirum LMS
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/error-handler.php';

// Ativa tratamento de erros em producao
if (!isset($_ENV['DEV_MODE']) || $_ENV['DEV_MODE'] !== '1') {
    setupProductionErrorHandling();
}

require_once __DIR__ . '/media.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/classes/Auth.php';

$auth = Auth::getInstance();

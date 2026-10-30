<?php

function productionErrorHandler($severity, $message, $file, $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    $logLine = sprintf(
        "[%s] [%d] %s in %s:%d\n",
        date('Y-m-d H:i:s'),
        $severity,
        $message,
        $file,
        $line
    );
    $logDir = __DIR__ . '/../storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    @file_put_contents($logDir . '/error.log', $logLine, FILE_APPEND | LOCK_EX);

    if (ini_get('display_errors')) {
        echo '<div style="padding:16px;margin:16px;border:1px solid #e74c3c;border-radius:8px;background:#fdf0ef;color:#c0392b;font-family:sans-serif">';
        echo '<strong>Erro interno.</strong> Por favor, tente novamente mais tarde.';
        echo '</div>';
    }
    return true;
}

function productionExceptionHandler($e): void {
    $logLine = sprintf(
        "[%s] [EXCEPTION] %s in %s:%d\n%s\n",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    $logDir = __DIR__ . '/../storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    @file_put_contents($logDir . '/error.log', $logLine, FILE_APPEND | LOCK_EX);

    if (ini_get('display_errors')) {
        echo '<div style="padding:16px;margin:16px;border:1px solid #e74c3c;border-radius:8px;background:#fdf0ef;color:#c0392b;font-family:sans-serif">';
        echo '<strong>Erro interno.</strong> Por favor, tente novamente mais tarde.';
        echo '</div>';
    }
}

function productionShutdownHandler(): void {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $logLine = sprintf(
            "[%s] [FATAL] %s in %s:%d\n",
            date('Y-m-d H:i:s'),
            $error['message'],
            $error['file'],
            $error['line']
        );
        $logDir = __DIR__ . '/../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        @file_put_contents($logDir . '/error.log', $logLine, FILE_APPEND | LOCK_EX);
    }
}

function setupProductionErrorHandling(): void {
    set_error_handler('productionErrorHandler');
    set_exception_handler('productionExceptionHandler');
    register_shutdown_function('productionShutdownHandler');
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

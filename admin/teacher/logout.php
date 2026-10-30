<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
initSession();
session_destroy();
header('Location: ' . APP_URL . '/admin/teacher/login.php');
exit;

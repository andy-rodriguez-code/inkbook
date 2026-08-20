<?php
/**
 * Middleware de autenticacion para panel admin y APIs
 * Requiere sesion activa con admin_logged_in = true
 */

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_api = strpos($_SERVER['SCRIPT_NAME'], '/admin/api/') !== false;

if (empty($_SESSION['admin_logged_in'])) {
    if ($is_api) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        exit;
    }

    $login_path = dirname($_SERVER['SCRIPT_NAME']) . '/login.php';
    $login_path = str_replace('\\', '/', $login_path);

    if (strpos($_SERVER['SCRIPT_NAME'], '/admin/api/') === false) {
        $login_path = str_replace('/admin/api', '/admin', $login_path);
    }

    header('Location: login.php');
    exit;
}

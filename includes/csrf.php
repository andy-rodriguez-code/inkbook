<?php
/**
 * Proteccion CSRF con token de sesion
 */

function inicializarCSRF() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function generarTokenCSRF() {
    inicializarCSRF();
    return $_SESSION['csrf_token'];
}

function validarTokenCSRF() {
    inicializarCSRF();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }

    $token = $_POST['csrf_token'] ?? '';

    if (empty($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die("Error de seguridad: token CSRF invalido. Por favor recarga la pagina e intenta de nuevo.");
    }

    return true;
}

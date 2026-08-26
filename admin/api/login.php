<?php
/**
 * API de autenticacion de administrador
 * Endpoint JSON: POST { email, password }
 * Usado por el formulario de login del SPA (/pbt-login)
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/funciones.php';

session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? ($_POST['email'] ?? ''));
$password = $input['password'] ?? ($_POST['password'] ?? '');

if (empty($email) || empty($password)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Ingresa tu correo y contrasena']);
    exit;
}

try {
    $db = getDB();
    $stmt = $db->prepare('SELECT id, email, password, nombre, rol FROM usuarios WHERE email = :email AND activo = 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    registrarLog('Error al consultar usuario en login: ' . $e->getMessage(), 'ERROR');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
    exit;
}

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_email'] = $user['email'];
    $_SESSION['admin_nombre'] = $user['nombre'];
    $_SESSION['admin_rol'] = $user['rol'];
    registrarLog('Login exitoso: ' . $email, 'INFO');
    echo json_encode(['success' => true]);
    exit;
}

// Fallback: password unica definida en .env (ADMIN_PASSWORD_HASH)
if (empty($user) && !empty(ADMIN_PASSWORD_HASH) && password_verify($password, ADMIN_PASSWORD_HASH)) {
    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    registrarLog('Login exitoso (ADMIN_PASSWORD_HASH): ' . $email, 'INFO');
    echo json_encode(['success' => true]);
    exit;
}

registrarLog('Intento de login fallido: ' . $email, 'WARNING');
http_response_code(401);
echo json_encode(['success' => false, 'message' => 'Credenciales incorrectas']);

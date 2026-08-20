<?php
// API para guardar reservas
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/funciones.php';
require_once __DIR__ . '/../../includes/rate_limit.php';

// Iniciar sesión
require_once __DIR__ . '/../../includes/require_login.php';

// Configurar cabeceras para JSON
header('Content-Type: application/json');

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener datos del POST
$client_ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
if (!checkRateLimit($client_ip, 10, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Demasiadas solicitudes. Espera unos segundos.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

// Validar campos requeridos
$camposRequeridos = ['servicio_id', 'cliente_nombre', 'cliente_telefono', 'cliente_email', 'fecha', 'hora_inicio'];
foreach ($camposRequeridos as $campo) {
    if (empty($input[$campo])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Campo requerido faltante: $campo"]);
        exit;
    }
}

try {
    $db = getDB();
    
    $stmt = $db->prepare("SELECT duracion_minutos FROM servicios WHERE id = ? AND activo = 1");
    $stmt->execute([$input['servicio_id']]);
    $servicio = $stmt->fetch();
    
    if (!$servicio) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Servicio no encontrado o inactivo']);
        exit;
    }
    
    $horaInicio = $input['hora_inicio'];
    $duracionMinutos = $servicio['duracion_minutos'];
    $horaFin = date('H:i', strtotime("$horaInicio + $duracionMinutos minutes"));
    
    $datos = [
        'servicio_id' => $input['servicio_id'],
        'nombre_cliente' => $input['cliente_nombre'],
        'correo' => $input['cliente_email'] ?? '',
        'telefono' => $input['cliente_telefono'] ?? '',
        'fecha' => $input['fecha'],
        'hora_inicio' => $horaInicio,
        'hora_fin' => $horaFin,
        'mensaje' => $input['notas'] ?? ''
    ];
    
    $reservaId = crearReserva($db, $datos);
    
    $stmt = $db->prepare("
        SELECT r.*, s.nombre as servicio_nombre, s.duracion_minutos
        FROM reservas r 
        JOIN servicios s ON r.servicio_id = s.id 
        WHERE r.id = ?
    ");
    $stmt->execute([$reservaId]);
    $reserva = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'message' => 'Reserva guardada exitosamente',
        'reserva' => $reserva
    ]);
    
} catch (RuntimeException $e) {
    registrarLog("Conflicto al guardar reserva: " . $e->getMessage(), 'INFO');
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (PDOException $e) {
    registrarLog("Error al guardar reserva: " . $e->getMessage(), 'ERROR');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}
?>

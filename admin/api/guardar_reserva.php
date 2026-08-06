<?php
// API para guardar reservas
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/funciones.php';

// Iniciar sesión
session_start();

// Configurar cabeceras para JSON
header('Content-Type: application/json');

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener datos del POST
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
    
    // Obtener información del servicio para calcular hora_fin
    $stmt = $db->prepare("SELECT duracion_minutos FROM servicios WHERE id = ? AND activo = 1");
    $stmt->execute([$input['servicio_id']]);
    $servicio = $stmt->fetch();
    
    if (!$servicio) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Servicio no encontrado o inactivo']);
        exit;
    }
    
    // Calcular hora_fin
    $horaInicio = $input['hora_inicio'];
    $duracionMinutos = $servicio['duracion_minutos'];
    $horaFin = date('H:i', strtotime("$horaInicio + $duracionMinutos minutes"));
    
    // Generar ID único para la reserva
    $reservaId = uniqid('RES_');
    
    // Insertar reserva en la base de datos
    $stmt = $db->prepare("
        INSERT INTO reservas (
            id, servicio_id, nombre_cliente, telefono, correo, 
            fecha, hora_inicio, hora_fin, estado, estado_pago, mensaje
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', 'pendiente', ?)
    ");
    
    $stmt->execute([
        $reservaId,
        $input['servicio_id'],
        $input['cliente_nombre'],
        $input['cliente_telefono'],
        $input['cliente_email'],
        $input['fecha'],
        $horaInicio,
        $horaFin,
        $input['notas'] ?? ''
    ]);
    
    // Registrar log
    registrarLog("Reserva creada: $reservaId - Cliente: {$input['cliente_nombre']}", 'INFO');
    
    // Obtener datos completos de la reserva para la respuesta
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
    
} catch (PDOException $e) {
    registrarLog("Error al guardar reserva: " . $e->getMessage(), 'ERROR');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}
?>

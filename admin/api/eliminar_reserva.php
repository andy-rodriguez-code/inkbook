<?php
// Incluir archivos necesarios
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/funciones.php';
require_once __DIR__ . '/../../includes/rate_limit.php';

// Iniciar sesión
require_once __DIR__ . '/../../includes/require_login.php';

// Verificar que sea una petición DELETE
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener el ID de la reserva desde la URL
$client_ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
if (!checkRateLimit($client_ip, 10, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Demasiadas solicitudes. Espera unos segundos.']);
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de reserva inválido']);
    exit;
}

try {
    $db = getDB();
    
    // Verificar que la reserva existe
    $stmt = $db->prepare("SELECT id FROM reservas WHERE id = ?");
    $stmt->execute([$id]);
    $reserva = $stmt->fetch();
    
    if (!$reserva) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Reserva no encontrada']);
        exit;
    }
    
    // Cancelar la reserva (soft-delete)
    $stmt = $db->prepare("UPDATE reservas SET estado = 'cancelada' WHERE id = ?");
    $stmt->execute([$id]);
    
    registrarLog("Reserva cancelada: $id", 'INFO');
    
    echo json_encode(['success' => true, 'message' => 'Reserva cancelada exitosamente']);
    
} catch (PDOException $e) {
    registrarLog("Error al cancelar reserva $id: " . $e->getMessage(), 'ERROR');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al cancelar la reserva: ' . $e->getMessage()]);
}
?>

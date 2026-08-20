<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/funciones.php';

require_once __DIR__ . '/../../includes/require_login.php';

header('Content-Type: application/json');

try {
    $db = getDB();

    $hoy = date('Y-m-d');
    $inicio_semana = date('Y-m-d', strtotime('monday this week'));
    $inicio_mes = date('Y-m-01');

    $stmt = $db->prepare("SELECT COUNT(*) as total FROM reservas WHERE fecha = ? AND estado != 'cancelada'");
    $stmt->execute([$hoy]);
    $reservas_hoy = (int)$stmt->fetch()['total'];

    $stmt = $db->prepare("SELECT COUNT(*) as total FROM reservas WHERE fecha >= ? AND estado != 'cancelada'");
    $stmt->execute([$inicio_semana]);
    $reservas_semana = (int)$stmt->fetch()['total'];

    $stmt = $db->prepare("SELECT COUNT(*) as total FROM reservas WHERE fecha >= ? AND estado != 'cancelada'");
    $stmt->execute([$inicio_mes]);
    $reservas_mes = (int)$stmt->fetch()['total'];

    $stmt = $db->prepare("
        SELECT COALESCE(SUM(s.precio), 0) as total
        FROM reservas r
        JOIN servicios s ON r.servicio_id = s.id
        WHERE r.fecha >= ? AND r.estado_pago = 'pagado'
    ");
    $stmt->execute([$inicio_mes]);
    $ingresos_mes = (float)$stmt->fetch()['total'];

    $stmt = $db->query("SELECT COUNT(*) as total FROM servicios WHERE activo = 1");
    $servicios_activos = (int)$stmt->fetch()['total'];

    $stmt = $db->query("SELECT COUNT(*) as total FROM reservas WHERE estado = 'pendiente'");
    $reservas_pendientes = (int)$stmt->fetch()['total'];

    $stmt = $db->query("
        SELECT r.id, r.nombre_cliente, s.nombre as servicio, r.fecha, r.hora_inicio, r.estado, r.estado_pago
        FROM reservas r
        JOIN servicios s ON r.servicio_id = s.id
        ORDER BY r.fecha_reserva DESC
        LIMIT 5
    ");
    $reservas_recientes = $stmt->fetchAll();

    $stmt = $db->query("
        SELECT s.nombre, COUNT(r.id) as cantidad
        FROM servicios s
        LEFT JOIN reservas r ON s.id = r.servicio_id AND r.estado != 'cancelada'
        GROUP BY s.id, s.nombre
        ORDER BY cantidad DESC
        LIMIT 5
    ");
    $servicios_pop = $stmt->fetchAll();

    $total_reservas = array_sum(array_column($servicios_pop, 'cantidad'));
    $servicios_populares = [];
    foreach ($servicios_pop as $servicio) {
        $porcentaje = $total_reservas > 0 ? round(($servicio['cantidad'] / $total_reservas) * 100) : 0;
        $servicios_populares[] = [
            'nombre' => $servicio['nombre'],
            'cantidad' => (int)$servicio['cantidad'],
            'porcentaje' => $porcentaje
        ];
    }

    echo json_encode([
        'success' => true,
        'stats' => [
            'reservas_hoy' => $reservas_hoy,
            'reservas_semana' => $reservas_semana,
            'reservas_mes' => $reservas_mes,
            'ingresos_mes' => $ingresos_mes,
            'servicios_activos' => $servicios_activos,
            'reservas_pendientes' => $reservas_pendientes,
        ],
        'reservas_recientes' => $reservas_recientes,
        'servicios_populares' => $servicios_populares
    ]);

} catch (PDOException $e) {
    registrarLog("Error en dashboard_stats: " . $e->getMessage(), 'ERROR');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

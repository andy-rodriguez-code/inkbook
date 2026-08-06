<?php
// API para obtener reservas para el calendario
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/funciones.php';

// Iniciar sesión
session_start();

// Configurar cabeceras para JSON
header('Content-Type: application/json');

try {
    $db = getDB();
    
    // Obtener todas las reservas activas
    $stmt = $db->query("
        SELECT 
            r.id,
            r.servicio_id,
            r.nombre_cliente,
            r.telefono,
            r.correo,
            r.fecha,
            r.hora_inicio,
            r.hora_fin,
            r.estado,
            r.estado_pago,
            r.mensaje as notas,
            s.nombre as servicio_nombre,
            s.duracion_minutos
        FROM reservas r
        JOIN servicios s ON r.servicio_id = s.id
        WHERE r.estado != 'cancelada'
        ORDER BY r.fecha, r.hora_inicio
    ");
    
    $reservas = $stmt->fetchAll();
    
    // Formatear datos para FullCalendar
    $eventos = [];
    foreach ($reservas as $reserva) {
        $eventos[] = [
            'id' => $reserva['id'],
            'title' => $reserva['servicio_nombre'] . ' - ' . $reserva['nombre_cliente'],
            'start' => $reserva['fecha'] . 'T' . $reserva['hora_inicio'],
            'end' => $reserva['fecha'] . 'T' . $reserva['hora_fin'],
            'backgroundColor' => $reserva['estado'] === 'confirmada' ? '#10B981' : '#F59E0B',
            'borderColor' => $reserva['estado'] === 'confirmada' ? '#059669' : '#D97706',
            'extendedProps' => [
                'servicio_nombre' => $reserva['servicio_nombre'],
                'cliente_nombre' => $reserva['nombre_cliente'],
                'cliente_telefono' => $reserva['telefono'],
                'cliente_email' => $reserva['correo'],
                'hora_inicio' => $reserva['hora_inicio'],
                'hora_fin' => $reserva['hora_fin'],
                'duracion' => $reserva['duracion_minutos'],
                'estado' => $reserva['estado'],
                'estado_pago' => $reserva['estado_pago'],
                'notas' => $reserva['notas']
            ]
        ];
    }
    
    echo json_encode($eventos);
    
} catch (PDOException $e) {
    registrarLog("Error al obtener reservas: " . $e->getMessage(), 'ERROR');
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor']);
}
?>

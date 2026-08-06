<?php
// Incluir archivos necesarios
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/funciones.php';

// Iniciar sesión
session_start();

// Configurar cabeceras para JSON
header('Content-Type: application/json');

// En producción, aquí iría la verificación de autenticación

try {
    $db = getDB();
    
    // Obtener acción desde GET o POST
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    switch ($action) {
        case 'getEvents':
            getEvents($db);
            break;
            
        case 'getServices':
            getServices($db);
            break;
            
        case 'getAvailableHours':
            getAvailableHours($db);
            break;
            
        case 'saveReservation':
            saveReservation($db);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
    
} catch (PDOException $e) {
    registrarLog("Error en API calendario: " . $e->getMessage(), 'ERROR');
    echo json_encode(['success' => false, 'message' => 'Error del servidor']);
}

// Obtener eventos para el calendario
function getEvents($db) {
    $stmt = $db->query("
        SELECT 
            r.id,
            r.cliente_nombre,
            s.nombre as servicio_nombre,
            r.fecha,
            r.hora_inicio,
            r.hora_fin,
            r.estado,
            r.notas,
            s.duracion_minutos as duracion
        FROM reservas r
        JOIN servicios s ON r.servicio_id = s.id
        WHERE r.estado != 'cancelada'
        ORDER BY r.fecha, r.hora_inicio
    ");
    
    $reservas = $stmt->fetchAll();
    $events = [];
    
    foreach ($reservas as $reserva) {
        $start = $reserva['fecha'] . 'T' . $reserva['hora_inicio'];
        $end = $reserva['fecha'] . 'T' . $reserva['hora_fin'];
        
        $events[] = [
            'id' => $reserva['id'],
            'title' => $reserva['cliente_nombre'] . ' - ' . $reserva['servicio_nombre'],
            'start' => $start,
            'end' => $end,
            'color' => getEventColor($reserva['estado']),
            'extendedProps' => [
                'cliente_nombre' => $reserva['cliente_nombre'],
                'servicio_nombre' => $reserva['servicio_nombre'],
                'estado' => $reserva['estado'],
                'notas' => $reserva['notas']
            ]
        ];
    }
    
    echo json_encode($events);
}

// Obtener servicios activos
function getServices($db) {
    $stmt = $db->query("
        SELECT id, nombre, precio, duracion_minutos as duracion
        FROM servicios 
        WHERE activo = 1
        ORDER BY nombre
    ");
    
    $servicios = $stmt->fetchAll();
    echo json_encode($servicios);
}

// Obtener horas disponibles para una fecha
function getAvailableHours($db) {
    $fecha = $_GET['fecha'] ?? '';
    
    if (empty($fecha)) {
        echo json_encode([]);
        return;
    }
    
    // Verificar si es un día válido (no domingo)
    $dia_semana = date('w', strtotime($fecha));
    if ($dia_semana == 0) { // 0 = domingo
        echo json_encode([]);
        return;
    }
    
    // Obtener horarios configurados para ese día
    $stmt = $db->prepare("
        SELECT hora_inicio, hora_fin
        FROM horarios 
        WHERE dia_semana = ? AND activo = 1
        ORDER BY hora_inicio
    ");
    $stmt->execute([$dia_semana]);
    $horarios = $stmt->fetchAll();
    
    // Obtener reservas existentes para esa fecha
    $stmt = $db->prepare("
        SELECT hora_inicio, hora_fin
        FROM reservas 
        WHERE fecha = ? AND estado != 'cancelada'
        ORDER BY hora_inicio
    ");
    $stmt->execute([$fecha]);
    $reservas = $stmt->fetchAll();
    
    // Generar horas disponibles
    $horas_disponibles = [];
    
    foreach ($horarios as $horario) {
        $hora_actual = strtotime($horario['hora_inicio']);
        $hora_fin = strtotime($horario['hora_fin']);
        
        while ($hora_actual < $hora_fin) {
            $hora_str = date('H:i', $hora_actual);
            $hora_fin_slot = date('H:i', strtotime('+30 minutes', $hora_actual));
            
            // Verificar si la hora está disponible (no hay reserva que se superponga)
            $disponible = true;
            foreach ($reservas as $reserva) {
                $reserva_inicio = strtotime($reserva['hora_inicio']);
                $reserva_fin = strtotime($reserva['hora_fin']);
                
                if ($hora_actual < $reserva_fin && strtotime($hora_fin_slot) > $reserva_inicio) {
                    $disponible = false;
                    break;
                }
            }
            
            if ($disponible) {
                $horas_disponibles[] = $hora_str;
            }
            
            $hora_actual = strtotime('+30 minutes', $hora_actual);
        }
    }
    
    echo json_encode($horas_disponibles);
}

// Guardar nueva reserva
function saveReservation($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
        return;
    }
    
    // Validar campos requeridos
    $required = ['cliente_nombre', 'servicio_id', 'fecha', 'hora_inicio'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            echo json_encode(['success' => false, 'message' => "El campo $field es requerido"]);
            return;
        }
    }
    
    try {
        // Obtener información del servicio
        $stmt = $db->prepare("SELECT duracion_minutos FROM servicios WHERE id = ?");
        $stmt->execute([$input['servicio_id']]);
        $servicio = $stmt->fetch();
        
        if (!$servicio) {
            echo json_encode(['success' => false, 'message' => 'Servicio no encontrado']);
            return;
        }
        
        // Calcular hora de fin
        $hora_inicio = $input['hora_inicio'];
        $duracion = $servicio['duracion_minutos'];
        $hora_fin = date('H:i', strtotime("+$duracion minutes", strtotime($hora_inicio)));
        
        // Verificar disponibilidad
        $stmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM reservas 
            WHERE fecha = ? 
            AND estado != 'cancelada'
            AND (
                (hora_inicio < ? AND hora_fin > ?) OR
                (hora_inicio < ? AND hora_fin > ?) OR
                (hora_inicio >= ? AND hora_inicio < ?)
            )
        ");
        $stmt->execute([
            $input['fecha'],
            $hora_fin, $input['hora_inicio'],
            $input['hora_inicio'], $hora_fin,
            $input['hora_inicio'], $hora_fin
        ]);
        $conflictos = $stmt->fetch()['count'];
        
        if ($conflictos > 0) {
            echo json_encode(['success' => false, 'message' => 'El horario seleccionado no está disponible']);
            return;
        }
        
        // Insertar reserva
        $stmt = $db->prepare("
            INSERT INTO reservas (
                cliente_nombre, cliente_email, cliente_telefono,
                servicio_id, fecha, hora_inicio, hora_fin,
                estado, estado_pago, notas, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmada', 'pendiente', ?, NOW())
        ");
        
        $stmt->execute([
            $input['cliente_nombre'],
            $input['cliente_email'] ?? '',
            $input['cliente_telefono'] ?? '',
            $input['servicio_id'],
            $input['fecha'],
            $hora_inicio,
            $hora_fin,
            $input['notas'] ?? ''
        ]);
        
        $reserva_id = $db->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'Reserva creada exitosamente',
            'reserva_id' => $reserva_id
        ]);
        
    } catch (PDOException $e) {
        registrarLog("Error al guardar reserva: " . $e->getMessage(), 'ERROR');
        echo json_encode(['success' => false, 'message' => 'Error al guardar la reserva']);
    }
}

// Función auxiliar para obtener color según estado
function getEventColor($estado) {
    switch ($estado) {
        case 'confirmada':
            return '#10B981'; // Verde
        case 'pendiente':
            return '#F59E0B'; // Amarillo
        case 'cancelada':
            return '#EF4444'; // Rojo
        default:
            return '#667eea'; // Azul por defecto
    }
}
?>

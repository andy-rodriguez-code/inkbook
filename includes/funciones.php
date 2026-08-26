<?php
/**
 * Funciones Auxiliares del Sistema
 */

/**
 * Sanitizar datos de entrada
 */
function sanitizar($dato) {
    return htmlspecialchars(trim($dato), ENT_QUOTES, 'UTF-8');
}

/**
 * Validar email
 */
function validarEmail($email) {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validar teléfono (formato básico)
 */
function validarTelefono($telefono) {
    return (bool) preg_match('/^[\d\s\+\-\(\)]+$/', $telefono);
}

/**
 * Validar URL
 */
function validarURL($url) {
    return filter_var($url, FILTER_VALIDATE_URL);
}

/**
 * Formatear precio en pesos colombianos
 */
function formatearPrecio($precio) {
    return '$' . number_format($precio, 0, ',', '.');
}

/**
 * Formatear fecha legible en español
 */
function formatearFecha($fecha) {
    $fecha_obj = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$fecha_obj) return $fecha;
    
    $dias_semana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 
              'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    
    $dia_semana = $dias_semana[$fecha_obj->format('w')];
    $dia = $fecha_obj->format('d');
    $mes = $meses[(int)$fecha_obj->format('m')];
    $anio = $fecha_obj->format('Y');
    
    return "$dia_semana, $dia de $mes de $anio";
}

/**
 * Calcular hora de fin basada en hora de inicio y duración
 */
function calcularHoraFin($hora_inicio, $duracion_minutos) {
    $hora_obj = DateTime::createFromFormat('H:i', $hora_inicio);
    if (!$hora_obj) return null;
    
    $hora_obj->add(new DateInterval('PT' . $duracion_minutos . 'M'));
    return $hora_obj->format('H:i');
}

/**
 * Verificar si una fecha es válida
 */
function esFechaValida($fecha) {
    $fecha_obj = DateTime::createFromFormat('Y-m-d', $fecha);
    return $fecha_obj && $fecha_obj->format('Y-m-d') === $fecha;
}

/**
 * Verificar si una hora es válida
 */
function esHoraValida($hora) {
    $hora_obj = DateTime::createFromFormat('H:i', $hora);
    return $hora_obj && $hora_obj->format('H:i') === $hora;
}

/**
 * Redireccionar a una URL
 */
function redireccionar($url) {
    header("Location: $url");
    exit;
}

/**
 * Mostrar mensaje de error y detener ejecución
 */
function mostrarError($mensaje) {
    die("<div style='padding: 20px; background: #fee; border: 2px solid #c00; color: #c00; border-radius: 8px; margin: 20px; font-family: Arial;'>
            <strong>Error:</strong> $mensaje
         </div>");
}

/**
 * Registrar log de errores
 */
function registrarLog($mensaje, $tipo = 'INFO') {
    $log_file = __DIR__ . '/../logs/sistema.log';
    $log_dir = dirname($log_file);
    
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [$tipo] $mensaje" . PHP_EOL;
    
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}

/**
 * Obtener día de la semana (0=Domingo, 6=Sábado)
 */
function obtenerDiaSemana($fecha) {
    $fecha_obj = DateTime::createFromFormat('Y-m-d', $fecha);
    return $fecha_obj ? (int)$fecha_obj->format('w') : null;
}

/**
 * Convertir minutos a formato legible
 */
function minutosATexto($minutos) {
    if ($minutos < 60) {
        return "$minutos minutos";
    }
    
    $horas = floor($minutos / 60);
    $mins = $minutos % 60;
    
    if ($mins == 0) {
        return $horas == 1 ? "1 hora" : "$horas horas";
    }
    
    return $horas == 1 ? "1 hora y $mins minutos" : "$horas horas y $mins minutos";
}

/**
 * Obtener horarios de operacion normalizados [0..6 => ['apertura','cierre']]
 * 0=Domingo, 6=Sabado. Dias sin registro = null (cerrado).
 * Normaliza formatos heredados: strings 'Lunes'..'Domingo' y 1-7 a 0-6.
 */
function obtenerHorariosOperacion($db) {
    $stmt = $db->query("SELECT dia_semana, hora_apertura, hora_cierre, activo FROM horarios");
    $rows = $stmt->fetchAll();

    $mapa_strings = [
        'Domingo' => 0, 'Lunes' => 1, 'Martes' => 2, 'Miercoles' => 3,
        'Jueves' => 4, 'Viernes' => 5, 'Sabado' => 6
    ];

    $horarios = array_fill(0, 7, null);

    foreach ($rows as $row) {
        $dia = $row['dia_semana'];
        if (!is_numeric($dia) && isset($mapa_strings[$dia])) {
            $dia = $mapa_strings[$dia];
        } else {
            $dia = (int)$dia;
            if ($dia >= 1 && $dia <= 7) {
                $dia = ($dia === 7) ? 0 : $dia;
            }
        }
        if ($dia < 0 || $dia > 6) continue;

        $horarios[$dia] = [
            'apertura' => substr($row['hora_apertura'], 0, 5),
            'cierre' => substr($row['hora_cierre'], 0, 5),
            'activo' => (bool)$row['activo']
        ];
    }

    return $horarios;
}

/**
 * Verificar disponibilidad de un horario contra reservas existentes.
 * Debe ejecutarse dentro de una transaccion con FOR UPDATE para prevenir race conditions.
 */
function verificarDisponibilidadReserva($db, $fecha, $hora_inicio, $hora_fin, $excluir_id = null) {
    $sql = "SELECT COUNT(*) as count FROM reservas
            WHERE fecha = ? AND estado != 'cancelada'
            AND hora_inicio < ? AND hora_fin > ?";
    $params = [$fecha, $hora_fin, $hora_inicio];

    if ($excluir_id !== null) {
        $sql .= " AND id != ?";
        $params[] = $excluir_id;
    }

    $sql .= " FOR UPDATE";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();

    return (int)$result['count'] === 0;
}

/**
 * Crear reserva atomica con transaccion y validacion de disponibilidad.
 * Lanza RuntimeException si el horario no esta disponible.
 * Devuelve el ID autogenerado de la reserva.
 */
function crearReserva($db, $datos) {
    $required = ['servicio_id', 'nombre_cliente', 'correo', 'telefono', 'fecha', 'hora_inicio', 'hora_fin'];
    foreach ($required as $field) {
        if (empty($datos[$field])) {
            throw new RuntimeException("Campo requerido faltante: $field");
        }
    }

    $fecha = $datos['fecha'];
    $hora_inicio = $datos['hora_inicio'];
    $hora_fin = $datos['hora_fin'];
    $mensaje = $datos['mensaje'] ?? '';

    $db->beginTransaction();

    try {
        $disponible = verificarDisponibilidadReserva($db, $fecha, $hora_inicio, $hora_fin);

        if (!$disponible) {
            $db->rollBack();
            throw new RuntimeException('El horario seleccionado no esta disponible.');
        }

        $stmt = $db->prepare("
            INSERT INTO reservas (
                servicio_id, nombre_cliente, correo, telefono,
                fecha, hora_inicio, hora_fin, estado, estado_pago, mensaje,
                notificacion_correo_enviada, notificacion_whatsapp_enviada, evento_calendario_creado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', 'pendiente', ?, 0, 0, 0)
        ");

        $stmt->execute([
            $datos['servicio_id'],
            $datos['nombre_cliente'],
            $datos['correo'],
            $datos['telefono'],
            $fecha,
            $hora_inicio,
            $hora_fin,
            $mensaje
        ]);

        $reserva_id = (int)$db->lastInsertId();
        $db->commit();

        registrarLog("Reserva creada: $reserva_id para {$datos['nombre_cliente']}", 'INFO');

        return $reserva_id;

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

?>

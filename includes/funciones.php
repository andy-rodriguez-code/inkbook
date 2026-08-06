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
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validar teléfono (formato básico)
 */
function validarTelefono($telefono) {
    return preg_match('/^[\d\s\+\-\(\)]+$/', $telefono);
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
 * Generar ID único para reserva
 */
function generarIdReserva() {
    return 'RES-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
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
?>

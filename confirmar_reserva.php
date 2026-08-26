<?php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/funciones.php';
require_once 'includes/csrf.php';
require_once 'includes/rate_limit.php';
require_once 'notificaciones/enviar_notificaciones.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /');
    exit;
}

$client_ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
if (!checkRateLimit($client_ip, 5, 60)) {
    $_SESSION['errores'] = ['Demasiadas solicitudes. Por favor espera unos segundos e intenta de nuevo.'];
    $_SESSION['form_data'] = $_POST;
    $servicio_id = isset($_POST['servicio_id']) ? intval($_POST['servicio_id']) : 0;
    header('Location: /reservar/' . $servicio_id);
    exit;
}

validarTokenCSRF();

$servicio_id = isset($_POST['servicio_id']) ? intval($_POST['servicio_id']) : 0;
$nombre = isset($_POST['nombre']) ? sanitizar($_POST['nombre']) : '';
$email = isset($_POST['email']) ? sanitizar($_POST['email']) : '';
$telefono = isset($_POST['telefono']) ? sanitizar($_POST['telefono']) : '';
$fecha = isset($_POST['fecha']) ? sanitizar($_POST['fecha']) : '';
$hora_inicio = isset($_POST['hora_inicio']) ? sanitizar($_POST['hora_inicio']) : '';
$notas = isset($_POST['notas']) ? sanitizar($_POST['notas']) : '';

$errores = [];

if (empty($nombre) || strlen($nombre) < 3) {
    $errores[] = 'El nombre debe tener al menos 3 caracteres';
}

if (empty($email) || !validarEmail($email)) {
    $errores[] = 'El correo electronico no es valido';
}

if (empty($telefono) || !validarTelefono($telefono)) {
    $errores[] = 'El telefono no es valido';
}

if (empty($fecha)) {
    $errores[] = 'Debes seleccionar una fecha';
}

if (empty($hora_inicio)) {
    $errores[] = 'Debes seleccionar una hora';
}

$fecha_obj = DateTime::createFromFormat('Y-m-d', $fecha);
$hoy = new DateTime();
$hoy->setTime(0, 0, 0);

if ($fecha_obj < $hoy) {
    $errores[] = 'No puedes reservar en una fecha pasada';
}

try {
    $db = getDB();

    $stmt = $db->prepare("SELECT id, nombre, descripcion, precio, duracion_minutos as duracion, categoria, link_pago, activo FROM servicios WHERE id = ? AND activo = 1");
    $stmt->execute([$servicio_id]);
    $servicio = $stmt->fetch();

    if (!$servicio) {
        $errores[] = 'El servicio seleccionado no existe';
    }
} catch (PDOException $e) {
    registrarLog("Error al verificar servicio: " . $e->getMessage(), 'ERROR');
    $errores[] = 'Error al procesar la solicitud';
}

if (!empty($errores)) {
    $_SESSION['errores'] = $errores;
    $_SESSION['form_data'] = $_POST;
    header('Location: /reservar/' . $servicio_id);
    exit;
}

$hora_fin = calcularHoraFin($hora_inicio, $servicio['duracion']);

$fecha_limite = (new DateTime())->modify('+60 days');
if ($fecha_obj > $fecha_limite) {
    $errores[] = 'Solo puedes reservar hasta 60 dias de anticipacion';
}

if (empty($errores)) {
    try {
        $horarios_ops = obtenerHorariosOperacion($db);
        $dia_semana = (int)$fecha_obj->format('w');
        $horario_dia = $horarios_ops[$dia_semana] ?? null;

        if (!$horario_dia || !$horario_dia['activo']) {
            $errores[] = 'El estudio esta cerrado en la fecha seleccionada';
        } elseif ($hora_inicio < $horario_dia['apertura'] || $hora_fin > $horario_dia['cierre']) {
            $errores[] = 'La hora seleccionada esta fuera del horario de atencion (' . $horario_dia['apertura'] . ' - ' . $horario_dia['cierre'] . ')';
        }
    } catch (PDOException $e) {
        registrarLog("Error al cargar horarios: " . $e->getMessage(), 'ERROR');
        $errores[] = 'Error al verificar la disponibilidad. Por favor intenta nuevamente.';
    }
}

if (!empty($errores)) {
    $_SESSION['errores'] = $errores;
    $_SESSION['form_data'] = $_POST;
    header('Location: /reservar/' . $servicio_id);
    exit;
}

try {
    $datos_reserva = [
        'servicio_id' => $servicio_id,
        'nombre_cliente' => $nombre,
        'correo' => $email,
        'telefono' => $telefono,
        'fecha' => $fecha,
        'hora_inicio' => $hora_inicio,
        'hora_fin' => $hora_fin,
        'mensaje' => $notas
    ];

    $reserva_id = crearReserva($db, $datos_reserva);

    $datos_notificacion = [
        'id' => $reserva_id,
        'servicio_nombre' => $servicio['nombre'],
        'nombre_cliente' => $nombre,
        'correo' => $email,
        'telefono' => $telefono,
        'fecha' => $fecha,
        'hora_inicio' => $hora_inicio,
        'hora_fin' => $hora_fin,
        'duracion' => $servicio['duracion'],
        'precio' => $servicio['precio'],
        'mensaje' => $notas
    ];

    try {
        $resultados = enviarTodasNotificaciones($datos_notificacion);

        $stmt = $db->prepare("
            UPDATE reservas
            SET notificacion_correo_enviada = ?,
                notificacion_whatsapp_enviada = ?,
                evento_calendario_creado = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $resultados['email'] ? 1 : 0,
            $resultados['whatsapp'] ? 1 : 0,
            $resultados['calendario'] ? 1 : 0,
            $reserva_id
        ]);
    } catch (Exception $e) {
        registrarLog("Error al enviar notificaciones: " . $e->getMessage(), 'ERROR');
    }

    registrarLog("Reserva creada exitosamente: ID $reserva_id", 'INFO');
    header('Location: /confirmar/' . $reserva_id);
    exit;

} catch (RuntimeException $e) {
    registrarLog("Conflicto de horario: " . $e->getMessage(), 'INFO');
    $_SESSION['errores'] = [$e->getMessage()];
    $_SESSION['form_data'] = $_POST;
    header('Location: /reservar/' . $servicio_id);
    exit;
} catch (PDOException $e) {
    registrarLog("Error al guardar reserva: " . $e->getMessage(), 'ERROR');
    $_SESSION['errores'] = ['Error al guardar la reserva. Por favor intenta nuevamente.'];
    header('Location: /reservar/' . $servicio_id);
    exit;
}

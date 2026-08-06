<?php
// Incluir archivos necesarios
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/funciones.php';
require_once 'notificaciones/enviar_notificaciones.php';

// Iniciar sesión para mensajes
session_start();

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}


// Recoger y sanitizar datos del formulario
$servicio_id = isset($_POST['servicio_id']) ? intval($_POST['servicio_id']) : 0;
$nombre = isset($_POST['nombre']) ? sanitizar($_POST['nombre']) : '';
$email = isset($_POST['email']) ? sanitizar($_POST['email']) : '';
$telefono = isset($_POST['telefono']) ? sanitizar($_POST['telefono']) : '';
$fecha = isset($_POST['fecha']) ? sanitizar($_POST['fecha']) : '';
$hora_inicio = isset($_POST['hora_inicio']) ? sanitizar($_POST['hora_inicio']) : '';
$notas = isset($_POST['notas']) ? sanitizar($_POST['notas']) : '';

// Array para almacenar errores
$errores = [];

// Validaciones
if (empty($nombre) || strlen($nombre) < 3) {
    $errores[] = 'El nombre debe tener al menos 3 caracteres';
}

if (empty($email) || !validarEmail($email)) {
    $errores[] = 'El correo electrónico no es válido';
}

if (empty($telefono) || !validarTelefono($telefono)) {
    $errores[] = 'El teléfono no es válido';
}

if (empty($fecha)) {
    $errores[] = 'Debes seleccionar una fecha';
}

if (empty($hora_inicio)) {
    $errores[] = 'Debes seleccionar una hora';
}

// Validar que la fecha no sea en el pasado
$fecha_obj = DateTime::createFromFormat('Y-m-d', $fecha);
$hoy = new DateTime();
$hoy->setTime(0, 0, 0);

if ($fecha_obj < $hoy) {
    $errores[] = 'No puedes reservar en una fecha pasada';
}

try {
    $db = getDB();
    
    // Verificar que el servicio existe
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

// Si hay errores, redirigir de vuelta
if (!empty($errores)) {
    $_SESSION['errores'] = $errores;
    $_SESSION['form_data'] = $_POST;
    header('Location: reserva.php?servicio_id=' . $servicio_id);
    exit;
}

// Calcular hora de fin basada en la duración del servicio
$hora_fin = calcularHoraFin($hora_inicio, $servicio['duracion']);

// Generar ID único para la reserva
$reserva_id = generarIdReserva();

try {
    // Guardar reserva en la base de datos usando AUTO_INCREMENT
    $stmt = $db->prepare("
        INSERT INTO reservas (
            servicio_id, nombre_cliente, correo, telefono,
            fecha, hora_inicio, hora_fin, estado, estado_pago, mensaje,
            notificacion_correo_enviada, notificacion_whatsapp_enviada, evento_calendario_creado
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', 'pendiente', ?, 0, 0, 0)
    ");
    
    $stmt->execute([
        $servicio_id,
        $nombre,
        $email,
        $telefono,
        $fecha,
        $hora_inicio,
        $hora_fin,
        $notas
    ]);
    
    // Obtener el ID auto-generado
    $id_auto = $db->lastInsertId();
    
    // Usar el ID auto-generado en lugar del personalizado
    $reserva_id = $id_auto;
    
    registrarLog("Reserva creada: $reserva_id para $nombre", 'INFO');
    
    // Preparar datos para notificaciones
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
        'precio' => $servicio['precio']
    ];
    
    // Enviar notificaciones (no bloquea si falla)
    try {
        $resultados = enviarTodasNotificaciones($datos_notificacion);
        
        // Actualizar flags de notificaciones en la reserva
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
        // Continuar aunque fallen las notificaciones
    }
    
} catch (PDOException $e) {
    registrarLog("Error al guardar reserva: " . $e->getMessage(), 'ERROR');
    $_SESSION['errores'] = ['Error al guardar la reserva. Por favor intenta nuevamente.'];
    header('Location: reserva.php?servicio_id=' . $servicio_id);
    exit;
}

// Datos de la reserva para mostrar
$reserva = [
    'id' => $reserva_id,
    'servicio_id' => $servicio_id,
    'servicio_nombre' => $servicio['nombre'],
    'nombre_cliente' => $nombre,
    'correo' => $email,
    'telefono' => $telefono,
    'fecha' => $fecha,
    'hora_inicio' => $hora_inicio,
    'hora_fin' => $hora_fin,
    'duracion' => $servicio['duracion'],
    'precio' => $servicio['precio'],
    'link_pago' => $servicio['link_pago'],
    'mensaje' => $notas,
    'estado' => 'pendiente',
    'estado_pago' => 'pendiente',
    'fecha_reserva' => date('Y-m-d H:i:s')
];

// Guardar en sesión para referencia
$_SESSION['ultima_reserva'] = $reserva;

// Formatear fecha para mostrar
$fecha_formateada = DateTime::createFromFormat('Y-m-d', $fecha);
$dias_semana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$dia_semana = $dias_semana[$fecha_formateada->format('w')];
$fecha_legible = $dia_semana . ', ' . $fecha_formateada->format('d') . ' de ' . $meses[(int)$fecha_formateada->format('m')] . ' de ' . $fecha_formateada->format('Y');

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserva Confirmada - Ink & Soul Studio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .success-animation {
            animation: scaleIn 0.5s ease-out;
        }
        @keyframes scaleIn {
            0% {
                transform: scale(0);
                opacity: 0;
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }
        .fade-in {
            animation: fadeIn 0.8s ease-out;
        }
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    
    <!-- Header -->
    <header class="gradient-bg text-white shadow-lg no-print">
        <div class="container mx-auto px-4 py-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-pen-nib text-3xl"></i>
                    <div>
                        <h1 class="text-2xl font-bold">Ink & Soul Studio</h1>
                        <p class="text-sm text-purple-200">Arte en tu piel</p>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <section class="py-12">
        <div class="container mx-auto px-4">
            <div class="max-w-3xl mx-auto">
                
                <!-- Success Message -->
                <div class="text-center mb-8 success-animation">
                    <div class="w-24 h-24 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-check-circle text-5xl text-green-500"></i>
                    </div>
                    <h2 class="text-3xl font-bold text-gray-800 mb-2">¡Reserva Confirmada!</h2>
                    <p class="text-gray-600 text-lg">Tu cita ha sido registrada exitosamente</p>
                </div>

                <!-- Booking Details Card -->
                <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-6 fade-in">
                    <div class="gradient-bg p-6 text-white">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-purple-200 mb-1">Código de Reserva</p>
                                <p class="text-2xl font-bold"><?php echo $reserva_id; ?></p>
                            </div>
                            <div class="text-right">
                                <span class="inline-block bg-white bg-opacity-20 px-4 py-2 rounded-full text-sm font-semibold">
                                    <i class="fas fa-clock mr-1"></i>
                                    Pendiente de Pago
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="p-8">
                        <!-- Service Info -->
                        <div class="mb-6 pb-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-paint-brush text-purple-600 mr-2"></i>
                                Servicio
                            </h3>
                            <div class="bg-purple-50 p-4 rounded-lg">
                                <p class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($servicio['nombre']); ?></p>
                                <p class="text-gray-600 text-sm mt-1"><?php echo htmlspecialchars($servicio['descripcion']); ?></p>
                            </div>
                        </div>

                        <!-- Date and Time -->
                        <div class="mb-6 pb-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-calendar-alt text-purple-600 mr-2"></i>
                                Fecha y Hora
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <p class="text-sm text-gray-600 mb-1">Fecha</p>
                                    <p class="font-bold text-gray-800"><?php echo $fecha_legible; ?></p>
                                </div>
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <p class="text-sm text-gray-600 mb-1">Horario</p>
                                    <p class="font-bold text-gray-800"><?php echo $hora_inicio; ?> - <?php echo $hora_fin; ?></p>
                                    <p class="text-sm text-gray-500">(<?php echo $servicio['duracion']; ?> minutos)</p>
                                </div>
                            </div>
                        </div>

                        <!-- Client Info -->
                        <div class="mb-6 pb-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-user text-purple-600 mr-2"></i>
                                Información del Cliente
                            </h3>
                            <div class="space-y-3">
                                <div class="flex items-center">
                                    <i class="fas fa-user-circle text-gray-400 w-6"></i>
                                    <span class="text-gray-700"><?php echo htmlspecialchars($reserva['nombre_cliente']); ?></span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-envelope text-gray-400 w-6"></i>
                                    <span class="text-gray-700"><?php echo htmlspecialchars($reserva['correo']); ?></span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-phone text-gray-400 w-6"></i>
                                    <span class="text-gray-700"><?php echo htmlspecialchars($reserva['telefono']); ?></span>
                                </div>
                                <?php if (!empty($reserva['mensaje'])): ?>
                                <div class="flex items-start">
                                    <i class="fas fa-sticky-note text-gray-400 w-6 mt-1"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Notas:</p>
                                        <p class="text-gray-700"><?php echo htmlspecialchars($reserva['mensaje']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Price -->
                        <div class="mb-6">
                            <div class="flex items-center justify-between bg-purple-50 p-4 rounded-lg">
                                <span class="text-lg font-semibold text-gray-800">Total a Pagar:</span>
                                <span class="text-3xl font-bold text-purple-600">$<?php echo number_format($servicio['precio'], 0, ',', '.'); ?></span>
                            </div>
                        </div>

                        <!-- Payment Button -->
                        <?php if (!empty($servicio['link_pago'])): ?>
                        <div class="mb-4">
                            <a href="<?php echo htmlspecialchars($servicio['link_pago']); ?>" 
                               target="_blank"
                               class="block w-full gradient-bg text-white font-bold py-4 px-6 rounded-lg text-center transition duration-300 shadow-lg hover:shadow-xl">
                                <i class="fas fa-credit-card mr-2"></i>
                                Proceder al Pago
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Notifications Info -->
                <div class="bg-blue-50 border-l-4 border-blue-500 p-6 rounded-lg mb-6 fade-in">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-500 text-2xl mr-4 mt-1"></i>
                        <div>
                            <h4 class="font-bold text-blue-900 mb-2">Confirmación Enviada</h4>
                            <p class="text-blue-800 text-sm mb-2">Hemos enviado la confirmación de tu reserva a:</p>
                            <ul class="text-blue-800 text-sm space-y-1">
                                <li><i class="fas fa-check mr-2"></i>Correo electrónico: <?php echo htmlspecialchars($reserva['correo']); ?></li>
                                <li><i class="fas fa-check mr-2"></i>WhatsApp: <?php echo htmlspecialchars($reserva['telefono']); ?></li>
                                <li><i class="fas fa-check mr-2"></i>Evento de calendario (adjunto en el correo)</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 no-print">
                    <button onclick="window.print()" 
                            class="bg-gray-600 hover:bg-gray-700 text-white font-semibold py-3 px-6 rounded-lg transition duration-300">
                        <i class="fas fa-print mr-2"></i>
                        Imprimir
                    </button>
                    <a href="index.php" 
                       class="bg-purple-600 hover:bg-purple-700 text-white font-semibold py-3 px-6 rounded-lg text-center transition duration-300">
                        <i class="fas fa-home mr-2"></i>
                        Volver al Inicio
                    </a>
                    <a href="reserva.php?servicio_id=<?php echo $servicio_id; ?>" 
                       class="bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-6 rounded-lg text-center transition duration-300">
                        <i class="fas fa-plus mr-2"></i>
                        Nueva Reserva
                    </a>
                </div>

            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-12 no-print">
        <div class="container mx-auto px-4 text-center">
            <p class="text-gray-400 text-sm">&copy; <?php echo date('Y'); ?> Ink & Soul Studio. Todos los derechos reservados.</p>
        </div>
    </footer>

</body>
</html>

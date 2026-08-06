<?php
// Incluir archivos necesarios
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/funciones.php';

// Obtener el ID del servicio desde la URL
$servicio_id = isset($_GET['servicio_id']) ? intval($_GET['servicio_id']) : 0;

try {
    $db = getDB();
    
    // Obtener información del servicio
    $stmt = $db->prepare("SELECT id, nombre, descripcion, precio, duracion_minutos as duracion, categoria, link_pago, activo FROM servicios WHERE id = ? AND activo = 1");
    $stmt->execute([$servicio_id]);
    $servicio = $stmt->fetch();
    
    // Verificar si el servicio existe
    if (!$servicio) {
        header('Location: index.php');
        exit;
    }
    
    // Obtener horarios de operación
    $stmt = $db->prepare("SELECT dia_semana, hora_apertura, hora_cierre FROM horarios WHERE activo = 1");
    $stmt->execute();
    $horarios_db = $stmt->fetchAll();
    
    // Mapeo de nombres de días a números (0-6)
    $dias_mapa = [
        'Lunes' => 1,
        'Martes' => 2,
        'Miércoles' => 3,
        'Jueves' => 4,
        'Viernes' => 5,
        'Sábado' => 6,
        'Domingo' => 0
    ];
    
    // Convertir a formato array indexado por día (0-6)
    $horarios_operacion = array_fill(0, 7, null);
    foreach ($horarios_db as $horario) {
        $dia_numero = $dias_mapa[$horario['dia_semana']];
        $horarios_operacion[$dia_numero] = [
            'apertura' => substr($horario['hora_apertura'], 0, 5),
            'cierre' => substr($horario['hora_cierre'], 0, 5)
        ];
    }
    
    // Obtener reservas existentes (próximos 60 días)
    $fecha_inicio = date('Y-m-d');
    $fecha_fin = date('Y-m-d', strtotime('+60 days'));
    
    $stmt = $db->prepare("
        SELECT fecha, hora_inicio, hora_fin 
        FROM reservas 
        WHERE fecha BETWEEN ? AND ? 
        AND estado != 'cancelada'
        ORDER BY fecha, hora_inicio
    ");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $reservas_db = $stmt->fetchAll();
    
    // Agrupar reservas por fecha
    $reservas_existentes = [];
    foreach ($reservas_db as $reserva) {
        $fecha = $reserva['fecha'];
        if (!isset($reservas_existentes[$fecha])) {
            $reservas_existentes[$fecha] = [];
        }
        $reservas_existentes[$fecha][] = [
            'hora_inicio' => substr($reserva['hora_inicio'], 0, 5),
            'hora_fin' => substr($reserva['hora_fin'], 0, 5)
        ];
    }
    
} catch (PDOException $e) {
    registrarLog("Error al cargar datos de reserva: " . $e->getMessage(), 'ERROR');
    mostrarError("Error al cargar la información. Por favor intenta nuevamente.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar: <?php echo htmlspecialchars($servicio['nombre']); ?> - Ink & Soul Studio</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .time-slot {
            transition: all 0.3s ease;
        }
        .time-slot:hover:not(.disabled) {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        .time-slot.selected {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
        }
        .time-slot.disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        .form-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
    </style>
</head>
<body class="bg-[#17171B]">
    
    <!-- Header -->
    <header class="bg-[#0B0B0D] text-white shadow-lg">
        <div class="container mx-auto px-4 py-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <img src="img/Favicon-Page.png" alt="Logo Ink & Soul Studio" class="h-16 w-16">

                    <div>
                        <h1 class="text-2xl font-bold">Pabón Company</h1>
                        <p class="text-sm ">Arte en tu piel</p>
                    </div>
                </div>
                <a href="index.php" class="flex items-center space-x-2 hover:text-purple-200 transition">
                    <i class="fas fa-arrow-left"></i>
                    <span>Volver a Servicios</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <section class="py-12">
        <div class="container mx-auto px-4">
            <div class="max-w-4xl mx-auto">
                
                <!-- Service Info Card -->
                <div class="bg-[#2D2F36] rounded-xl shadow-lg overflow-hidden border border-[#434245] mb-8" >
                    <div class="bg-[#2D2F36] p-6 text-white border-b border-[#434245]">
                        <h2 class="text-3xl text-[#C8C8C8] hover:text-white font-bold mb-2"><?php echo htmlspecialchars($servicio['nombre']); ?></h2>
                        <p class="text-[#93959C] "><?php echo htmlspecialchars($servicio['descripcion']); ?></p>
                    </div>
                    <div class="p-6 bg-[#2D2F36]">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-[#696A6D] border border-[#A9A9A9] rounded-full flex items-center justify-center">
                                    <i class="fas fa-clock  text-white text-xl"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-[#93959C]">Duración</p>
                                    <p class="font-bold text-white">
                                        <?php 
                                        $horas = floor($servicio['duracion'] / 60);
                                        $minutos = $servicio['duracion'] % 60;
                                        if ($horas == 0) {
                                            echo $minutos . ' min';
                                        } elseif ($minutos == 0) {
                                            echo $horas . ' h';
                                        } else {
                                            echo $horas . ' h ' . $minutos . ' min';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-[#696A6D] border border-[#A9A9A9] rounded-full flex items-center justify-center">
                                    <i class="fas fa-tag text-white text-xl"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-[#93959C]">Precio</p>
                                    <p class="font-bold text-white text-xl">$<?php echo number_format($servicio['precio'], 0, ',', '.'); ?></p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-[#696A6D] border border-[#A9A9A9] rounded-full flex items-center justify-center">
                                    <i class="fas fa-calendar-check text-white text-xl"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-[#93959C]">Confirmación</p>
                                    <p class="font-bold text-white">Inmediata</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Booking Form -->
                <form id="bookingForm" action="confirmar_reserva.php" method="POST" class="bg-[#2D2F36] rounded-xl border border-[#434245] shadow-lg p-8">
                    <input type="hidden" name="servicio_id" value="<?php echo $servicio['id']; ?>">
                    
                    <h3 class="text-2xl font-bold text-[#C8C8C8] mb-6">
                        <i class="fas fa-calendar-alt text-[#C8C8C8] mr-2"></i>
                        Completa tu Reserva
                    </h3>

                    <!-- Step 1: Personal Information -->
                    <div class="mb-8">
                        <h4 class="text-lg font-semibold text-[#93959C] mb-4 flex items-center">
                            <span class="w-8 h-8 bg-[#696A6D] text-white border border-[#A9A9A9] rounded-full flex items-center justify-center mr-3 text-sm">1</span>
                            Información Personal
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="nombre" class="block text-sm font-medium text-[#93959C] mb-2">
                                    Nombre Completo <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       id="nombre" 
                                       name="nombre" 
                                       required 
                                       class="form-input bg-[#696A6D] text-white w-full px-4 py-3 border border-[#A9A9A9] rounded-full focus:outline-none transition"
                                       placeholder="Juan Pérez">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-[#93959C] mb-2">
                                    Correo Electrónico <span class="text-red-500">*</span>
                                </label>
                                <input type="email" 
                                       id="email" 
                                       name="email" 
                                       required 
                                       class="form-input w-full px-4 py-3 bg-[#696A6D] text-white border border-[#A9A9A9] rounded-full focus:outline-none transition"
                                       placeholder="juan@ejemplo.com">
                            </div>
                            <div>
                                <label for="telefono" class="block text-sm font-medium text-[#93959C] mb-2">
                                    Teléfono <span class="text-red-500">*</span>
                                </label>
                                <input type="tel" 
                                       id="telefono" 
                                       name="telefono" 
                                       required 
                                       class="form-input w-full px-4 py-3 bg-[#696A6D] text-white border border-[#A9A9A9] rounded-full focus:outline-none transition"
                                       placeholder="+57 300 123 4567">
                            </div>
                            <div>
                                <label for="notas" class="block text-sm font-medium text-[#93959C] mb-2">
                                    Notas (Opcional)
                                </label>
                                <input type="text" 
                                       id="notas" 
                                       name="notas" 
                                       class="form-input w-full px-4 py-3 bg-[#696A6D] text-white border border-[#A9A9A9] rounded-full focus:outline-none transition"
                                       placeholder="Alergias, preferencias, etc.">
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Date Selection -->
                    <div class="mb-8">
                        <h4 class="text-lg font-semibold text-[#93959C] mb-4 flex items-center">
                            <span class="w-8 h-8 bg-[#696A6D] text-white border border-[#A9A9A9] rounded-full flex items-center justify-center mr-3 text-sm">2</span>
                            Selecciona la Fecha
                        </h4>
                        <div>
                            <input type="date" 
                                   id="fecha" 
                                   name="fecha" 
                                   required 
                                   min="<?php echo date('Y-m-d'); ?>"
                                   max="<?php echo date('Y-m-d', strtotime('+60 days')); ?>"
                                   class="form-input w-full px-4 py-3 bg-[#696A6D] text-white border border-[#A9A9A9] rounded-full focus:outline-none transition text-lg"
                                   onchange="cargarHorariosDisponibles()">
                            <p class="text-sm text-[#93959C] mt-2">
                                <i class="fas fa-info-circle mr-1"></i>
                                Puedes reservar hasta 60 días de anticipación
                            </p>
                        </div>
                    </div>

                    <!-- Step 3: Time Selection -->
                    <div class="mb-8">
                        <h4 class="text-lg font-semibold text-[#93959C] mb-4 flex items-center">
                            <span class="w-8 h-8 bg-[#696A6D] text-white border border-[#A9A9A9] rounded-full flex items-center justify-center mr-3 text-sm">3</span>
                            Selecciona la Hora
                        </h4>
                        <div id="horariosContainer" class="text-center py-8 text-[#93959C]">
                            <i class="fas fa-calendar-day text-4xl mb-3 text-gray-300"></i>
                            <p>Selecciona una fecha para ver los horarios disponibles</p>
                        </div>
                        <input type="hidden" id="hora_inicio" name="hora_inicio" required>
                    </div>

                    <!-- Submit Button -->
                    <div class="border-t pt-6">
                        <button type="submit" 
                                id="submitBtn"
                                disabled
                                class="w-full bg-[#434245]  hover:bg-[#696A6D] text-white font-bold py-4 px-6 rounded-full transition duration-300 shadow-lg hover:shadow-xl disabled:opacity-50 disabled:cursor-not-allowed">
                            <i class="fas fa-check-circle mr-2"></i>
                            Confirmar Reserva
                        </button>
                        <p class="text-center text-sm text-[#93959C] mt-4">
                            Al confirmar, recibirás un correo y WhatsApp con los detalles de tu cita
                        </p>
                    </div>
                </form>

            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-[#0B0B0D] text-white py-8 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p class="text-white text-sm">&copy; <?php echo date('Y'); ?> Pabón Company. Todos los derechos reservados.</p>
        </div>
    </footer>

    <script>
        // Datos del servicio y horarios desde PHP
        const servicioDuracion = <?php echo $servicio['duracion']; ?>;
        const horariosOperacion = <?php echo json_encode($horarios_operacion); ?>;
        const reservasExistentes = <?php echo json_encode($reservas_existentes); ?>;

        let horaSeleccionada = null;

        // Función para cargar horarios disponibles
        function cargarHorariosDisponibles() {
            const fechaInput = document.getElementById('fecha');
            const fecha = fechaInput.value;
            
            if (!fecha) return;

            const fechaObj = new Date(fecha + 'T00:00:00');
            const diaSemana = fechaObj.getDay();
            
            const container = document.getElementById('horariosContainer');
            
        // Verificar si el día está abierto
        if (!horariosOperacion[diaSemana]) {
            const diaNombres = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
            const nombreDia = diaNombres[diaSemana];
            container.innerHTML = `
                <div class="text-center py-8">
                    <i class="fas fa-store-slash text-4xl mb-3 text-red-400"></i>
                    <p class="text-red-600 font-semibold">Lo sentimos, estamos cerrados los ${nombreDia.toLowerCase()}s</p>
                    <p class="text-gray-500 text-sm mt-2">Por favor selecciona otro día</p>
                </div>
            `;
            return;
        }

            const horario = horariosOperacion[diaSemana];
            const horariosDisponibles = generarHorarios(horario.apertura, horario.cierre, servicioDuracion, fecha);
            
            if (horariosDisponibles.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-8">
                        <i class="fas fa-calendar-times text-4xl mb-3 text-yellow-400"></i>
                        <p class="text-yellow-600 font-semibold">No hay horarios disponibles para esta fecha</p>
                        <p class="text-gray-500 text-sm mt-2">Por favor selecciona otro día</p>
                    </div>
                `;
                return;
            }

            // Mostrar horarios disponibles
            let html = '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
            horariosDisponibles.forEach(horario => {
                const disabledClass = horario.disponible ? '' : 'disabled';
                const disabledAttr = horario.disponible ? '' : 'disabled';
                const duracionTexto = convertirMinutosAHoras(servicioDuracion);
                
                html += `
                    <button type="button" 
                            class="time-slot ${disabledClass} p-4 border-2 border-gray-300 rounded-lg font-semibold text-gray-700 hover:border-purple-600 hover:bg-purple-50 transition-all duration-200"
                            data-hora="${horario.hora}"
                            ${disabledAttr}
                            onclick="seleccionarHora('${horario.hora}')">
                        <div class="text-center">
                            <div class="text-lg font-bold">${horario.hora}</div>
                            <div class="text-sm text-gray-500 mt-1">a ${horario.horaFin}</div>
                            <div class="text-xs text-gray-400 mt-1">(${duracionTexto})</div>
                        </div>
                    </button>
                `;
            });
            html += '</div>';
            
            container.innerHTML = html;
        }

        // Función para convertir minutos a horas y minutos
        function convertirMinutosAHoras(minutos) {
            const horas = Math.floor(minutos / 60);
            const mins = minutos % 60;
            if (horas === 0) {
                return `${mins} min`;
            } else if (mins === 0) {
                return `${horas} h`;
            } else {
                return `${horas} h ${mins} min`;
            }
        }

        // Función para generar horarios divididos por duración del servicio
        function generarHorarios(apertura, cierre, duracion, fecha) {
            const horarios = [];
            const [horaApertura, minApertura] = apertura.split(':').map(Number);
            const [horaCierre, minCierre] = cierre.split(':').map(Number);
            
            let horaActual = horaApertura * 60 + minApertura;
            const horaCierreMin = horaCierre * 60 + minCierre;
            
            // Calcular hora de fin para cada bloque
            while (horaActual + duracion <= horaCierreMin) {
                const horasInicio = Math.floor(horaActual / 60);
                const minutosInicio = horaActual % 60;
                const horaInicioStr = `${String(horasInicio).padStart(2, '0')}:${String(minutosInicio).padStart(2, '0')}`;
                
                const horaFin = horaActual + duracion;
                const horasFin = Math.floor(horaFin / 60);
                const minutosFin = horaFin % 60;
                const horaFinStr = `${String(horasFin).padStart(2, '0')}:${String(minutosFin).padStart(2, '0')}`;
                
                // Verificar si está disponible
                const disponible = verificarDisponibilidad(fecha, horaInicioStr, duracion);
                
                horarios.push({
                    hora: horaInicioStr,
                    horaFin: horaFinStr,
                    disponible: disponible
                });
                
                // Avanzar por la duración del servicio (no por intervalos fijos)
                horaActual += duracion;
            }
            
            return horarios;
        }

        // Función para verificar disponibilidad
        function verificarDisponibilidad(fecha, horaInicio, duracion) {
            if (!reservasExistentes[fecha]) return true;
            
            const [horaIni, minIni] = horaInicio.split(':').map(Number);
            const inicioMin = horaIni * 60 + minIni;
            const finMin = inicioMin + duracion;
            
            for (const reserva of reservasExistentes[fecha]) {
                const [horaResIni, minResIni] = reserva.hora_inicio.split(':').map(Number);
                const [horaResFin, minResFin] = reserva.hora_fin.split(':').map(Number);
                const resInicioMin = horaResIni * 60 + minResIni;
                const resFinMin = horaResFin * 60 + minResFin;
                
                // Verificar solapamiento
                if (inicioMin < resFinMin && finMin > resInicioMin) {
                    return false;
                }
            }
            
            return true;
        }

        // Función para seleccionar hora
        function seleccionarHora(hora) {
            // Remover selección anterior
            document.querySelectorAll('.time-slot').forEach(slot => {
                slot.classList.remove('selected');
            });
            
            // Agregar selección actual
            event.target.classList.add('selected');
            horaSeleccionada = hora;
            
            // Actualizar campo oculto
            document.getElementById('hora_inicio').value = hora;
            
            // Habilitar botón de envío
            document.getElementById('submitBtn').disabled = false;
        }

        // Validación del formulario
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            if (!horaSeleccionada) {
                e.preventDefault();
                alert('Por favor selecciona una hora para tu cita');
                return false;
            }
        });
    </script>

</body>
</html>

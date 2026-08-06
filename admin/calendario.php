<?php
// Incluir archivos necesarios
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

// Iniciar sesión
session_start();

// Obtener servicios activos de la base de datos
try {
    $db = getDB();
    $stmt = $db->query("
        SELECT id, nombre, descripcion, precio, duracion_minutos as duracion, imagen, activo
        FROM servicios 
        WHERE activo = 1
        ORDER BY id ASC
        LIMIT 6
    ");
    $servicios = $stmt->fetchAll();
    
    // Convertir minutos a horas para cada servicio
    foreach ($servicios as &$servicio) {
        $minutos = $servicio['duracion'];
        if ($minutos >= 60) {
            $horas = floor($minutos / 60);
            $minutosRestantes = $minutos % 60;
            if ($minutosRestantes > 0) {
                $servicio['duracion_horas'] = $horas . 'h ' . $minutosRestantes . 'min';
            } else {
                $servicio['duracion_horas'] = $horas . 'h';
            }
        } else {
            $servicio['duracion_horas'] = $minutos . 'min';
        }
    }
    unset($servicio); // Romper la referencia
} catch (PDOException $e) {
    registrarLog("Error al cargar servicios: " . $e->getMessage(), 'ERROR');
    $servicios = [];
}

// En producción, aquí iría la verificación de autenticación
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario - Ink & Soul Studio Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/es.js'></script>
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar-link {
            transition: all 0.3s ease;
        }
        .sidebar-link:hover {
            background-color: rgba(102, 126, 234, 0.1);
            border-left: 4px solid #667eea;
        }
        .sidebar-link.active {
            background-color: rgba(102, 126, 234, 0.15);
            border-left: 4px solid #667eea;
            font-weight: 600;
        }
        .fc {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        .fc-toolbar-title {
            font-weight: 600;
            color: #374151;
        }
        .fc-button {
            background-color: #667eea !important;
            border-color: #667eea !important;
            font-weight: 500;
        }
        .fc-button:hover {
            background-color: #5a67d8 !important;
            border-color: #5a67d8 !important;
        }
        .fc-button-active {
            background-color: #4c51bf !important;
            border-color: #4c51bf !important;
        }
        .fc-event {
            border: none;
            border-radius: 6px;
            padding: 2px 4px;
            font-size: 0.875rem;
            cursor: pointer;
        }
        .fc-daygrid-event {
            margin: 1px 2px;
        }
        .evento-reserva {
            font-size: 0.75rem;
            line-height: 1.2;
        }
        .evento-titulo {
            font-weight: 600;
            margin-bottom: 2px;
        }
        .evento-detalles {
            font-size: 0.7rem;
            opacity: 0.8;
        }
    </style>
</head>
<body class="bg-gray-50">
    
    <div class="flex h-screen overflow-hidden">
        
        <!-- Sidebar -->
        <aside class="w-64 bg-white shadow-lg flex-shrink-0">
            <div class="gradient-bg p-6 text-white">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-pen-nib text-2xl"></i>
                    <div>
                        <h1 class="text-xl font-bold">Ink & Soul</h1>
                        <p class="text-xs text-purple-200">Panel Admin</p>
                    </div>
                </div>
            </div>
            
            <nav class="p-4">
                <ul class="space-y-2">
                    <li>
                        <a href="dashboard.php" class="sidebar-link flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
                            <i class="fas fa-chart-line w-5"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="reservas.php" class="sidebar-link flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
                            <i class="fas fa-calendar-check w-5"></i>
                            <span>Reservas</span>
                        </a>
                    </li>
                    <li>
                        <a href="servicios.php" class="sidebar-link flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
                            <i class="fas fa-paint-brush w-5"></i>
                            <span>Servicios</span>
                        </a>
                    </li>
                    <li>
                        <a href="horarios.php" class="sidebar-link flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
                            <i class="fas fa-clock w-5"></i>
                            <span>Horarios</span>
                        </a>
                    </li>
                    <li>
                        <a href="calendario.php" class="sidebar-link active flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
                            <i class="fas fa-calendar-alt w-5"></i>
                            <span>Calendario</span>
                        </a>
                    </li>
                    <li class="pt-4 border-t">
                        <a href="../index.php" class="sidebar-link flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
                            <i class="fas fa-globe w-5"></i>
                            <span>Ver Sitio Web</span>
                        </a>
                    </li>
                    <li>
                        <a href="#" class="sidebar-link flex items-center space-x-3 px-4 py-3 rounded-lg text-red-600">
                            <i class="fas fa-sign-out-alt w-5"></i>
                            <span>Cerrar Sesión</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            
            <!-- Top Bar -->
            <header class="bg-white shadow-sm">
                <div class="px-8 py-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Calendario de Reservas</h2>
                        <p class="text-sm text-gray-600">Visualiza y gestiona todas las reservas</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="text-right">
                            <p class="text-sm font-semibold text-gray-800">Administrador</p>
                            <p class="text-xs text-gray-500"><?php echo date('d/m/Y H:i'); ?></p>
                        </div>
                        <div class="w-10 h-10 bg-purple-600 rounded-full flex items-center justify-center text-white font-bold">
                            A
                        </div>
                    </div>
                </div>
            </header>

            <!-- Calendar Content -->
            <main class="p-8">
                
                <!-- Calendar Container -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    <div class="p-6 border-b bg-gradient-to-r from-purple-50 to-white">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xl font-bold text-gray-800 flex items-center">
                                <i class="fas fa-calendar-alt text-purple-600 mr-2"></i>
                                Calendario de Reservas
                            </h3>
                            <div class="flex space-x-2">
                                <button id="todayBtn" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">
                                    <i class="fas fa-calendar-day mr-1"></i> Hoy
                                </button>
                                <button id="addReservationBtn" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">
                                    <i class="fas fa-plus mr-1"></i> Nueva Reserva
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="p-6">
                        <div id="calendar"></div>
                    </div>
                </div>

            </main>

        </div>

    </div>

    <!-- Modal para Detalles de Reserva -->
    <div id="reservationDetailsModal" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50 hidden">
        <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4">
            <div class="gradient-bg p-6 text-white rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-2xl font-bold flex items-center">
                        <i class="fas fa-calendar-check mr-2"></i>
                        Detalles de Reserva
                    </h3>
                    <button onclick="closeDetailsModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            
            <div class="p-6">
                <!-- Información de la Reserva -->
                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-800 mb-2">👤 Cliente</h4>
                            <p id="detailCliente" class="text-gray-700"></p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-800 mb-2">📧 Email</h4>
                            <p id="detailEmail" class="text-gray-700"></p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-800 mb-2">📞 Teléfono</h4>
                            <p id="detailTelefono" class="text-gray-700"></p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-800 mb-2">🎨 Servicio</h4>
                            <p id="detailServicio" class="text-gray-700"></p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-800 mb-2">📅 Fecha</h4>
                            <p id="detailFecha" class="text-gray-700"></p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-800 mb-2">⏰ Horario</h4>
                            <p id="detailHorario" class="text-gray-700"></p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-800 mb-2">📝 Estado</h4>
                            <p id="detailEstado" class="text-gray-700"></p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <h4 class="font-semibold text-gray-800 mb-2">💳 Estado Pago</h4>
                            <p id="detailEstadoPago" class="text-gray-700"></p>
                        </div>
                    </div>
                    
                    <div id="detailNotasContainer" class="bg-gray-50 p-4 rounded-lg hidden">
                        <h4 class="font-semibold text-gray-800 mb-2">📋 Notas</h4>
                        <p id="detailNotas" class="text-gray-700"></p>
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="flex space-x-4 mt-6">
                    <button type="button" 
                            onclick="closeDetailsModal()" 
                            class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-3 px-6 rounded-lg transition">
                        Cerrar
                    </button>
                    <button type="button" 
                            onclick="editarReserva()" 
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-lg transition">
                        <i class="fas fa-edit mr-2"></i>
                        Editar
                    </button>
                    <button type="button" 
                            onclick="eliminarReserva()" 
                            class="flex-1 bg-red-600 hover:bg-red-700 text-white font-semibold py-3 px-6 rounded-lg transition">
                        <i class="fas fa-trash mr-2"></i>
                        Eliminar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Nueva Reserva -->
    <div id="reservationModal" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50 hidden">
        <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="gradient-bg p-6 text-white rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-2xl font-bold flex items-center">
                        <i class="fas fa-calendar-plus mr-2"></i>
                        Nueva Reserva - <span id="modalFecha" class="ml-2"></span>
                    </h3>
                    <button onclick="closeModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            
            <div class="p-6">
                <!-- Información de la fecha seleccionada -->
                <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="font-semibold text-blue-800">Fecha seleccionada:</h4>
                            <p class="text-blue-600" id="fechaSeleccionada"></p>
                        </div>
                        <div class="text-right">
                            <h4 class="font-semibold text-blue-800">Cliente:</h4>
                            <p class="text-blue-600" id="clienteInfo">Sin información</p>
                        </div>
                    </div>
                </div>

                <!-- Selección de Servicios -->
                <div class="mb-6">
                    <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-paint-brush mr-2 text-purple-600"></i>
                        Selecciona un Servicio
                    </h4>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($servicios as $servicio): ?>
                        <div class="bg-white border-2 border-gray-200 rounded-xl overflow-hidden hover:border-purple-400 hover:shadow-lg transition cursor-pointer servicio-card relative"
                             data-servicio-id="<?php echo $servicio['id']; ?>"
                             data-servicio-nombre="<?php echo htmlspecialchars($servicio['nombre']); ?>"
                             data-servicio-precio="<?php echo $servicio['precio']; ?>"
                             data-servicio-duracion="<?php echo $servicio['duracion']; ?>"
                             onclick="seleccionarServicio(this)">
                            <!-- Imagen del servicio -->
                            <div class="h-32 bg-gray-200 overflow-hidden">
                                <?php if (!empty($servicio['imagen'])): ?>
                                <img src="../img/<?php echo htmlspecialchars($servicio['imagen']); ?>" 
                                     alt="<?php echo htmlspecialchars($servicio['nombre']); ?>"
                                     class="w-full h-full object-cover">
                                <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-purple-400 to-purple-600 flex items-center justify-center">
                                    <div class="text-center text-white">
                                        <i class="fas fa-paint-brush text-2xl mb-1"></i>
                                        <p class="text-xs font-semibold">Sin imagen</p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="p-4">
                                <h5 class="font-bold text-gray-800 text-sm mb-1"><?php echo htmlspecialchars($servicio['nombre']); ?></h5>
                                <p class="text-xs text-gray-600 mb-2 line-clamp-2"><?php echo htmlspecialchars($servicio['descripcion']); ?></p>
                                
                                <div class="flex items-center justify-between">
                                    <div class="text-xs text-gray-500">
                                        <i class="fas fa-clock mr-1"></i>
                                        <?php echo $servicio['duracion_horas']; ?>
                                    </div>
                                    <div class="font-bold text-purple-600 text-sm">
                                        $<?php echo number_format($servicio['precio'], 0, ',', '.'); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Indicador de selección -->
                            <div class="seleccion-indicator hidden absolute top-2 right-2 w-6 h-6 bg-green-500 rounded-full flex items-center justify-center">
                                <i class="fas fa-check text-white text-xs"></i>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Formulario de Reserva -->
                <form id="reservationForm" class="border-t pt-6">
                    <input type="hidden" id="servicio_id" name="servicio_id">
                    <input type="hidden" id="fecha" name="fecha">
                    
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="cliente_nombre" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Nombre del Cliente <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       id="cliente_nombre" 
                                       name="cliente_nombre" 
                                       required 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600"
                                       placeholder="Nombre completo"
                                       oninput="actualizarClienteInfo()">
                            </div>

                            <div>
                                <label for="cliente_email" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Email del Cliente <span class="text-red-500">*</span>
                                </label>
                                <input type="email" 
                                       id="cliente_email" 
                                       name="cliente_email" 
                                       required
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600"
                                       placeholder="email@ejemplo.com">
                            </div>

                            <div>
                                <label for="cliente_telefono" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Teléfono del Cliente <span class="text-red-500">*</span>
                                </label>
                                <input type="tel" 
                                       id="cliente_telefono" 
                                       name="cliente_telefono" 
                                       required
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600"
                                       placeholder="+57 300 123 4567">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="hora_inicio" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Hora de Inicio <span class="text-red-500">*</span>
                                </label>
                                <select id="hora_inicio" 
                                        name="hora_inicio" 
                                        required 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600">
                                    <option value="">Selecciona hora</option>
                                    <?php
                                    // Generar horas disponibles de 9:00 AM a 6:00 PM
                                    for ($hora = 9; $hora <= 18; $hora++) {
                                        $horaFormato = str_pad($hora, 2, '0', STR_PAD_LEFT) . ':00';
                                        echo "<option value=\"$horaFormato\">$horaFormato</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div>
                                <label for="duracion_servicio" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Duración del Servicio
                                </label>
                                <input type="text" 
                                       id="duracion_servicio" 
                                       readonly 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg bg-gray-50 text-gray-600"
                                       placeholder="Selecciona un servicio">
                            </div>
                        </div>

                        <div>
                            <label for="notas" class="block text-sm font-semibold text-gray-700 mb-2">
                                Notas Adicionales
                            </label>
                            <textarea id="notas" 
                                      name="notas" 
                                      rows="3" 
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600"
                                      placeholder="Notas adicionales sobre la reserva..."></textarea>
                        </div>
                    </div>

                    <div class="flex space-x-4 mt-6">
                        <button type="button" 
                                onclick="closeModal()" 
                                class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-3 px-6 rounded-lg transition">
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="flex-1 gradient-bg text-white font-semibold py-3 px-6 rounded-lg hover:shadow-lg transition disabled:opacity-50 disabled:cursor-not-allowed"
                                id="btnGuardarReserva"
                                disabled>
                            <i class="fas fa-save mr-2"></i>
                            Guardar Reserva
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Variables globales
        let calendar;
        let selectedDate = null;

        // Función para convertir minutos a horas
        function convertirMinutosAHoras(minutos) {
            minutos = parseInt(minutos);
            if (minutos >= 60) {
                const horas = Math.floor(minutos / 60);
                const minutosRestantes = minutos % 60;
                if (minutosRestantes > 0) {
                    return `${horas}h ${minutosRestantes}min`;
                } else {
                    return `${horas}h`;
                }
            } else {
                return `${minutos}min`;
            }
        }
        
        // Función para seleccionar servicio
        function seleccionarServicio(elemento) {
            // Resetear selección anterior
            resetearSeleccionServicios();
            
            // Marcar como seleccionado
            elemento.classList.add('border-purple-500', 'bg-purple-50');
            const indicador = elemento.querySelector('.seleccion-indicator');
            indicador.classList.remove('hidden');
            
            // Obtener datos del servicio
            const servicioId = elemento.getAttribute('data-servicio-id');
            const servicioNombre = elemento.getAttribute('data-servicio-nombre');
            const servicioPrecio = elemento.getAttribute('data-servicio-precio');
            const servicioDuracion = elemento.getAttribute('data-servicio-duracion');
            
            // Convertir duración a formato horas
            const duracionFormateada = convertirMinutosAHoras(servicioDuracion);
            
            // Actualizar formulario
            document.getElementById('servicio_id').value = servicioId;
            document.getElementById('duracion_servicio').value = duracionFormateada;
            
            // Actualizar estado del botón de guardar
            actualizarEstadoBotonGuardar();
        }
        
        // Función para resetear selección de servicios
        function resetearSeleccionServicios() {
            const servicios = document.querySelectorAll('.servicio-card');
            servicios.forEach(servicio => {
                servicio.classList.remove('border-purple-500', 'bg-purple-50');
                const indicador = servicio.querySelector('.seleccion-indicator');
                indicador.classList.add('hidden');
            });
            
            document.getElementById('servicio_id').value = '';
            document.getElementById('duracion_servicio').value = '';
        }
        
        // Función para actualizar información del cliente
        function actualizarClienteInfo() {
            const nombre = document.getElementById('cliente_nombre').value;
            const clienteInfo = document.getElementById('clienteInfo');
            
            if (nombre.trim()) {
                clienteInfo.textContent = nombre;
                clienteInfo.classList.remove('text-blue-600');
                clienteInfo.classList.add('text-green-600', 'font-semibold');
            } else {
                clienteInfo.textContent = 'Sin información';
                clienteInfo.classList.remove('text-green-600', 'font-semibold');
                clienteInfo.classList.add('text-blue-600');
            }
            
            actualizarEstadoBotonGuardar();
        }
        
        // Función para actualizar estado del botón de guardar
        function actualizarEstadoBotonGuardar() {
            const btnGuardar = document.getElementById('btnGuardarReserva');
            const servicioSeleccionado = document.getElementById('servicio_id').value;
            const clienteNombre = document.getElementById('cliente_nombre').value.trim();
            const clienteEmail = document.getElementById('cliente_email').value.trim();
            const clienteTelefono = document.getElementById('cliente_telefono').value.trim();
            const horaInicio = document.getElementById('hora_inicio').value;
            
            // Verificar que todos los campos requeridos estén completos
            const camposCompletos = servicioSeleccionado && clienteNombre && clienteEmail && clienteTelefono && horaInicio;
            
            if (camposCompletos) {
                btnGuardar.disabled = false;
                btnGuardar.classList.remove('disabled:opacity-50', 'disabled:cursor-not-allowed');
            } else {
                btnGuardar.disabled = true;
                btnGuardar.classList.add('disabled:opacity-50', 'disabled:cursor-not-allowed');
            }
        }
        
        // Función para cerrar modal
        function closeModal() {
            const modal = document.getElementById('reservationModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        
        // Función para guardar reserva
        function guardarReserva(event) {
            event.preventDefault();
            
            const form = document.getElementById('reservationForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());
            
            // Mostrar loading
            const btnGuardar = document.getElementById('btnGuardarReserva');
            btnGuardar.disabled = true;
            btnGuardar.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Guardando...';
            
            // Enviar datos al servidor
            fetch('api/guardar_reserva.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Mostrar mensaje de éxito
                    const servicioNombre = document.querySelector('.servicio-card.border-purple-500').getAttribute('data-servicio-nombre');
                    const fecha = document.getElementById('fechaSeleccionada').textContent;
                    const cliente = document.getElementById('cliente_nombre').value;
                    const hora = document.getElementById('hora_inicio').value;
                    
                    alert(`✅ Reserva creada exitosamente!\n\n📅 Fecha: ${fecha}\n⏰ Hora: ${hora}\n👤 Cliente: ${cliente}\n🎨 Servicio: ${servicioNombre}\n\nLa reserva ha sido guardada en la base de datos.`);
                    
                    // Recargar eventos del calendario
                    calendar.refetchEvents();
                    
                    // Cerrar modal
                    closeModal();
                } else {
                    alert('❌ Error al guardar la reserva: ' + result.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Error al guardar la reserva');
            })
            .finally(() => {
                // Restaurar botón
                btnGuardar.disabled = false;
                btnGuardar.innerHTML = '<i class="fas fa-save mr-2"></i> Guardar Reserva';
            });
        }

        // Inicializar FullCalendar
        function inicializarCalendario() {
            const calendarEl = document.getElementById('calendar');
            
            calendar = new FullCalendar.Calendar(calendarEl, {
                locale: 'es',
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                buttonText: {
                    today: 'Hoy',
                    month: 'Mes',
                    week: 'Semana',
                    day: 'Día'
                },
                events: 'api/obtener_reservas.php',
                eventContent: function(arg) {
                    const eventData = arg.event.extendedProps;
                    const duracionFormateada = convertirMinutosAHoras(eventData.duracion);
                    
                    return {
                        html: `
                            <div class="evento-reserva">
                                <div class="evento-titulo">${eventData.servicio_nombre}</div>
                                <div class="evento-detalles">
                                    👤 ${eventData.cliente_nombre}<br>
                                    ⏰ ${duracionFormateada}<br>
                                    📧 ${eventData.cliente_email}<br>
                                    📞 ${eventData.cliente_telefono}
                                </div>
                            </div>
                        `
                    };
                },
                eventClick: function(info) {
                    const eventData = info.event.extendedProps;
                    const reservaId = info.event.id;
                    const fecha = info.event.start.toISOString().split('T')[0];
                    const horaInicio = info.event.start.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
                    const horaFin = info.event.end.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
                    
                    abrirModalDetallesReserva(reservaId, eventData, fecha, horaInicio, horaFin);
                },
                dateClick: function(info) {
                    selectedDate = info.dateStr;
                    const fecha = new Date(selectedDate);
                    const fechaLegible = fecha.toLocaleDateString('es-ES', { 
                        weekday: 'long', 
                        year: 'numeric', 
                        month: 'long', 
                        day: 'numeric' 
                    });
                    
                    abrirModalReserva(selectedDate, fechaLegible);
                },
                eventTimeFormat: {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                },
                slotMinTime: '09:00:00',
                slotMaxTime: '19:00:00',
                allDaySlot: false,
                navLinks: true,
                editable: false,
                selectable: true,
                nowIndicator: true,
                dayMaxEvents: true,
                height: 'auto'
            });
            
            calendar.render();
        }
        
        // Función para abrir modal de reserva
        function abrirModalReserva(fechaStr, fechaLegible) {
            const modal = document.getElementById('reservationModal');
            const form = document.getElementById('reservationForm');
            
            // Resetear formulario y selecciones
            form.reset();
            resetearSeleccionServicios();
            actualizarEstadoBotonGuardar();
            
            // Establecer fecha seleccionada
            document.getElementById('fecha').value = fechaStr;
            document.getElementById('modalFecha').textContent = fechaLegible;
            document.getElementById('fechaSeleccionada').textContent = fechaLegible;
            
            // Mostrar modal
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        
        // Variables para el modal de detalles
        let currentReservaId = null;
        let currentReservaData = null;

        // Función para abrir modal de detalles de reserva
        function abrirModalDetallesReserva(reservaId, eventData, fecha, horaInicio, horaFin) {
            currentReservaId = reservaId;
            currentReservaData = eventData;
            
            // Formatear fecha legible
            const fechaObj = new Date(fecha);
            const fechaLegible = fechaObj.toLocaleDateString('es-ES', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            
            // Actualizar información en el modal
            document.getElementById('detailCliente').textContent = eventData.cliente_nombre;
            document.getElementById('detailEmail').textContent = eventData.cliente_email;
            document.getElementById('detailTelefono').textContent = eventData.cliente_telefono;
            document.getElementById('detailServicio').textContent = eventData.servicio_nombre;
            document.getElementById('detailFecha').textContent = fechaLegible;
            document.getElementById('detailHorario').textContent = `${horaInicio} - ${horaFin}`;
            document.getElementById('detailEstado').textContent = eventData.estado;
            document.getElementById('detailEstadoPago').textContent = eventData.estado_pago;
            
            // Mostrar notas si existen
            const notasContainer = document.getElementById('detailNotasContainer');
            const notasElement = document.getElementById('detailNotas');
            if (eventData.notas && eventData.notas.trim() !== '') {
                notasElement.textContent = eventData.notas;
                notasContainer.classList.remove('hidden');
            } else {
                notasContainer.classList.add('hidden');
            }
            
            // Mostrar modal
            const modal = document.getElementById('reservationDetailsModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        // Función para cerrar modal de detalles
        function closeDetailsModal() {
            const modal = document.getElementById('reservationDetailsModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            currentReservaId = null;
            currentReservaData = null;
        }

        // Función para editar reserva
        function editarReserva() {
            if (!currentReservaId) return;
            
            // Redirigir a la página de edición de reservas
            window.location.href = `reservas.php?editar=${currentReservaId}`;
        }

        // Función para eliminar reserva
        function eliminarReserva() {
            if (!currentReservaId) return;
            
            if (confirm('¿Estás seguro de que deseas eliminar esta reserva?\n\nEsta acción no se puede deshacer.')) {
                // Mostrar loading
                const btnEliminar = document.querySelector('#reservationDetailsModal button[onclick="eliminarReserva()"]');
                const originalText = btnEliminar.innerHTML;
                btnEliminar.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Eliminando...';
                btnEliminar.disabled = true;
                
                // Enviar solicitud de eliminación
                fetch(`api/eliminar_reserva.php?id=${currentReservaId}`, {
                    method: 'DELETE'
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        // Mostrar mensaje de éxito
                        alert('✅ Reserva eliminada exitosamente');
                        
                        // Recargar eventos del calendario
                        calendar.refetchEvents();
                        
                        // Cerrar modal
                        closeDetailsModal();
                    } else {
                        alert('❌ Error al eliminar la reserva: ' + result.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('❌ Error al eliminar la reserva');
                })
                .finally(() => {
                    // Restaurar botón
                    btnEliminar.innerHTML = originalText;
                    btnEliminar.disabled = false;
                });
            }
        }

        // Inicializar cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            inicializarCalendario();
            
            // Botón "Hoy"
            document.getElementById('todayBtn').addEventListener('click', function() {
                calendar.today();
            });
            
            // Botón "Nueva Reserva"
            document.getElementById('addReservationBtn').addEventListener('click', function() {
                const hoy = new Date();
                const fechaStr = hoy.toISOString().split('T')[0];
                const fechaLegible = hoy.toLocaleDateString('es-ES', { 
                    weekday: 'long', 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric' 
                });
                abrirModalReserva(fechaStr, fechaLegible);
            });
            
            // Formulario de reserva
            document.getElementById('reservationForm').addEventListener('submit', guardarReserva);
            
            // Actualizar estado del botón cuando cambien los campos
            document.getElementById('hora_inicio').addEventListener('change', actualizarEstadoBotonGuardar);
            document.getElementById('cliente_nombre').addEventListener('input', actualizarEstadoBotonGuardar);
            document.getElementById('cliente_email').addEventListener('input', actualizarEstadoBotonGuardar);
            document.getElementById('cliente_telefono').addEventListener('input', actualizarEstadoBotonGuardar);
            
            // Cerrar modales al hacer clic fuera
            document.getElementById('reservationModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal();
                }
            });
            
            document.getElementById('reservationDetailsModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeDetailsModal();
                }
            });
        });
    </script>

</body>
</html>

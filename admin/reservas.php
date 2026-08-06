<?php
// Incluir archivos necesarios
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

// Iniciar sesión
session_start();

// Filtros
$filtro_fecha = $_GET['fecha'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$filtro_servicio = $_GET['servicio'] ?? '';
$busqueda = $_GET['busqueda'] ?? '';

// Procesar cambio de estado
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    if ($_POST['accion'] === 'cambiar_estado') {
        try {
            $db = getDB();
            $reserva_id = sanitizar($_POST['reserva_id'] ?? '');
            $estado = sanitizar($_POST['estado'] ?? '');
            $estado_pago = sanitizar($_POST['estado_pago'] ?? '');
            
            $stmt = $db->prepare("UPDATE reservas SET estado = ?, estado_pago = ? WHERE id = ?");
            $stmt->execute([$estado, $estado_pago, $reserva_id]);
            
            $mensaje = 'Estado de la reserva actualizado exitosamente';
            registrarLog("Estado de reserva actualizado: $reserva_id", 'INFO');
        } catch (PDOException $e) {
            registrarLog("Error al actualizar estado: " . $e->getMessage(), 'ERROR');
            $mensaje = 'Error al actualizar el estado';
        }
    }
}

// Obtener reservas de la base de datos
try {
    $db = getDB();
    
    // Construir query con filtros
    $query = "
        SELECT r.id, r.servicio_id, r.nombre_cliente, r.correo, r.telefono,
               r.fecha, r.hora_inicio, r.hora_fin, r.estado, r.estado_pago, r.mensaje,
               r.notificacion_correo_enviada, r.notificacion_whatsapp_enviada, 
               r.evento_calendario_creado, r.fecha_reserva,
               s.nombre as servicio, s.duracion_minutos as duracion, s.precio
        FROM reservas r
        JOIN servicios s ON r.servicio_id = s.id
        WHERE 1=1
    ";
    $params = [];
    
    if (!empty($filtro_fecha)) {
        $query .= " AND r.fecha = ?";
        $params[] = $filtro_fecha;
    }
    
    if (!empty($filtro_estado)) {
        $query .= " AND r.estado = ?";
        $params[] = $filtro_estado;
    }
    
    if (!empty($filtro_servicio)) {
        $query .= " AND r.servicio_id = ?";
        $params[] = $filtro_servicio;
    }
    
    if (!empty($busqueda)) {
        $query .= " AND (r.nombre_cliente LIKE ? OR r.id LIKE ?)";
        $params[] = "%$busqueda%";
        $params[] = "%$busqueda%";
    }
    
    $query .= " ORDER BY r.fecha DESC, r.hora_inicio DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $reservas_filtradas = $stmt->fetchAll();
    
    // Obtener lista de servicios para el filtro
    $stmt = $db->query("SELECT id, nombre FROM servicios ORDER BY nombre");
    $servicios_lista = [];
    foreach ($stmt->fetchAll() as $servicio) {
        $servicios_lista[$servicio['id']] = $servicio['nombre'];
    }
    
} catch (PDOException $e) {
    registrarLog("Error al cargar reservas: " . $e->getMessage(), 'ERROR');
    $reservas_filtradas = [];
    $servicios_lista = [];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Reservas - Ink & Soul Studio Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        .modal {
            display: none;
        }
        .modal.active {
            display: flex;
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
                        <a href="reservas.php" class="sidebar-link active flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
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
                        <a href="calendario.php" class="sidebar-link flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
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
                <div class="px-8 py-4">
                    <h2 class="text-2xl font-bold text-gray-800">Gestión de Reservas</h2>
                    <p class="text-sm text-gray-600">Administra todas las reservas del estudio</p>
                </div>
            </header>

            <!-- Content -->
            <main class="p-8">
                
                <!-- Mensaje de éxito -->
                <?php if (!empty($mensaje)): ?>
                <div class="mb-6 p-4 rounded-lg bg-green-100 border-l-4 border-green-500 text-green-700">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-3"></i>
                        <p><?php echo htmlspecialchars($mensaje); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="bg-white rounded-xl shadow-md p-6 mb-6">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Buscar</label>
                            <input type="text" 
                                   name="busqueda" 
                                   value="<?php echo htmlspecialchars($busqueda); ?>"
                                   placeholder="Nombre o código..."
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Fecha</label>
                            <input type="date" 
                                   name="fecha" 
                                   value="<?php echo htmlspecialchars($filtro_fecha); ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Estado</label>
                            <select name="estado" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600">
                                <option value="">Todos</option>
                                <option value="pendiente" <?php echo $filtro_estado === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="confirmada" <?php echo $filtro_estado === 'confirmada' ? 'selected' : ''; ?>>Confirmada</option>
                                <option value="cancelada" <?php echo $filtro_estado === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Servicio</label>
                            <select name="servicio" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600">
                                <option value="">Todos</option>
                                <?php foreach ($servicios_lista as $id => $nombre): ?>
                                <option value="<?php echo $id; ?>" <?php echo $filtro_servicio == $id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($nombre); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-4 flex space-x-2">
                            <button type="submit" class="gradient-bg text-white px-6 py-2 rounded-lg font-semibold hover:shadow-lg transition">
                                <i class="fas fa-search mr-2"></i>
                                Filtrar
                            </button>
                            <a href="reservas.php" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-6 py-2 rounded-lg font-semibold transition">
                                <i class="fas fa-redo mr-2"></i>
                                Limpiar
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Reservations Table -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="gradient-bg text-white">
                                <tr>
                                    <th class="px-6 py-4 text-left text-sm font-semibold">Código</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold">Cliente</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold">Servicio</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold">Fecha y Hora</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold">Estado</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold">Pago</th>
                                    <th class="px-6 py-4 text-left text-sm font-semibold">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($reservas_filtradas)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                        <i class="fas fa-inbox text-4xl mb-3 block text-gray-300"></i>
                                        No se encontraron reservas
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($reservas_filtradas as $reserva): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4">
                                        <p class="font-mono text-sm text-gray-800"><?php echo htmlspecialchars($reserva['id']); ?></p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div>
                                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($reserva['nombre_cliente']); ?></p>
                                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($reserva['correo']); ?></p>
                                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($reserva['telefono']); ?></p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($reserva['servicio']); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo $reserva['duracion']; ?> min - $<?php echo number_format($reserva['precio'], 0, ',', '.'); ?></p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="text-sm text-gray-800"><?php echo date('d/m/Y', strtotime($reserva['fecha'])); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo $reserva['hora_inicio']; ?> - <?php echo $reserva['hora_fin']; ?></p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($reserva['estado'] === 'confirmada'): ?>
                                            <span class="px-3 py-1 text-xs font-semibold text-green-700 bg-green-100 rounded-full">
                                                <i class="fas fa-check-circle mr-1"></i>Confirmada
                                            </span>
                                        <?php elseif ($reserva['estado'] === 'cancelada'): ?>
                                            <span class="px-3 py-1 text-xs font-semibold text-red-700 bg-red-100 rounded-full">
                                                <i class="fas fa-times-circle mr-1"></i>Cancelada
                                            </span>
                                        <?php else: ?>
                                            <span class="px-3 py-1 text-xs font-semibold text-yellow-700 bg-yellow-100 rounded-full">
                                                <i class="fas fa-clock mr-1"></i>Pendiente
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($reserva['estado_pago'] === 'pagado'): ?>
                                            <span class="px-3 py-1 text-xs font-semibold text-blue-700 bg-blue-100 rounded-full">
                                                <i class="fas fa-check-circle mr-1"></i>Pagado
                                            </span>
                                        <?php else: ?>
                                            <span class="px-3 py-1 text-xs font-semibold text-orange-700 bg-orange-100 rounded-full">
                                                <i class="fas fa-hourglass-half mr-1"></i>Pendiente
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <button onclick='verDetalles(<?php echo json_encode($reserva); ?>)' 
                                                class="text-purple-600 hover:text-purple-700 mr-3">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button onclick='cambiarEstado(<?php echo json_encode($reserva); ?>)' 
                                                class="text-blue-600 hover:text-blue-700">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>

        </div>

    </div>

    <!-- Modal Detalles -->
    <div id="modalDetalles" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="gradient-bg p-6 text-white">
                <div class="flex items-center justify-between">
                    <h3 class="text-2xl font-bold">Detalles de la Reserva</h3>
                    <button onclick="cerrarModal('modalDetalles')" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            
            <div id="contenidoDetalles" class="p-6">
                <!-- Se llenará dinámicamente con JavaScript -->
            </div>
        </div>
    </div>

    <!-- Modal Cambiar Estado -->
    <div id="modalEstado" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4">
            <div class="gradient-bg p-6 text-white">
                <div class="flex items-center justify-between">
                    <h3 class="text-2xl font-bold">Cambiar Estado</h3>
                    <button onclick="cerrarModal('modalEstado')" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" class="p-6">
                <input type="hidden" name="accion" value="cambiar_estado">
                <input type="hidden" name="reserva_id" id="estadoReservaId">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Estado de la Reserva</label>
                        <select name="estado" id="estadoReserva" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600">
                            <option value="pendiente">Pendiente</option>
                            <option value="confirmada">Confirmada</option>
                            <option value="cancelada">Cancelada</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Estado del Pago</label>
                        <select name="estado_pago" id="estadoPago" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600">
                            <option value="pendiente">Pendiente</option>
                            <option value="pagado">Pagado</option>
                            <option value="fallido">Fallido</option>
                        </select>
                    </div>
                </div>

                <div class="flex space-x-4 mt-6">
                    <button type="button" 
                            onclick="cerrarModal('modalEstado')" 
                            class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-3 px-6 rounded-lg transition">
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="flex-1 gradient-bg text-white font-semibold py-3 px-6 rounded-lg hover:shadow-lg transition">
                        <i class="fas fa-save mr-2"></i>
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function verDetalles(reserva) {
            const modal = document.getElementById('modalDetalles');
            const contenido = document.getElementById('contenidoDetalles');
            
            const fecha = new Date(reserva.fecha + 'T00:00:00');
            const dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
            const meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
            const fechaLegible = dias[fecha.getDay()] + ', ' + fecha.getDate() + ' de ' + meses[fecha.getMonth()] + ' de ' + fecha.getFullYear();
            
            contenido.innerHTML = `
                <div class="space-y-6">
                    <div class="bg-purple-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-600 mb-1">Código de Reserva</p>
                        <p class="text-xl font-bold text-gray-800">${reserva.id}</p>
                    </div>
                    
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-user text-purple-600 mr-2"></i>
                            Información del Cliente
                        </h4>
                        <div class="space-y-2 pl-7">
                            <p class="text-gray-700"><strong>Nombre:</strong> ${reserva.nombre_cliente}</p>
                            <p class="text-gray-700"><strong>Email:</strong> ${reserva.correo}</p>
                            <p class="text-gray-700"><strong>Teléfono:</strong> ${reserva.telefono}</p>
                        </div>
                    </div>
                    
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-paint-brush text-purple-600 mr-2"></i>
                            Servicio
                        </h4>
                        <div class="space-y-2 pl-7">
                            <p class="text-gray-700"><strong>Servicio:</strong> ${reserva.servicio}</p>
                            <p class="text-gray-700"><strong>Duración:</strong> ${reserva.duracion} minutos</p>
                            <p class="text-gray-700"><strong>Precio:</strong> $${reserva.precio.toLocaleString('es-CO')}</p>
                        </div>
                    </div>
                    
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-calendar-alt text-purple-600 mr-2"></i>
                            Fecha y Hora
                        </h4>
                        <div class="space-y-2 pl-7">
                            <p class="text-gray-700"><strong>Fecha:</strong> ${fechaLegible}</p>
                            <p class="text-gray-700"><strong>Hora:</strong> ${reserva.hora_inicio} - ${reserva.hora_fin}</p>
                        </div>
                    </div>
                    
                    ${reserva.mensaje ? `
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-sticky-note text-purple-600 mr-2"></i>
                            Mensaje
                        </h4>
                        <p class="text-gray-700 pl-7">${reserva.mensaje}</p>
                    </div>
                    ` : ''}
                    
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-info-circle text-purple-600 mr-2"></i>
                            Estado
                        </h4>
                        <div class="space-y-2 pl-7">
                            <p class="text-gray-700"><strong>Estado de Reserva:</strong> 
                                <span class="px-3 py-1 text-xs font-semibold rounded-full ${
                                    reserva.estado === 'confirmada' ? 'bg-green-100 text-green-700' : 
                                    reserva.estado === 'cancelada' ? 'bg-red-100 text-red-700' : 
                                    'bg-yellow-100 text-yellow-700'
                                }">${reserva.estado.charAt(0).toUpperCase() + reserva.estado.slice(1)}</span>
                            </p>
                            <p class="text-gray-700"><strong>Estado de Pago:</strong> 
                                <span class="px-3 py-1 text-xs font-semibold rounded-full ${
                                    reserva.estado_pago === 'pagado' ? 'bg-blue-100 text-blue-700' : 
                                    'bg-orange-100 text-orange-700'
                                }">${reserva.estado_pago.charAt(0).toUpperCase() + reserva.estado_pago.slice(1)}</span>
                            </p>
                        </div>
                    </div>
                </div>
            `;
            
            modal.classList.add('active');
        }

        function cambiarEstado(reserva) {
            const modal = document.getElementById('modalEstado');
            document.getElementById('estadoReservaId').value = reserva.id;
            document.getElementById('estadoReserva').value = reserva.estado;
            document.getElementById('estadoPago').value = reserva.estado_pago;
            modal.classList.add('active');
        }

        function cerrarModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Cerrar modales al hacer clic fuera
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    cerrarModal(this.id);
                }
            });
        });
    </script>

</body>
</html>

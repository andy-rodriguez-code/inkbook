<?php
// Incluir archivos necesarios
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

// Iniciar sesión
session_start();

// En producción, aquí iría la verificación de autenticación

try {
    $db = getDB();
    
    // Estadísticas de reservas
    $hoy = date('Y-m-d');
    $inicio_semana = date('Y-m-d', strtotime('monday this week'));
    $inicio_mes = date('Y-m-01');
    
    // Reservas de hoy
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM reservas WHERE fecha = ? AND estado != 'cancelada'");
    $stmt->execute([$hoy]);
    $reservas_hoy = $stmt->fetch()['total'];
    
    // Reservas de la semana
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM reservas WHERE fecha >= ? AND estado != 'cancelada'");
    $stmt->execute([$inicio_semana]);
    $reservas_semana = $stmt->fetch()['total'];
    
    // Reservas del mes
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM reservas WHERE fecha >= ? AND estado != 'cancelada'");
    $stmt->execute([$inicio_mes]);
    $reservas_mes = $stmt->fetch()['total'];
    
    // Ingresos del mes (solo reservas pagadas)
    $stmt = $db->prepare("
        SELECT SUM(s.precio) as total 
        FROM reservas r 
        JOIN servicios s ON r.servicio_id = s.id 
        WHERE r.fecha >= ? AND r.estado_pago = 'pagado'
    ");
    $stmt->execute([$inicio_mes]);
    $ingresos_mes = $stmt->fetch()['total'] ?? 0;
    
    // Servicios activos
    $stmt = $db->query("SELECT COUNT(*) as total FROM servicios WHERE activo = 1");
    $servicios_activos = $stmt->fetch()['total'];
    
    // Reservas pendientes
    $stmt = $db->query("SELECT COUNT(*) as total FROM reservas WHERE estado = 'pendiente'");
    $reservas_pendientes = $stmt->fetch()['total'];
    
    $estadisticas = [
        'reservas_hoy' => $reservas_hoy,
        'reservas_semana' => $reservas_semana,
        'reservas_mes' => $reservas_mes,
        'ingresos_mes' => $ingresos_mes,
        'servicios_activos' => $servicios_activos,
        'reservas_pendientes' => $reservas_pendientes
    ];
    
    // Reservas recientes (últimas 5)
    $stmt = $db->query("
        SELECT r.id, r.cliente_nombre, s.nombre as servicio, r.fecha, r.hora_inicio, r.estado, r.estado_pago
        FROM reservas r
        JOIN servicios s ON r.servicio_id = s.id
        ORDER BY r.created_at DESC
        LIMIT 5
    ");
    $reservas_recientes = $stmt->fetchAll();
    
    // Servicios más populares
    $stmt = $db->query("
        SELECT s.nombre, COUNT(r.id) as cantidad
        FROM servicios s
        LEFT JOIN reservas r ON s.id = r.servicio_id AND r.estado != 'cancelada'
        GROUP BY s.id, s.nombre
        ORDER BY cantidad DESC
        LIMIT 5
    ");
    $servicios_pop = $stmt->fetchAll();
    
    // Calcular porcentajes
    $total_reservas = array_sum(array_column($servicios_pop, 'cantidad'));
    $servicios_populares = [];
    foreach ($servicios_pop as $servicio) {
        $porcentaje = $total_reservas > 0 ? round(($servicio['cantidad'] / $total_reservas) * 100) : 0;
        $servicios_populares[] = [
            'nombre' => $servicio['nombre'],
            'cantidad' => $servicio['cantidad'],
            'porcentaje' => $porcentaje
        ];
    }
    
} catch (PDOException $e) {
    registrarLog("Error en dashboard: " . $e->getMessage(), 'ERROR');
    $estadisticas = [
        'reservas_hoy' => 0,
        'reservas_semana' => 0,
        'reservas_mes' => 0,
        'ingresos_mes' => 0,
        'servicios_activos' => 0,
        'reservas_pendientes' => 0
    ];
    $reservas_recientes = [];
    $servicios_populares = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Ink & Soul Studio Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .stat-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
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
                        <a href="dashboard.php" class="sidebar-link active flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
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
                <div class="px-8 py-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Dashboard</h2>
                        <p class="text-sm text-gray-600">Bienvenido al panel de administración</p>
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

            <!-- Dashboard Content -->
            <main class="p-8">
                
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    
                    <!-- Card 1 -->
                    <div class="stat-card bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-calendar-day text-2xl text-blue-600"></i>
                            </div>
                            <span class="text-sm font-semibold text-green-600 bg-green-100 px-3 py-1 rounded-full">
                                Hoy
                            </span>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-1"><?php echo $estadisticas['reservas_hoy']; ?></h3>
                        <p class="text-gray-600 text-sm">Reservas de Hoy</p>
                    </div>

                    <!-- Card 2 -->
                    <div class="stat-card bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-calendar-week text-2xl text-purple-600"></i>
                            </div>
                            <span class="text-sm font-semibold text-purple-600 bg-purple-100 px-3 py-1 rounded-full">
                                Semana
                            </span>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-1"><?php echo $estadisticas['reservas_semana']; ?></h3>
                        <p class="text-gray-600 text-sm">Reservas esta Semana</p>
                    </div>

                    <!-- Card 3 -->
                    <div class="stat-card bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-calendar-alt text-2xl text-green-600"></i>
                            </div>
                            <span class="text-sm font-semibold text-green-600 bg-green-100 px-3 py-1 rounded-full">
                                Mes
                            </span>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-1"><?php echo $estadisticas['reservas_mes']; ?></h3>
                        <p class="text-gray-600 text-sm">Reservas este Mes</p>
                    </div>

                    <!-- Card 4 -->
                    <div class="stat-card bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-dollar-sign text-2xl text-yellow-600"></i>
                            </div>
                            <span class="text-sm font-semibold text-yellow-600 bg-yellow-100 px-3 py-1 rounded-full">
                                Ingresos
                            </span>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-1">$<?php echo number_format($estadisticas['ingresos_mes'] / 1000000, 1); ?>M</h3>
                        <p class="text-gray-600 text-sm">Ingresos del Mes</p>
                    </div>

                    <!-- Card 5 -->
                    <div class="stat-card bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-paint-brush text-2xl text-indigo-600"></i>
                            </div>
                            <span class="text-sm font-semibold text-indigo-600 bg-indigo-100 px-3 py-1 rounded-full">
                                Activos
                            </span>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-1"><?php echo $estadisticas['servicios_activos']; ?></h3>
                        <p class="text-gray-600 text-sm">Servicios Activos</p>
                    </div>

                    <!-- Card 6 -->
                    <div class="stat-card bg-white rounded-xl shadow-md p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-hourglass-half text-2xl text-orange-600"></i>
                            </div>
                            <span class="text-sm font-semibold text-orange-600 bg-orange-100 px-3 py-1 rounded-full">
                                Pendientes
                            </span>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-1"><?php echo $estadisticas['reservas_pendientes']; ?></h3>
                        <p class="text-gray-600 text-sm">Reservas Pendientes</p>
                    </div>

                </div>

                <!-- Two Column Layout -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <!-- Recent Bookings -->
                    <div class="lg:col-span-2 bg-white rounded-xl shadow-md overflow-hidden">
                        <div class="p-6 border-b bg-gradient-to-r from-purple-50 to-white">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                                    <i class="fas fa-calendar-check text-purple-600 mr-2"></i>
                                    Reservas Recientes
                                </h3>
                                <a href="reservas.php" class="text-purple-600 hover:text-purple-700 text-sm font-semibold">
                                    Ver todas <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Cliente</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Servicio</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Fecha</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Estado</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Pago</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($reservas_recientes as $reserva): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4">
                                            <div>
                                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($reserva['cliente_nombre']); ?></p>
                                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($reserva['id']); ?></p>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700"><?php echo htmlspecialchars($reserva['servicio']); ?></td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm">
                                                <p class="text-gray-800"><?php echo date('d/m/Y', strtotime($reserva['fecha'])); ?></p>
                                                <p class="text-gray-500"><?php echo $reserva['hora_inicio']; ?></p>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($reserva['estado'] === 'confirmada'): ?>
                                                <span class="px-3 py-1 text-xs font-semibold text-green-700 bg-green-100 rounded-full">
                                                    Confirmada
                                                </span>
                                            <?php else: ?>
                                                <span class="px-3 py-1 text-xs font-semibold text-yellow-700 bg-yellow-100 rounded-full">
                                                    Pendiente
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
                                                    <i class="fas fa-clock mr-1"></i>Pendiente
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Popular Services -->
                    <div class="bg-white rounded-xl shadow-md overflow-hidden">
                        <div class="p-6 border-b bg-gradient-to-r from-purple-50 to-white">
                            <h3 class="text-xl font-bold text-gray-800 flex items-center">
                                <i class="fas fa-star text-purple-600 mr-2"></i>
                                Servicios Populares
                            </h3>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <?php foreach ($servicios_populares as $servicio): ?>
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-sm font-semibold text-gray-700"><?php echo htmlspecialchars($servicio['nombre']); ?></span>
                                        <span class="text-sm font-bold text-purple-600"><?php echo $servicio['cantidad']; ?></span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-gradient-to-r from-purple-600 to-purple-400 h-2 rounded-full" 
                                             style="width: <?php echo $servicio['porcentaje']; ?>%"></div>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1"><?php echo $servicio['porcentaje']; ?>% del total</p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                </div>

            </main>

        </div>

    </div>

</body>
</html>

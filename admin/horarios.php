<?php
// Incluir archivos necesarios
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

// Iniciar sesión
session_start();

// Procesar actualización de horarios
$mensaje = '';
$tipo_mensaje = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar_horarios') {
    try {
        $db = getDB();

        // Actualizar solo los registros existentes (IDs 1-7)
        for ($id_horario = 1; $id_horario <= 7; $id_horario++) {
            $activo = isset($_POST['activo'][$id_horario]) ? 1 : 0;
            $apertura = $_POST['apertura'][$id_horario] ?? '10:00';
            $cierre = $_POST['cierre'][$id_horario] ?? '18:00';

            if (strlen($apertura) == 5) $apertura .= ':00';
            if (strlen($cierre) == 5) $cierre .= ':00';

            $stmt = $db->prepare("UPDATE horarios SET hora_apertura = ?, hora_cierre = ?, activo = ? WHERE id = ?");
            $stmt->execute([$apertura, $cierre, $activo, $id_horario]);
        }

        $mensaje = '✅ Horarios actualizados correctamente.';
        $tipo_mensaje = 'success';
        registrarLog("Horarios actualizados", 'INFO');
    } catch (PDOException $e) {
        registrarLog("Error PDO al actualizar horarios: " . $e->getMessage(), 'ERROR');
        $mensaje = '❌ Error al actualizar los horarios: ' . $e->getMessage();
        $tipo_mensaje = 'error';
    }
}

// ===========================================
// CARGAR HORARIOS EXISTENTES
// ===========================================
$dias_nombres = [
    1 => 'Lunes',
    2 => 'Martes',
    3 => 'Miércoles',
    4 => 'Jueves',
    5 => 'Viernes',
    6 => 'Sábado',
    7 => 'Domingo'
];

// Inicializar horarios con valores por defecto para todos los días
$horarios = [];
for ($id = 1; $id <= 7; $id++) {
    $horarios[$id] = [
        'dia' => $dias_nombres[$id],
        'activo' => false,
        'apertura' => '10:00',
        'cierre' => '18:00'
    ];
}

// Cargar datos de la base de datos si existen
try {
    $db = getDB();
    $stmt = $db->query("SELECT id, dia_semana, hora_apertura, hora_cierre, activo FROM horarios WHERE id BETWEEN 1 AND 7 ORDER BY id ASC");
    $horarios_db = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Crear un mapeo inverso de nombres de días a números
    $dias_inverso = array_flip($dias_nombres);

    // Actualizar con datos de la base de datos
    foreach ($horarios_db as $horario) {
        if (isset($horarios[$horario['id']])) {
            // Si dia_semana es un número, usarlo directamente
            // Si es un string, buscar el número correspondiente
            $dia_numero = is_numeric($horario['dia_semana']) 
                ? (int)$horario['dia_semana'] 
                : ($dias_inverso[$horario['dia_semana']] ?? 1);
            
            $horarios[$horario['id']] = [
                'dia' => $dias_nombres[$dia_numero],
                'activo' => (bool)$horario['activo'],
                'apertura' => substr($horario['hora_apertura'], 0, 5),
                'cierre' => substr($horario['hora_cierre'], 0, 5)
            ];
        }
    }
} catch (PDOException $e) {
    registrarLog("Error al cargar horarios: " . $e->getMessage(), 'ERROR');
    $mensaje = 'Error al cargar horarios: ' . $e->getMessage();
    $tipo_mensaje = 'error';
    // Los valores por defecto ya están establecidos
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración de Horarios - Ink & Soul Studio Admin</title>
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
                        <a href="horarios.php" class="sidebar-link active flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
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
                    <h2 class="text-2xl font-bold text-gray-800">Configuración de Horarios</h2>
                    <p class="text-sm text-gray-600">Define los horarios de atención del estudio</p>
                </div>
            </header>

            <!-- Content -->
            <main class="p-8">
                <!-- Mensaje -->
                <?php if (!empty($mensaje)): ?>
                <div class="mb-6 p-4 rounded-lg <?php echo $tipo_mensaje === 'success' ? 'bg-green-100 border-l-4 border-green-500 text-green-700' : 'bg-red-100 border-l-4 border-red-500 text-red-700'; ?>">
                    <div class="flex items-center">
                        <i class="fas <?php echo $tipo_mensaje === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-3"></i>
                        <p><?php echo htmlspecialchars($mensaje); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Info Card -->
                <div class="bg-blue-50 border-l-4 border-blue-500 p-6 rounded-lg mb-6">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-500 text-2xl mr-4 mt-1"></i>
                        <div>
                            <h4 class="font-bold text-blue-900 mb-2">Información Importante</h4>
                            <ul class="text-blue-800 text-sm space-y-1">
                                <li><i class="fas fa-check mr-2"></i>Los horarios configurados afectan la disponibilidad de reservas en el sitio web</li>
                                <li><i class="fas fa-check mr-2"></i>Los días desactivados no permitirán reservas</li>
                                <li><i class="fas fa-check mr-2"></i>Los cambios se aplican inmediatamente</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Schedule Form -->
                <form method="POST" class="bg-white rounded-xl shadow-md overflow-hidden">
                    <input type="hidden" name="accion" value="actualizar_horarios">
                    <div class="gradient-bg p-6 text-white">
                        <h3 class="text-xl font-bold flex items-center">
                            <i class="fas fa-calendar-week mr-2"></i> Horarios Semanales
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <?php foreach ($horarios as $dia_num => $horario): ?>
                            <div class="border border-gray-200 rounded-lg p-6 hover:border-purple-300 transition">
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
                                    <!-- Día de la semana -->
                                    <div class="flex items-center space-x-4">
                                        <div class="flex items-center">
                                            <input type="checkbox" id="activo_<?php echo $dia_num; ?>" name="activo[<?php echo $dia_num; ?>]" <?php echo $horario['activo'] ? 'checked' : ''; ?> onchange="toggleDia(<?php echo $dia_num; ?>)" class="w-5 h-5 text-purple-600 rounded focus:ring-purple-500">
                                        </div>
                                        <label for="activo_<?php echo $dia_num; ?>" class="font-bold text-gray-800 text-lg cursor-pointer">
                                            <?php echo $horario['dia']; ?>
                                        </label>
                                    </div>
                                    <!-- Hora de apertura -->
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-door-open text-green-600 mr-1"></i> Apertura
                                        </label>
                                        <input type="time" id="apertura_<?php echo $dia_num; ?>" name="apertura[<?php echo $dia_num; ?>]" value="<?php echo $horario['apertura']; ?>" <?php echo !$horario['activo'] ? 'disabled' : ''; ?> class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600 disabled:bg-gray-100 disabled:text-gray-400">
                                    </div>
                                    <!-- Hora de cierre -->
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-door-closed text-red-600 mr-1"></i> Cierre
                                        </label>
                                        <input type="time" id="cierre_<?php echo $dia_num; ?>" name="cierre[<?php echo $dia_num; ?>]" value="<?php echo $horario['cierre']; ?>" <?php echo !$horario['activo'] ? 'disabled' : ''; ?> class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600 disabled:bg-gray-100 disabled:text-gray-400">
                                    </div>
                                    <!-- Estado -->
                                    <div class="text-center">
                                        <?php if ($horario['activo']): ?>
                                        <span class="inline-block px-4 py-2 text-sm font-semibold text-green-700 bg-green-100 rounded-full">
                                            <i class="fas fa-check-circle mr-1"></i>Abierto
                                        </span>
                                        <?php else: ?>
                                        <span class="inline-block px-4 py-2 text-sm font-semibold text-red-700 bg-red-100 rounded-full">
                                            <i class="fas fa-times-circle mr-1"></i>Cerrado
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <!-- Submit Button -->
                        <div class="mt-8 flex justify-end space-x-4">
                            <button type="button" onclick="resetearHorarios()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-3 px-8 rounded-lg transition">
                                <i class="fas fa-undo mr-2"></i> Restablecer
                            </button>
                            <button type="submit" class="gradient-bg text-white font-semibold py-3 px-8 rounded-lg hover:shadow-lg transition">
                                <i class="fas fa-save mr-2"></i> Guardar Cambios
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Preview Card -->
                <div class="mt-8 bg-white rounded-xl shadow-md overflow-hidden">
                    <div class="bg-gradient-to-r from-purple-50 to-white p-6 border-b">
                        <h3 class="text-xl font-bold text-gray-800 flex items-center">
                            <i class="fas fa-eye text-purple-600 mr-2"></i> Vista Previa del Horario
                        </h3>
                        <p class="text-sm text-gray-600 mt-1">Así verán los clientes tu horario de atención</p>
                    </div>
                    <div class="p-6">
                        <!-- Estado Actual en Tiempo Real -->
                        <?php
                        $hora_actual = date('H:i');
                        $dia_actual_php = date('w'); // 0=Dom, 1=Lun, ..., 6=Sab
                        $dia_actual_db = ($dia_actual_php == 0) ? 7 : $dia_actual_php; // Mapeo a 1-7
                        $horario_hoy = isset($horarios[$dia_actual_db]) ? $horarios[$dia_actual_db] : null;
                        $esta_abierto = false;
                        if ($horario_hoy && $horario_hoy['activo']) {
                            $esta_abierto = ($hora_actual >= $horario_hoy['apertura'] && $hora_actual < $horario_hoy['cierre']);
                        }
                        ?>
                        <div class="mb-6 p-6 rounded-xl <?php echo $esta_abierto ? 'bg-green-100 border-2 border-green-500' : 'bg-red-100 border-2 border-red-500'; ?>">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-xl font-bold <?php echo $esta_abierto ? 'text-green-800' : 'text-red-800'; ?>">
                                        Estado Actual: <?php echo $esta_abierto ? 'ABIERTO' : 'CERRADO'; ?>
                                    </h4>
                                    <p class="text-sm <?php echo $esta_abierto ? 'text-green-700' : 'text-red-700'; ?> mt-1">
                                        <?php echo $horario_hoy ? $horario_hoy['dia'] : 'Día actual'; ?>, <?php echo date('d/m/Y H:i'); ?>
                                    </p>
                                    <?php if ($horario_hoy && $horario_hoy['activo']): ?>
                                    <p class="text-sm <?php echo $esta_abierto ? 'text-green-600' : 'text-red-600'; ?> mt-1">
                                        Horario: <?php echo $horario_hoy['apertura']; ?> - <?php echo $horario_hoy['cierre']; ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                                <div class="text-5xl">
                                    <?php if ($esta_abierto): ?>
                                    <i class="fas fa-door-open text-green-600"></i>
                                    <?php else: ?>
                                    <i class="fas fa-door-closed text-red-600"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php foreach ($horarios as $dia_num => $horario):
                                $es_hoy = ($dia_num == $dia_actual_db);
                            ?>
                            <div class="p-4 rounded-lg <?php echo $horario['activo'] ? 'bg-green-50 border-2 border-green-200' : 'bg-gray-50 border-2 border-gray-200'; ?> <?php echo $es_hoy ? 'ring-2 ring-purple-500' : ''; ?>">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-bold text-gray-800">
                                        <?php echo $horario['dia']; ?>
                                        <?php if ($es_hoy): ?>
                                        <span class="text-xs bg-purple-600 text-white px-2 py-1 rounded-full ml-2">HOY</span>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($horario['activo']): ?>
                                    <i class="fas fa-check-circle text-green-600"></i>
                                    <?php else: ?>
                                    <i class="fas fa-times-circle text-red-600"></i>
                                    <?php endif; ?>
                                </div>
                                <?php if ($horario['activo']): ?>
                                <p class="text-sm text-gray-700">
                                    <i class="fas fa-clock mr-1 text-purple-600"></i>
                                    <?php echo $horario['apertura']; ?> - <?php echo $horario['cierre']; ?>
                                </p>
                                <?php else: ?>
                                <p class="text-sm text-red-600 font-semibold">Cerrado</p>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script>
        function toggleDia(id) {
            const checkbox = document.getElementById('activo_' + id);
            document.getElementById('apertura_' + id).disabled = !checkbox.checked;
            document.getElementById('cierre_' + id).disabled = !checkbox.checked;
        }

        function resetearHorarios() {
            if (confirm('¿Estás seguro de que quieres restablecer los horarios a los valores predeterminados?')) {
                location.reload();
            }
        }

        // Validación de horarios
        document.querySelector('form').addEventListener('submit', function(e) {
            let valido = true;
            <?php foreach ($horarios as $dia_num => $horario): ?>
            const activo_<?php echo $dia_num; ?> = document.getElementById('activo_<?php echo $dia_num; ?>').checked;
            if (activo_<?php echo $dia_num; ?>) {
                const apertura_<?php echo $dia_num; ?> = document.getElementById('apertura_<?php echo $dia_num; ?>').value;
                const cierre_<?php echo $dia_num; ?> = document.getElementById('cierre_<?php echo $dia_num; ?>').value;
                if (!apertura_<?php echo $dia_num; ?> || !cierre_<?php echo $dia_num; ?>) {
                    alert('Por favor completa los horarios de <?php echo $horario['dia']; ?>');
                    valido = false;
                    e.preventDefault();
                    return;
                }
                if (apertura_<?php echo $dia_num; ?> >= cierre_<?php echo $dia_num; ?>) {
                    alert('La hora de cierre debe ser posterior a la hora de apertura en <?php echo $horario['dia']; ?>');
                    valido = false;
                    e.preventDefault();
                    return;
                }
            }
            <?php endforeach; ?>
        });
    </script>
</body>
</html>

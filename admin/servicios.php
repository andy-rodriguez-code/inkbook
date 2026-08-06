<?php
// Incluir archivos necesarios
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

// Iniciar sesión
session_start();

// Procesar acciones (crear, editar, eliminar, activar/desactivar)
$mensaje = '';
$tipo_mensaje = '';

// Crear carpeta img si no existe
$img_dir = __DIR__ . '/../img';
if (!is_dir($img_dir)) {
    mkdir($img_dir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    try {
        $db = getDB();
        
        if ($accion === 'crear' || $accion === 'editar') {
            // Validar datos
            $nombre = sanitizar($_POST['nombre'] ?? '');
            $descripcion = sanitizar($_POST['descripcion'] ?? '');
            $duracion = intval($_POST['duracion'] ?? 0);
            $precio = floatval($_POST['precio'] ?? 0);
            $link_pago = sanitizar($_POST['link_pago'] ?? '');
            
            if (empty($nombre) || $duracion <= 0 || $precio <= 0) {
                $mensaje = 'Por favor completa todos los campos requeridos correctamente';
                $tipo_mensaje = 'error';
            } else {
                // Procesar imagen
                $imagen_nombre = null;
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    $archivo = $_FILES['imagen'];
                    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
                    $extensiones_permitidas = ['png', 'jpg', 'jpeg', 'webp'];
                    
                    if (in_array($extension, $extensiones_permitidas)) {
                        if ($archivo['size'] <= 5 * 1024 * 1024) { // 5MB máximo
                            if ($accion === 'crear') {
                                // Obtener el próximo ID para el nombre de archivo
                                $stmt = $db->query("SELECT MAX(id) as max_id FROM servicios");
                                $result = $stmt->fetch();
                                $nuevo_id = ($result['max_id'] ?? 0) + 1;
                                $imagen_nombre = "img-$nuevo_id.$extension";
                            } else {
                                $servicio_id = intval($_POST['servicio_id'] ?? 0);
                                $imagen_nombre = "img-$servicio_id.$extension";
                            }
                            
                            $ruta_destino = $img_dir . '/' . $imagen_nombre;
                            if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                                registrarLog("Imagen subida: $imagen_nombre", 'INFO');
                            } else {
                                $imagen_nombre = null;
                                $mensaje = 'Error al subir la imagen';
                                $tipo_mensaje = 'error';
                            }
                        } else {
                            $mensaje = 'La imagen es demasiado grande (máximo 5MB)';
                            $tipo_mensaje = 'error';
                        }
                    } else {
                        $mensaje = 'Formato de imagen no permitido. Use PNG, JPG o WEBP';
                        $tipo_mensaje = 'error';
                    }
                }
                
                if (empty($mensaje)) {
                    if ($accion === 'crear') {
                        $stmt = $db->prepare("
                            INSERT INTO servicios (nombre, descripcion, duracion_minutos, precio, link_pago, imagen, activo)
                            VALUES (?, ?, ?, ?, ?, ?, 1)
                        ");
                        $stmt->execute([$nombre, $descripcion, $duracion, $precio, $link_pago, $imagen_nombre]);
                        $mensaje = 'Servicio creado exitosamente';
                        $tipo_mensaje = 'success';
                        registrarLog("Servicio creado: $nombre", 'INFO');
                    } else {
                        $servicio_id = intval($_POST['servicio_id'] ?? 0);
                        
                        // Si hay nueva imagen, actualizar el campo imagen
                        if ($imagen_nombre) {
                            $stmt = $db->prepare("
                                UPDATE servicios 
                                SET nombre = ?, descripcion = ?, duracion_minutos = ?, precio = ?, link_pago = ?, imagen = ?
                                WHERE id = ?
                            ");
                            $stmt->execute([$nombre, $descripcion, $duracion, $precio, $link_pago, $imagen_nombre, $servicio_id]);
                        } else {
                            $stmt = $db->prepare("
                                UPDATE servicios 
                                SET nombre = ?, descripcion = ?, duracion_minutos = ?, precio = ?, link_pago = ?
                                WHERE id = ?
                            ");
                            $stmt->execute([$nombre, $descripcion, $duracion, $precio, $link_pago, $servicio_id]);
                        }
                        $mensaje = 'Servicio actualizado exitosamente';
                        $tipo_mensaje = 'success';
                        registrarLog("Servicio actualizado: $nombre (ID: $servicio_id)", 'INFO');
                    }
                }
            }
        } elseif ($accion === 'toggle_estado') {
            $servicio_id = intval($_POST['servicio_id'] ?? 0);
            $stmt = $db->prepare("UPDATE servicios SET activo = NOT activo WHERE id = ?");
            $stmt->execute([$servicio_id]);
            $mensaje = 'Estado del servicio actualizado';
            $tipo_mensaje = 'success';
            registrarLog("Estado de servicio cambiado (ID: $servicio_id)", 'INFO');
        } elseif ($accion === 'eliminar') {
            $servicio_id = intval($_POST['servicio_id'] ?? 0);
            $stmt = $db->prepare("DELETE FROM servicios WHERE id = ?");
            $stmt->execute([$servicio_id]);
            $mensaje = 'Servicio eliminado exitosamente';
            $tipo_mensaje = 'success';
            registrarLog("Servicio eliminado (ID: $servicio_id)", 'INFO');
        }
    } catch (PDOException $e) {
        registrarLog("Error en servicios: " . $e->getMessage(), 'ERROR');
        $mensaje = 'Error al procesar la solicitud';
        $tipo_mensaje = 'error';
    }
}

    // Obtener servicios de la base de datos
    try {
        $db = getDB();
        $stmt = $db->query("
            SELECT s.id, s.nombre, s.descripcion, s.precio, s.duracion_minutos as duracion, 
                   s.categoria, s.link_pago, s.imagen, s.activo, s.fecha_creacion as created_at,
                   COUNT(r.id) as reservas_totales
            FROM servicios s
            LEFT JOIN reservas r ON s.id = r.servicio_id AND r.estado != 'cancelada'
            GROUP BY s.id, s.nombre, s.descripcion, s.precio, s.duracion_minutos, s.categoria, s.link_pago, s.imagen, s.activo, s.fecha_creacion
            ORDER BY s.id ASC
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

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Servicios - Ink & Soul Studio Admin</title>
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
<body class="bg-[#17171B]">
    
    <div class="flex h-screen overflow-hidden">
        
        <!-- Sidebar -->
        <aside class="w-64 bg-white shadow-lg flex-shrink-0">
            <div class="bg-[#0B0B0D] p-6 text-white">
                <div class="flex items-center space-x-3">
                    <img src="../img/Tattoo-Favicons.png" alt="Logo Ink & Soul Studio" class="h-8 w-8">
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
                        <a href="servicios.php" class="sidebar-link active flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-700">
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
                        <h2 class="text-2xl font-bold text-gray-800">Gestión de Servicios</h2>
                        <p class="text-sm text-gray-600">Administra los servicios ofrecidos en el estudio</p>
                    </div>
                    <button onclick="abrirModal('crear')" class="gradient-bg text-white px-6 py-3 rounded-lg font-semibold hover:shadow-lg transition">
                        <i class="fas fa-plus mr-2"></i>
                        Nuevo Servicio
                    </button>
                </div>
            </header>

            <!-- Content -->
            <main class="p-8">
                
                <!-- Mensaje de éxito/error -->
                <?php if (!empty($mensaje)): ?>
                <div class="mb-6 p-4 rounded-lg <?php echo $tipo_mensaje === 'success' ? 'bg-green-100 border-l-4 border-green-500 text-green-700' : 'bg-red-100 border-l-4 border-red-500 text-red-700'; ?>">
                    <div class="flex items-center">
                        <i class="fas <?php echo $tipo_mensaje === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-3"></i>
                        <p><?php echo htmlspecialchars($mensaje); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Services Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    
                    <?php foreach ($servicios as $servicio): ?>
                    <div class="bg-[#2D2F36] rounded-lg shadow-sm border border-[#434245] overflow-hidden hover:shadow-md transition">
                        <!-- Imagen del servicio -->
                        <?php if (!empty($servicio['imagen'])): ?>
                        <div class="h-40 bg-gray-100 overflow-hidden">
                            <img src="../img/<?php echo htmlspecialchars($servicio['imagen']); ?>" 
                                 alt="<?php echo htmlspecialchars($servicio['nombre']); ?>"
                                 class="w-full h-full object-cover">
                        </div>
                        <?php else: ?>
                        <div class="h-40 bg-gradient-to-br from-purple-400 to-purple-600 flex items-center justify-center">
                            <div class="text-center text-white">
                                <i class="fas fa-paint-brush text-3xl mb-1"></i>
                                <p class="text-xs font-semibold">Sin imagen</p>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="bg-[#2D2F36] p-3 border-b border-gray-100">
                            <div class="flex items-center justify-between mb-1">
                                <h3 class="text-base font-semibold text-[#93959C]"><?php echo htmlspecialchars($servicio['nombre']); ?></h3>
                                <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $servicio['activo'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'; ?>">
                                    <?php echo $servicio['activo'] ? 'Activo' : 'Inactivo'; ?>
                                </span>
                            </div>
                            <p class="text-xs text-[#93959C] line-clamp-2"><?php echo htmlspecialchars($servicio['descripcion']); ?></p>
                        </div>
                        
                        <div class="p-3">
                            <div class="space-y-2 mb-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-[#93959C]"><i class="fas fa-clock mr-1 text-white"></i>Duración:</span>
                                    <span class="text-sm font-medium text-[#93959C]"><?php echo $servicio['duracion_horas']; ?></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-[#93959C]"><i class="fas fa-tag mr-1 text-white"></i>Precio:</span>
                                    <span class="text-base font-bold text-purple-600">$<?php echo number_format($servicio['precio'], 0, ',', '.'); ?></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-[#93959C]"><i class="fas fa-calendar-check mr-1 text-white"></i>Reservas:</span>
                                    <span class="text-sm font-medium text-[#93959C]"><?php echo $servicio['reservas_totales']; ?></span>
                                </div>
                            </div>

                            <?php if (!empty($servicio['link_pago'])): ?>
                            <div class="mb-3 p-2 bg-gray-50 rounded text-sm">
                                <p class="text-gray-600 mb-1">Link de Pago:</p>
                                <a href="<?php echo htmlspecialchars($servicio['link_pago']); ?>" 
                                   target="_blank" 
                                   class="text-purple-600 hover:text-purple-700 break-all">
                                    <?php echo htmlspecialchars($servicio['link_pago']); ?>
                                </a>
                            </div>
                            <?php endif; ?>

                            <div class="flex space-x-2">
                                <button onclick='editarServicio(<?php echo json_encode($servicio); ?>)' 
                                        class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-2 px-3 rounded text-sm font-medium transition">
                                    <i class="fas fa-edit mr-1"></i>
                                    Editar
                                </button>
                                <form method="POST" class="flex-1" onsubmit="return confirm('¿Estás seguro?')">
                                    <input type="hidden" name="accion" value="toggle_estado">
                                    <input type="hidden" name="servicio_id" value="<?php echo $servicio['id']; ?>">
                                    <button type="submit" class="w-full <?php echo $servicio['activo'] ? 'bg-yellow-500 hover:bg-yellow-600' : 'bg-green-500 hover:bg-green-600'; ?> text-white py-2 px-3 rounded text-sm font-medium transition">
                                        <i class="fas <?php echo $servicio['activo'] ? 'fa-pause' : 'fa-play'; ?> mr-1"></i>
                                        <?php echo $servicio['activo'] ? 'Desact.' : 'Activar'; ?>
                                    </button>
                                </form>
                                <button onclick='confirmarEliminar(<?php echo json_encode($servicio); ?>)' 
                                        class="bg-red-500 hover:bg-red-600 text-white py-2 px-3 rounded text-sm font-medium transition">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                </div>

            </main>

        </div>

    </div>

    <!-- Modal para Eliminar Servicio -->
    <div id="modalEliminar" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4">
            <div class="bg-red-600 p-6 text-white rounded-t-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-2xl font-bold flex items-center">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        Confirmar Eliminación
                    </h3>
                    <button onclick="cerrarModal('modalEliminar')" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            
            <div class="p-6">
                <div class="mb-6">
                    <div class="flex items-center justify-center mb-4">
                        <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-trash-alt text-3xl text-red-600"></i>
                        </div>
                    </div>
                    <p class="text-center text-gray-700 mb-2">¿Estás seguro de que deseas eliminar este servicio?</p>
                    <div class="bg-gray-50 p-4 rounded-lg mt-4">
                        <p class="font-bold text-gray-800 text-center" id="eliminarNombreServicio"></p>
                        <p class="text-sm text-gray-600 text-center mt-1" id="eliminarInfoServicio"></p>
                    </div>
                    <div class="bg-yellow-50 border-l-4 border-yellow-500 p-4 mt-4">
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-circle text-yellow-600 mt-1 mr-3"></i>
                            <div>
                                <p class="text-sm text-yellow-800 font-semibold">Advertencia</p>
                                <p class="text-xs text-yellow-700 mt-1">Esta acción no se puede deshacer. El servicio será eliminado permanentemente de la base de datos.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" id="formEliminar">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="servicio_id" id="eliminarServicioId">
                    
                    <div class="flex space-x-4">
                        <button type="button" 
                                onclick="cerrarModal('modalEliminar')" 
                                class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-3 px-6 rounded-lg transition">
                            <i class="fas fa-times mr-2"></i>
                            Cancelar
                        </button>
                        <button type="submit" 
                                class="flex-1 bg-red-600 hover:bg-red-700 text-white font-semibold py-3 px-6 rounded-lg transition">
                            <i class="fas fa-trash-alt mr-2"></i>
                            Sí, Eliminar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para Crear/Editar Servicio -->
    <div id="modalServicio" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50">
        <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="gradient-bg p-6 text-white">
                <div class="flex items-center justify-between">
                    <h3 class="text-2xl font-bold" id="modalTitulo">Nuevo Servicio</h3>
                    <button onclick="cerrarModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>
            
            <form method="POST" enctype="multipart/form-data" class="p-6">
                <input type="hidden" name="accion" id="modalAccion" value="crear">
                <input type="hidden" name="servicio_id" id="modalServicioId">
                
                <div class="space-y-4">
                    <!-- Campo de imagen -->
                    <div>
                        <label for="imagen" class="block text-sm font-semibold text-gray-700 mb-2">
                            Imagen del Servicio
                        </label>
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center hover:border-purple-400 transition">
                            <div id="imagenPreview" class="mb-3 hidden">
                                <img id="previewImg" class="mx-auto max-h-32 rounded-lg shadow-md">
                            </div>
                            <input type="file" 
                                   id="imagen" 
                                   name="imagen" 
                                   accept=".png,.jpg,.jpeg,.webp"
                                   class="hidden"
                                   onchange="previewImage(this)">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                                <p class="text-sm text-gray-600 mb-2">Haz clic para subir una imagen</p>
                                <button type="button" 
                                        onclick="document.getElementById('imagen').click()" 
                                        class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition">
                                    <i class="fas fa-upload mr-1"></i>
                                    Seleccionar Imagen
                                </button>
                                <p class="text-xs text-gray-500 mt-2">Formatos: PNG, JPG, WEBP (máx. 5MB)</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="nombre" class="block text-sm font-semibold text-gray-700 mb-2">
                            Nombre del Servicio <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="nombre" 
                               name="nombre" 
                               required 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600"
                               placeholder="Ej: Tatuaje Pequeño">
                    </div>

                    <div>
                        <label for="descripcion" class="block text-sm font-semibold text-gray-700 mb-2">
                            Descripción
                        </label>
                        <textarea id="descripcion" 
                                  name="descripcion" 
                                  rows="3" 
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600"
                                  placeholder="Describe el servicio..."></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="duracion" class="block text-sm font-semibold text-gray-700 mb-2">
                                Duración (minutos) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" 
                                   id="duracion" 
                                   name="duracion" 
                                   required 
                                   min="1" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600"
                                   placeholder="60">
                        </div>

                        <div>
                            <label for="precio" class="block text-sm font-semibold text-gray-700 mb-2">
                                Precio (COP) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" 
                                   id="precio" 
                                   name="precio" 
                                   required 
                                   min="0" 
                                   step="1000" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600"
                                   placeholder="150000">
                        </div>
                    </div>

                    <div>
                        <label for="link_pago" class="block text-sm font-semibold text-gray-700 mb-2">
                            Link de Pago
                        </label>
                        <input type="url" 
                               id="link_pago" 
                               name="link_pago" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-purple-600"
                               placeholder="https://ejemplo.com/pago/servicio">
                        <p class="text-xs text-gray-500 mt-1">URL completa del sistema de pago para este servicio</p>
                    </div>
                </div>

                <div class="flex space-x-4 mt-6">
                    <button type="button" 
                            onclick="cerrarModal()" 
                            class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-3 px-6 rounded-lg transition">
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="flex-1 gradient-bg text-white font-semibold py-3 px-6 rounded-lg hover:shadow-lg transition">
                        <i class="fas fa-save mr-2"></i>
                        Guardar Servicio
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModal(accion, servicio = null) {
            const modal = document.getElementById('modalServicio');
            const titulo = document.getElementById('modalTitulo');
            const accionInput = document.getElementById('modalAccion');
            
            if (accion === 'crear') {
                titulo.textContent = 'Nuevo Servicio';
                accionInput.value = 'crear';
                document.getElementById('nombre').value = '';
                document.getElementById('descripcion').value = '';
                document.getElementById('duracion').value = '';
                document.getElementById('precio').value = '';
                document.getElementById('link_pago').value = '';
            } else if (accion === 'editar' && servicio) {
                titulo.textContent = 'Editar Servicio';
                accionInput.value = 'editar';
                document.getElementById('modalServicioId').value = servicio.id;
                document.getElementById('nombre').value = servicio.nombre;
                document.getElementById('descripcion').value = servicio.descripcion;
                document.getElementById('duracion').value = servicio.duracion;
                document.getElementById('precio').value = servicio.precio;
                document.getElementById('link_pago').value = servicio.link_pago || '';
            }
            
            modal.classList.add('active');
        }

        function cerrarModal(modalId) {
            if (modalId) {
                document.getElementById(modalId).classList.remove('active');
            } else {
                document.getElementById('modalServicio').classList.remove('active');
            }
        }

        function editarServicio(servicio) {
            abrirModal('editar', servicio);
        }

        function confirmarEliminar(servicio) {
            const modal = document.getElementById('modalEliminar');
            document.getElementById('eliminarServicioId').value = servicio.id;
            document.getElementById('eliminarNombreServicio').textContent = servicio.nombre;
            
            const precio = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', minimumFractionDigits: 0 }).format(servicio.precio);
            document.getElementById('eliminarInfoServicio').textContent = `${servicio.duracion} minutos - ${precio}`;
            
            modal.classList.add('active');
        }

        // Cerrar modales al hacer clic fuera
        document.getElementById('modalServicio').addEventListener('click', function(e) {
            if (e.target === this) {
                cerrarModal('modalServicio');
            }
        });

        document.getElementById('modalEliminar').addEventListener('click', function(e) {
            if (e.target === this) {
                cerrarModal('modalEliminar');
            }
        });

        // Función para vista previa de imagen
        function previewImage(input) {
            const preview = document.getElementById('imagenPreview');
            const previewImg = document.getElementById('previewImg');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.classList.remove('hidden');
                }
                
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.classList.add('hidden');
            }
        }
    </script>

</body>
</html>

</body>
</html>

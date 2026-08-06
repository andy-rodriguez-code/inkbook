<?php
// Incluir archivos necesarios
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/funciones.php';

try {
    // Obtener conexión a la base de datos
    $db = getDB();
    
    // Consultar servicios activos
    $stmt = $db->prepare("SELECT id, nombre, descripcion, precio, duracion_minutos as duracion, categoria, link_pago, imagen, activo FROM servicios WHERE activo = 1 ORDER BY id ASC");
    $stmt->execute();
    $servicios_activos = $stmt->fetchAll();
    
    // Convertir minutos a horas para cada servicio
    foreach ($servicios_activos as &$servicio) {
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
    $servicios_activos = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Studio de Tatuajes - Reserva tu Cita</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        .service-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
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
                        <p class="text-sm text-purple-200">Arte en tu piel</p>
                    </div>
                </div>
                <nav class="hidden md:flex space-x-6">
                    <a href="index.php" class="hover:text-purple-200 transition">Servicios</a>
                    <a href="#contacto" class="hover:text-purple-200 transition">Contacto</a>
                    <a href="admin/dashboard.php" class="hover:text-purple-200 transition">Admin</a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="gradient-bg text-white py-16">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-4xl md:text-5xl font-bold mb-4">Nuestros Servicios</h2>
            <p class="text-xl text-purple-100 mb-8">Elige el servicio perfecto para ti y agenda tu sesión</p>
            <div class="flex justify-center space-x-8 text-sm">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-check-circle"></i>
                    <span>Confirmación Inmediata</span>
                </div>
                <div class="flex items-center space-x-2">
                    <i class="fas fa-calendar-check"></i>
                    <span>Sincronización de Calendario</span>
                </div>
                <div class="flex items-center space-x-2">
                    <i class="fas fa-shield-alt"></i>
                    <span>Pago Seguro</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="py-16">
        <div class="container mx-auto px-4">
            

            <?php if (empty($servicios_activos)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">No hay servicios disponibles en este momento</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach ($servicios_activos as $servicio): ?>
                        <div class="service-card bg-[#2D2F36] rounded-xl shadow-md overflow-hidden border border-[#434245]">
                            <!-- Imagen del servicio -->
                            <?php if (!empty($servicio['imagen'])): ?>
                            <div class="h-48 bg-gray-200 overflow-hidden">
                                <img src="img/<?php echo htmlspecialchars($servicio['imagen']); ?>" 
                                     alt="<?php echo htmlspecialchars($servicio['nombre']); ?>"
                                     class="w-full h-full object-cover">
                            </div>
                            <?php else: ?>
                            <div class="h-48 bg-gradient-to-br from-purple-400 to-purple-600 flex items-center justify-center">
                                <div class="text-center text-white">
                                    <i class="fas fa-paint-brush text-4xl mb-2"></i>
                                    <p class="text-sm font-semibold">Sin imagen</p>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="bg-[#2D2F36] p-4 border-b border-[#434245]">
                                <h4 class="text-lg font-bold text-[#C8C8C8] mb-1 hover:text-white transition duration-300"><?php echo htmlspecialchars($servicio['nombre']); ?></h4>
                                <p class="text-[#93959C] text-sm"><?php echo htmlspecialchars($servicio['descripcion']); ?></p>
                            </div>
                            
                            <div class="p-4">
                                <div class="space-y-2 mb-4">
                                    <div class="flex items-center justify-between text-[#93959C]">
                                        <div class="flex items-center space-x-2">
                                            <i class="fas fa-clock text-white text-sm"></i>
                                            <span class="font-medium text-sm">Duración:</span>
                                        </div>
                                        <span class="font-semibold text-sm"><?php echo $servicio['duracion_horas']; ?></span>
                                    </div>
                                    
                                    <div class="flex items-center justify-between text-[#93959C]">
                                        <div class="flex items-center space-x-2">
                                            <i class="fas fa-tag text-white text-sm"></i>
                                            <span class="font-medium text-sm">Precio:</span>
                                        </div>
                                        <span class="font-bold text-base text-white">
                                            $<?php echo number_format($servicio['precio'], 0, ',', '.'); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex">
                                    <a href="reserva.php?servicio_id=<?php echo $servicio['id']; ?>" 
                                       class="w-full bg-[#434245]  hover:bg-[#696A6D] text-white font-medium py-3 px-4 rounded-full text-center transition duration-300 text-sm">
                                        <i class="fas fa-calendar-plus mr-1"></i>
                                        Reservar Ahora
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Info Section -->
    <section class="bg-[#17171B] py-16">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
                <div class="p-6 " >
                    <div class="w-16 h-16 bg-[#696A6D]  border border-[#A9A9A9] rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-user-check text-2xl text-white"></i>
                    </div>
                    <h4 class="text-xl font-bold text-[#C8C8C8] mb-1 hover:text-white">Artistas Profesionales</h4>
                    <p class="text-[#93959C]">Equipo certificado con años de experiencia</p>
                </div>
                
                <div class="p-6">
                    <div class="w-16 h-16 bg-[#696A6D]  border border-[#A9A9A9] rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shield-virus text-2xl text-white"></i>
                    </div>
                    <h4 class="text-xl font-bold text-[#C8C8C8] mb-1 hover:text-white">Higiene Total</h4>
                    <p class="text-[#93959C]">Materiales esterilizados y desechables</p>
                </div>
                
                <div class="p-6">
                    <div class="w-16 h-16 bg-[#696A6D]  border border-[#A9A9A9] rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-bell text-2xl text-white"></i>
                    </div>
                    <h4 class="text-xl font-bold text-[#C8C8C8] mb-1 hover:text-white">Notificaciones Automáticas</h4>
                    <p class="text-[#93959C]">Confirmación por email, WhatsApp y calendario</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contacto" class="bg-[#0B0B0D] text-white py-8">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">

               <div class="flex items-start space-x-3">
                    <img src="img/Favicon-Page.png" alt="Logo Ink & Soul Studio" class="h-16 w-16">
                    <div>
                        <h1 class="text-2xl font-bold">Pabón Company</h1>
                        <p class="text-sm text-white">Arte en tu piel</p>
                    </div>
                </div>
                
        
                
                <div>
                    <h5 class="text-lg font-bold mb-4">Contacto</h5>
                    <div class="space-y-2 text-sm text-[#93959C]">
                        <p><i class="fas fa-phone mr-2"></i> +57 300 123 4567</p>
                        <p><i class="fas fa-envelope mr-2"></i> info@inkandsoul.com</p>
                        <p><i class="fas fa-map-marker-alt mr-2"></i> Calle 123 #45-67, Bogotá</p>
                    </div>
                </div>
                
                <div>
                    <h5 class="text-lg font-bold mb-4">Horario</h5>
                    <div class="space-y-2 text-sm text-[#93959C]">
                        <p>Lunes - Viernes: 09:00 AM - 7:00 PM</p>
                        <p>Sábados: 9:00 AM - 6:00 PM</p>
                        <p>Domingos: Cerrado</p>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-6 text-center text-sm text-gray-400">
                <p>&copy; <?php echo date('Y'); ?> Pabón Company. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

</body>
</html>

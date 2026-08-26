<?php
/**
 * Sistema para guardar correos como archivos HTML en XAMPP local
 * Permite ver y enviar manualmente los correos de confirmación
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

/**
 * Guardar correos como archivos HTML para envío manual
 * Guarda DOS correos: uno para el administrador y otro para el cliente
 */
function guardarCorreoLocal($reserva) {
    try {
        // Crear directorio para correos si no existe
        $correosDir = __DIR__ . '/correos_guardados';
        if (!file_exists($correosDir)) {
            mkdir($correosDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $archivosGuardados = [];
        
        // 1. CORREO PARA EL ADMINISTRADOR (TÚ)
        $nombreArchivoAdmin = "admin_reserva_{$reserva['id']}_{$timestamp}.html";
        $rutaArchivoAdmin = $correosDir . '/' . $nombreArchivoAdmin;
        $contenidoCorreoAdmin = crearCorreoAdministrador($reserva);
        file_put_contents($rutaArchivoAdmin, $contenidoCorreoAdmin);
        $archivosGuardados[] = $nombreArchivoAdmin;
        
        // 2. CORREO PARA EL CLIENTE
        $nombreArchivoCliente = "cliente_reserva_{$reserva['id']}_{$timestamp}.html";
        $rutaArchivoCliente = $correosDir . '/' . $nombreArchivoCliente;
        $contenidoCorreoCliente = crearCorreoCliente($reserva);
        file_put_contents($rutaArchivoCliente, $contenidoCorreoCliente);
        $archivosGuardados[] = $nombreArchivoCliente;
        
        // El registro en la tabla notificaciones lo hace enviarEmail() para evitar duplicados
        registrarLog("Correos guardados localmente: " . implode(', ', $archivosGuardados), 'INFO');
        
        return $archivosGuardados;
        
    } catch (Exception $e) {
        registrarNotificacion($reserva['id'], 'email', 'fallido', "Error al guardar correo: " . $e->getMessage());
        registrarLog("Error al guardar correo local: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Crear correo para el administrador (notificación de nueva reserva)
 */
function crearCorreoAdministrador($reserva) {
    $html = "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>📋 NUEVA RESERVA - {$reserva['id']}</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
        .info-box { background: white; padding: 20px; margin: 15px 0; border-left: 4px solid #dc3545; border-radius: 5px; }
        .instructions { background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; margin: 20px 0; border-radius: 5px; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        .copy-btn { background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin: 10px 0; }
        .copy-btn:hover { background: #218838; }
    </style>
</head>
<body>
    <div class='header'>
        <h1>📋 NUEVA RESERVA RECIBIDA</h1>
        <p>Reserva: {$reserva['id']} - " . date('d/m/Y H:i') . "</p>
    </div>
    
    <div class='instructions'>
        <h3>📋 INSTRUCCIONES PARA ENVIAR ESTE CORREO:</h3>
        <ol>
            <li><strong>Destinatario:</strong> " . ADMIN_EMAIL . " (TÚ)</li>
            <li><strong>Asunto:</strong> Nueva Reserva - " . SITE_NAME . " - {$reserva['id']}</li>
            <li><strong>Contenido:</strong> Copia el contenido azul de abajo</li>
            <li><strong>Enviar:</strong> Usa Gmail, Outlook, o tu cliente de correo favorito</li>
        </ol>
        <button class='copy-btn' onclick='copiarContenido()'>📋 Copiar Contenido del Correo</button>
    </div>
    
    <div class='content'>
        <h2>📋 DETALLES DE LA NUEVA RESERVA:</h2>
        <div class='info-box'>
            <p><strong>🔢 Código de Reserva:</strong> {$reserva['id']}</p>
            <p><strong>👤 Cliente:</strong> {$reserva['nombre_cliente']}</p>
            <p><strong>📞 Teléfono:</strong> {$reserva['telefono']}</p>
            <p><strong>📧 Email:</strong> {$reserva['correo']}</p>
            <p><strong>🎨 Servicio:</strong> {$reserva['servicio_nombre']}</p>
            <p><strong>📅 Fecha:</strong> " . formatearFecha($reserva['fecha']) . "</p>
            <p><strong>⏰ Horario:</strong> {$reserva['hora_inicio']} - {$reserva['hora_fin']}</p>
            <p><strong>⏱️ Duración:</strong> {$reserva['duracion']} minutos</p>
            <p><strong>💰 Precio:</strong> " . formatearPrecio($reserva['precio']) . "</p>";
            
    if (!empty($reserva['mensaje'])) {
        $html .= "<p><strong>📝 Notas del Cliente:</strong> {$reserva['mensaje']}</p>";
    }
    
    $html .= "</div>
        
        <hr>
        <h3>📧 CONTENIDO DEL CORREO (Copia esto):</h3>
        <div id='contenido-correo' style='background: #e3f2fd; padding: 20px; border-radius: 5px; border-left: 4px solid #2196f3;'>
            <h2>📋 NUEVA RESERVA - " . SITE_NAME . "</h2>
            <p>Se ha realizado una nueva reserva en tu estudio:</p>
            
            <h3>👤 Información del Cliente:</h3>
            <ul>
                <li><strong>Nombre:</strong> {$reserva['nombre_cliente']}</li>
                <li><strong>Teléfono:</strong> {$reserva['telefono']}</li>
                <li><strong>Email:</strong> {$reserva['correo']}</li>
            </ul>
            
            <h3>📅 Detalles de la Reserva:</h3>
            <ul>
                <li><strong>Código:</strong> {$reserva['id']}</li>
                <li><strong>Servicio:</strong> {$reserva['servicio_nombre']}</li>
                <li><strong>Fecha:</strong> " . formatearFecha($reserva['fecha']) . "</li>
                <li><strong>Horario:</strong> {$reserva['hora_inicio']} - {$reserva['hora_fin']}</li>
                <li><strong>Duración:</strong> {$reserva['duracion']} minutos</li>
                <li><strong>Precio:</strong> " . formatearPrecio($reserva['precio']) . "</li>
            </ul>";
            
    if (!empty($reserva['mensaje'])) {
        $html .= "<h3>📝 Notas del Cliente:</h3><p>{$reserva['mensaje']}</p>";
    }
    
    $html .= "<p><br>---<br><strong>" . SITE_NAME . "</strong><br>Sistema de Notificaciones</p>
        </div>
    </div>
    
    <div class='footer'>
        <p><strong>" . SITE_NAME . "</strong> - " . ADMIN_EMAIL . "</p>
        <p>Este correo fue generado automáticamente el " . date('d/m/Y H:i') . "</p>
    </div>

    <script>
        function copiarContenido() {
            const contenido = document.getElementById('contenido-correo').innerHTML;
            const tempTextArea = document.createElement('textarea');
            tempTextArea.value = contenido;
            document.body.appendChild(tempTextArea);
            tempTextArea.select();
            document.execCommand('copy');
            document.body.removeChild(tempTextArea);
            alert('✅ Contenido del correo copiado al portapapeles!');
        }
    </script>
</body>
</html>";
    
    return $html;
}

/**
 * Crear correo para el cliente (confirmación de reserva)
 */
function crearCorreoCliente($reserva) {
    return crearCorreoCompleto($reserva);
}

/**
 * Crear correo completo con instrucciones
 */
function crearCorreoCompleto($reserva) {
    $html = "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Correo de Confirmación - Reserva {$reserva['id']}</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
        .info-box { background: white; padding: 20px; margin: 15px 0; border-left: 4px solid #667eea; border-radius: 5px; }
        .instructions { background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; margin: 20px 0; border-radius: 5px; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        .copy-btn { background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin: 10px 0; }
        .copy-btn:hover { background: #218838; }
    </style>
</head>
<body>
    <div class='header'>
        <h1>📧 Correo de Confirmación</h1>
        <p>Reserva: {$reserva['id']} - " . date('d/m/Y H:i') . "</p>
    </div>
    
    <div class='instructions'>
        <h3>📋 INSTRUCCIONES PARA ENVIAR ESTE CORREO:</h3>
        <ol>
            <li><strong>Destinatario:</strong> {$reserva['correo']}</li>
            <li><strong>Asunto:</strong> Confirmación de Reserva - " . SITE_NAME . "</li>
            <li><strong>Contenido:</strong> Copia el contenido azul de abajo</li>
            <li><strong>Enviar:</strong> Usa Gmail, Outlook, o tu cliente de correo favorito</li>
        </ol>
        <button class='copy-btn' onclick='copiarContenido()'>📋 Copiar Contenido del Correo</button>
    </div>
    
    <div class='content'>
        <h2>📋 DETALLES DE LA RESERVA:</h2>
        <div class='info-box'>
            <p><strong>👤 Cliente:</strong> {$reserva['nombre_cliente']}</p>
            <p><strong>📞 Teléfono:</strong> {$reserva['telefono']}</p>
            <p><strong>📧 Email:</strong> {$reserva['correo']}</p>
            <p><strong>🎨 Servicio:</strong> {$reserva['servicio_nombre']}</p>
            <p><strong>📅 Fecha:</strong> " . formatearFecha($reserva['fecha']) . "</p>
            <p><strong>⏰ Horario:</strong> {$reserva['hora_inicio']} - {$reserva['hora_fin']}</p>
            <p><strong>⏱️ Duración:</strong> {$reserva['duracion']} minutos</p>
            <p><strong>💰 Precio:</strong> " . formatearPrecio($reserva['precio']) . "</p>";
            
    if (!empty($reserva['mensaje'])) {
        $html .= "<p><strong>📝 Notas:</strong> {$reserva['mensaje']}</p>";
    }
    
    $html .= "</div>
        
        <hr>
        <h3>📧 CONTENIDO DEL CORREO (Copia esto):</h3>
        <div id='contenido-correo' style='background: #e3f2fd; padding: 20px; border-radius: 5px; border-left: 4px solid #2196f3;'>" . 
        crearMensajeEmailHTML($reserva) . "
        </div>
    </div>
    
    <div class='footer'>
        <p><strong>" . SITE_NAME . "</strong> - " . ADMIN_EMAIL . "</p>
        <p>Este correo fue generado automáticamente el " . date('d/m/Y H:i') . "</p>
    </div>

    <script>
        function copiarContenido() {
            const contenido = document.getElementById('contenido-correo').innerHTML;
            const tempTextArea = document.createElement('textarea');
            tempTextArea.value = contenido;
            document.body.appendChild(tempTextArea);
            tempTextArea.select();
            document.execCommand('copy');
            document.body.removeChild(tempTextArea);
            alert('✅ Contenido del correo copiado al portapapeles!');
        }
    </script>
</body>
</html>";
    
    return $html;
}

/**
 * Función principal para usar en lugar de enviarEmail
 */
function procesarCorreoLocal($reserva) {
    return guardarCorreoLocal($reserva);
}

/**
 * Listar correos guardados
 */
function listarCorreosGuardados() {
    $correosDir = __DIR__ . '/correos_guardados';
    if (!file_exists($correosDir)) {
        return [];
    }
    
    $archivos = scandir($correosDir);
    $correos = [];
    
    foreach ($archivos as $archivo) {
        if ($archivo !== '.' && $archivo !== '..' && pathinfo($archivo, PATHINFO_EXTENSION) === 'html') {
            $rutaCompleta = $correosDir . '/' . $archivo;
            $correos[] = [
                'nombre' => $archivo,
                'ruta' => $rutaCompleta,
                'fecha' => date('Y-m-d H:i:s', filemtime($rutaCompleta)),
                'tamaño' => filesize($rutaCompleta)
            ];
        }
    }
    
    // Ordenar por fecha (más reciente primero)
    usort($correos, function($a, $b) {
        return strtotime($b['fecha']) - strtotime($a['fecha']);
    });
    
    return $correos;
}

// Interfaz web para ver correos guardados
if (isset($_GET['ver_correos'])) {
    // Requiere sesión de admin (no en la cabecera: este archivo lo incluye el flujo público de reserva)
    require_once __DIR__ . '/../includes/require_login.php';

    $correos = listarCorreosGuardados();
    
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Correos Guardados - " . SITE_NAME . "</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { background: #667eea; color: white; padding: 20px; border-radius: 10px; }
            .correo-item { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 5px; border-left: 4px solid #667eea; }
            .btn { background: #667eea; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block; }
            .btn:hover { background: #5a6fd8; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>📧 Correos Guardados</h1>
            <p>Sistema local de notificaciones - " . SITE_NAME . "</p>
        </div>
        
        <p><a href='?ver_correos=1' class='btn'>🔄 Actualizar</a></p>
        
        " . (empty($correos) ? 
            "<p style='color: #666; text-align: center; padding: 40px;'>No hay correos guardados aún.</p>" : 
            "<h2>📋 Lista de Correos (" . count($correos) . ")</h2>"
        );
    
    foreach ($correos as $correo) {
        echo "<div class='correo-item'>
            <h3>📧 {$correo['nombre']}</h3>
            <p><strong>📅 Fecha:</strong> {$correo['fecha']}</p>
            <p><strong>📏 Tamaño:</strong> " . number_format($correo['tamaño'] / 1024, 2) . " KB</p>
            <a href='{$correo['nombre']}' target='_blank' class='btn'>👁️ Ver Correo</a>
            <a href='{$correo['nombre']}' download class='btn'>💾 Descargar</a>
        </div>";
    }
    
    echo "</body></html>";
    exit;
}
?>

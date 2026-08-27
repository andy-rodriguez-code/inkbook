<?php
/**
 * Sistema de Notificaciones
 * Maneja el envío de notificaciones por email, WhatsApp y calendario
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

// Incluir Google Calendar si está habilitado
if (CALENDAR_ENABLED && file_exists(__DIR__ . '/../includes/google_calendar.php')) {
    require_once __DIR__ . '/../includes/google_calendar.php';
}

// Incluir sistema local de correos para XAMPP
if (file_exists(__DIR__ . '/guardar_correos_local.php')) {
    require_once __DIR__ . '/guardar_correos_local.php';
}

// Incluir mailer real con PHPMailer (si existe)
if (file_exists(__DIR__ . '/../vendor/autoload.php') && file_exists(__DIR__ . '/../includes/mailer.php')) {
    require_once __DIR__ . '/../includes/mailer.php';
}

/**
 * Registrar notificación en la base de datos
 */
function registrarNotificacion($reserva_id, $tipo, $estado, $mensaje = '') {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO notificaciones (reserva_id, tipo, estado, mensaje)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$reserva_id, $tipo, $estado, $mensaje]);
        return true;
    } catch (PDOException $e) {
        registrarLog("Error al registrar notificación: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Crear mensaje de email HTML para el administrador (nueva reserva)
 */
function crearMensajeEmailAdminHTML($reserva) {
    $notasHtml = '';
    if (!empty($reserva['mensaje'])) {
        $notasHtml = "<p><strong>📝 Notas del Cliente:</strong> " . htmlspecialchars($reserva['mensaje'], ENT_QUOTES, 'UTF-8') . "</p>";
    }

    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .info-box { background: white; padding: 20px; margin: 15px 0; border-left: 4px solid #dc3545; border-radius: 5px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>📋 Nueva Reserva Recibida</h1>
                <p>Se ha realizado una nueva reserva</p>
            </div>
            <div class='content'>
                <div class='info-box'>
                    <p><strong>🔢 Código:</strong> {$reserva['id']}</p>
                    <p><strong>👤 Cliente:</strong> {$reserva['nombre_cliente']}</p>
                    <p><strong>📞 Teléfono:</strong> {$reserva['telefono']}</p>
                    <p><strong>📧 Email:</strong> {$reserva['correo']}</p>
                    <p><strong>🎨 Servicio:</strong> {$reserva['servicio_nombre']}</p>
                    <p><strong>📅 Fecha:</strong> " . formatearFecha($reserva['fecha']) . "</p>
                    <p><strong>⏰ Horario:</strong> {$reserva['hora_inicio']} - {$reserva['hora_fin']}</p>
                    <p><strong>⏱️ Duración:</strong> {$reserva['duracion']} minutos</p>
                    <p><strong>💰 Precio:</strong> " . formatearPrecio($reserva['precio']) . "</p>
                    {$notasHtml}
                </div>
            </div>
            <div class='footer'>
                <p>" . SITE_NAME . " - Sistema de Notificaciones</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * Crear mensaje de email texto plano para el administrador (nueva reserva)
 */
function crearMensajeEmailAdminTexto($reserva) {
    $texto = "
NUEVA RESERVA - " . SITE_NAME . "

Se ha realizado una nueva reserva:

- Código: {$reserva['id']}
- Cliente: {$reserva['nombre_cliente']}
- Teléfono: {$reserva['telefono']}
- Email: {$reserva['correo']}
- Servicio: {$reserva['servicio_nombre']}
- Fecha: " . formatearFecha($reserva['fecha']) . "
- Horario: {$reserva['hora_inicio']} - {$reserva['hora_fin']}
- Duración: {$reserva['duracion']} minutos
- Precio: " . formatearPrecio($reserva['precio']) . "
";
    if (!empty($reserva['mensaje'])) {
        $texto .= "- Notas: {$reserva['mensaje']}\n";
    }

    $texto .= "\n" . SITE_NAME . " - Sistema de Notificaciones\n";
    return $texto;
}

/**
 * Enviar notificación por email (sistema local para XAMPP)
 * En XAMPP local, guarda los correos como archivos HTML para envío manual
 * Devuelve true SOLO si el correo al cliente se envió por SMTP
 */
function enviarEmail($reserva) {
    try {
        $html = crearMensajeEmailHTML($reserva);
        $texto = crearMensajeEmailTexto($reserva);
        $asunto = "Confirmacion de Reserva - " . SITE_NAME;

        // Intentar envio real con PHPMailer primero
        if (function_exists('enviarCorreoReal') && !empty(SMTP_USER) && !empty(SMTP_PASS)) {
            $enviado = enviarCorreoReal($reserva['correo'], $reserva['nombre_cliente'], $asunto, $html, $texto);
            if ($enviado) {
                registrarNotificacion($reserva['id'], 'email', 'enviado', 'Correo enviado via SMTP a ' . $reserva['correo']);

                // Envio best-effort al administrador (no afecta el resultado)
                if (ADMIN_EMAIL !== '') {
                    try {
                        $asuntoAdmin = "Nueva Reserva - " . SITE_NAME;
                        $htmlAdmin = crearMensajeEmailAdminHTML($reserva);
                        $textoAdmin = crearMensajeEmailAdminTexto($reserva);
                        $enviadoAdmin = enviarCorreoReal(ADMIN_EMAIL, SITE_NAME, $asuntoAdmin, $htmlAdmin, $textoAdmin);
                        if (!$enviadoAdmin) {
                            registrarNotificacion($reserva['id'], 'email', 'fallido', 'Admin: No se pudo enviar correo al administrador');
                            registrarLog("Correo al administrador no enviado para reserva {$reserva['id']}", 'WARNING');
                        }
                    } catch (Exception $e) {
                        registrarNotificacion($reserva['id'], 'email', 'fallido', 'Admin: ' . $e->getMessage());
                        registrarLog("Error al enviar correo al administrador: " . $e->getMessage(), 'ERROR');
                    }
                }

                return true;
            }
        }

        // Fallback: guardar localmente (no cuenta como enviado)
        if (function_exists('procesarCorreoLocal')) {
            $archivos = procesarCorreoLocal($reserva);
            if ($archivos && is_array($archivos)) {
                $mensajeArchivos = implode(', ', $archivos);
                registrarNotificacion($reserva['id'], 'email', 'guardado', "Correos guardados: $mensajeArchivos");
                registrarLog("Correos guardados localmente: $mensajeArchivos", 'INFO');
                return false;
            }
        }

        registrarNotificacion($reserva['id'], 'email', 'pendiente', 'Correo pendiente');
        registrarLog("Sistema de correos no disponible", 'WARNING');
        return false;

    } catch (Exception $e) {
        registrarNotificacion($reserva['id'], 'email', 'fallido', $e->getMessage());
        registrarLog("Excepcion al procesar correo: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Crear mensaje de email en HTML
 */
function crearMensajeEmailHTML($reserva) {
    $contacto = '';
    if (DIRECCION !== '') {
        $contacto .= "<p><strong>📍 Dirección:</strong> " . htmlspecialchars(DIRECCION, ENT_QUOTES, 'UTF-8') . "</p>";
    }
    if (TELEFONO !== '') {
        $contacto .= "<p><strong>📞 Teléfono:</strong> " . htmlspecialchars(TELEFONO, ENT_QUOTES, 'UTF-8') . "</p>";
    }

    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .info-box { background: white; padding: 20px; margin: 15px 0; border-left: 4px solid #667eea; border-radius: 5px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>¡Reserva Confirmada!</h1>
                <p>Tu cita ha sido agendada exitosamente</p>
            </div>
            <div class='content'>
                <p>Hola <strong>{$reserva['nombre_cliente']}</strong>,</p>
                <p>Tu reserva ha sido confirmada exitosamente. Aquí tienes los detalles:</p>
                
                <div class='info-box'>
                    <h3>📋 Detalles de tu Reserva</h3>
                    <p><strong>🔢 Código:</strong> {$reserva['id']}</p>
                    <p><strong>🎨 Servicio:</strong> {$reserva['servicio_nombre']}</p>
                    <p><strong>📅 Fecha:</strong> " . formatearFecha($reserva['fecha']) . "</p>
                    <p><strong>⏰ Horario:</strong> {$reserva['hora_inicio']} - {$reserva['hora_fin']}</p>
                    <p><strong>⏱️ Duración:</strong> {$reserva['duracion']} minutos</p>
                    <p><strong>💰 Precio:</strong> " . formatearPrecio($reserva['precio']) . "</p>
                </div>
                
                <p>Te esperamos en nuestro estudio. Si necesitas cancelar o reprogramar, por favor contáctanos.</p>
                
                {$contacto}
            </div>
            <div class='footer'>
                <p>" . SITE_NAME . " - " . ADMIN_EMAIL . "</p>
                <p>Este es un mensaje automático, por favor no respondas a este correo.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * Crear mensaje de email en texto plano
 */
function crearMensajeEmailTexto($reserva) {
    $contactoTexto = '';
    if (DIRECCION !== '') {
        $contactoTexto .= "Dirección: " . DIRECCION . "\n";
    }
    if (TELEFONO !== '') {
        $contactoTexto .= "Teléfono: " . TELEFONO . "\n";
    }

    return "
RESERVA CONFIRMADA - " . SITE_NAME . "

Hola {$reserva['nombre_cliente']},

Tu reserva ha sido confirmada exitosamente.

DETALLES:
- Código: {$reserva['id']}
- Servicio: {$reserva['servicio_nombre']}
- Fecha: " . formatearFecha($reserva['fecha']) . "
- Horario: {$reserva['hora_inicio']} - {$reserva['hora_fin']}
- Duración: {$reserva['duracion']} minutos
- Precio: " . formatearPrecio($reserva['precio']) . "

Te esperamos en nuestro estudio. Si necesitas cancelar o reprogramar, por favor contáctanos.

" . $contactoTexto . "
" . SITE_NAME . " - " . ADMIN_EMAIL . "
";
}

/**
 * Enviar un mensaje de texto por WhatsApp via Evolution API
 * Devuelve array con http_code, response y error
 */
function enviarMensajeWhatsApp($numero, $texto) {
    $config = include __DIR__ . '/configuracion_andycode.php';
    $url = $config['api_base'] . "/message/sendText/" . $config['instance_key'];
    $data = [
        "number" => $numero,
        "text" => $texto
    ];

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "apikey: " . $config['token'],
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $response = curl_exec($curl);
    $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    return [
        'http_code' => $http_code,
        'response' => $response,
        'error' => $error
    ];
}

/**
 * Enviar notificación por WhatsApp usando Evolution API (Instancia ANDYCODE)
 * Envia confirmación al cliente y notificación al administrador
 */
function enviarWhatsApp($reserva) {
    try {
        if (!WHATSAPP_ENABLED) {
            // No registrar en base de datos si es una prueba
            if (strpos($reserva['id'], 'TEST') === false) {
                registrarNotificacion($reserva['id'], 'whatsapp', 'pendiente', 'WhatsApp no configurado');
            }
            return false;
        }
        
        // Cargar configuración de ANDYCODE
        $config = include __DIR__ . '/configuracion_andycode.php';
        
        // Preparar número de teléfono del cliente (formato internacional con prefijo)
        $telefono = preg_replace('/[^0-9]/', '', $reserva['telefono']);
        if (WHATSAPP_PHONE_PREFIX !== '' && strpos($telefono, WHATSAPP_PHONE_PREFIX) !== 0) {
            $telefono = WHATSAPP_PHONE_PREFIX . $telefono;
        }
        
        // Crear mensaje para el cliente
        $mensajeCliente = "🎨 *Reserva Confirmada - " . SITE_NAME . "*\n\n";
        $mensajeCliente .= "Hola *{$reserva['nombre_cliente']}*\n\n";
        $mensajeCliente .= "✅ Tu reserva ha sido confirmada\n\n";
        $mensajeCliente .= "📋 *Detalles:*\n";
        $mensajeCliente .= "• Código: {$reserva['id']}\n";
        $mensajeCliente .= "• Servicio: {$reserva['servicio_nombre']}\n";
        $mensajeCliente .= "• Fecha: " . formatearFecha($reserva['fecha']) . "\n";
        $mensajeCliente .= "• Hora: {$reserva['hora_inicio']} - {$reserva['hora_fin']}\n";
        $mensajeCliente .= "• Precio: " . formatearPrecio($reserva['precio']) . "\n\n";
        $mensajeCliente .= "¡Te esperamos! 💈";
        
        // Crear mensaje para el administrador
        $mensajeAdmin = "📋 *NUEVA RESERVA - " . SITE_NAME . "*\n\n";
        $mensajeAdmin .= "Se ha realizado una nueva reserva:\n\n";
        $mensajeAdmin .= "👤 *Cliente:* {$reserva['nombre_cliente']}\n";
        $mensajeAdmin .= "📞 *Teléfono:* {$reserva['telefono']}\n";
        $mensajeAdmin .= "📧 *Email:* {$reserva['correo']}\n";
        $mensajeAdmin .= "🎨 *Servicio:* {$reserva['servicio_nombre']}\n";
        $mensajeAdmin .= "📅 *Fecha:* " . formatearFecha($reserva['fecha']) . "\n";
        $mensajeAdmin .= "⏰ *Horario:* {$reserva['hora_inicio']} - {$reserva['hora_fin']}\n";
        $mensajeAdmin .= "💰 *Precio:* " . formatearPrecio($reserva['precio']) . "\n";
        $mensajeAdmin .= "🔢 *Código:* {$reserva['id']}\n\n";
        if (!empty($reserva['mensaje'])) {
            $mensajeAdmin .= "📝 *Notas:* {$reserva['mensaje']}\n\n";
        }
        $mensajeAdmin .= "¡Nueva cita agendada! 🎉";
        
        // Preparar número del administrador (digitos + prefijo si falta)
        $numeroAdmin = preg_replace('/[^0-9]/', '', (string)$config['numero_admin']);
        if ($numeroAdmin === '') {
            throw new Exception("WHATSAPP_PHONE vacio: no hay numero de administrador configurado");
        }
        if (WHATSAPP_PHONE_PREFIX !== '' && strpos($numeroAdmin, WHATSAPP_PHONE_PREFIX) !== 0) {
            $numeroAdmin = WHATSAPP_PHONE_PREFIX . $numeroAdmin;
        }

        // Enviar al administrador
        $resultadoAdmin = enviarMensajeWhatsApp($numeroAdmin, $mensajeAdmin);
        if (!empty($resultadoAdmin['error'])) {
            throw new Exception("Error cURL admin: " . $resultadoAdmin['error']);
        }
        $adminOk = ($resultadoAdmin['http_code'] >= 200 && $resultadoAdmin['http_code'] < 300);
        
        // Enviar al cliente (best-effort, no afecta el resultado global)
        $resultadoCliente = enviarMensajeWhatsApp($telefono, $mensajeCliente);
        $clienteOk = (empty($resultadoCliente['error']) && $resultadoCliente['http_code'] >= 200 && $resultadoCliente['http_code'] < 300);
        
        if (!$clienteOk && strpos($reserva['id'], 'TEST') === false) {
            $detalle = !empty($resultadoCliente['error']) ? $resultadoCliente['error'] : "Código HTTP: " . $resultadoCliente['http_code'];
            $respuestaApi = substr((string)($resultadoCliente['response'] ?? ''), 0, 300);
            if ($respuestaApi !== '') {
                $detalle .= " | API: $respuestaApi";
            }
            registrarNotificacion($reserva['id'], 'whatsapp', 'fallido', "Cliente: $detalle");
            registrarLog("WhatsApp al cliente falló para reserva {$reserva['id']}: $detalle", 'WARNING');
        }
        
        // Verificar resultado del admin
        if ($adminOk) {
            // Solo registrar en base de datos si no es una prueba
            if (strpos($reserva['id'], 'TEST') === false) {
                registrarNotificacion($reserva['id'], 'whatsapp', 'enviado', "WhatsApp enviado a administrador");
            }
            registrarLog("Notificación WhatsApp enviada exitosamente para reserva {$reserva['id']}", 'INFO');
            return true;
        } else {
            $detalleAdmin = "Código HTTP admin: " . $resultadoAdmin['http_code'];
            $respuestaApiAdmin = substr((string)($resultadoAdmin['response'] ?? ''), 0, 300);
            if ($respuestaApiAdmin !== '') {
                $detalleAdmin .= " | API: $respuestaApiAdmin";
            }
            throw new Exception($detalleAdmin);
        }
        
    } catch (Exception $e) {
        // Solo registrar en base de datos si no es una prueba
        if (strpos($reserva['id'], 'TEST') === false) {
            registrarNotificacion($reserva['id'], 'whatsapp', 'fallido', $e->getMessage());
        }
        registrarLog("Error en WhatsApp: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Crear evento de calendario (Google Calendar o archivo ICS)
 */
function crearEventoCalendario($reserva) {
    try {
        // Intentar crear en Google Calendar primero
        if (CALENDAR_ENABLED && function_exists('crearEventoGoogleCalendar')) {
            $evento_id = crearEventoGoogleCalendar($reserva);
            
            if ($evento_id) {
                registrarNotificacion($reserva['id'], 'calendario', 'enviado', 'Evento creado en Google Calendar: ' . $evento_id);
                registrarLog("Evento de Google Calendar creado para reserva {$reserva['id']}", 'INFO');
                return true;
            }
        }
        
        // Fallback: crear archivo ICS
        $fecha_inicio = $reserva['fecha'] . ' ' . $reserva['hora_inicio'];
        $fecha_fin = $reserva['fecha'] . ' ' . $reserva['hora_fin'];
        
        $inicio = new DateTime($fecha_inicio);
        $fin = new DateTime($fecha_fin);
        
        $ics_content = "BEGIN:VCALENDAR\r\n";
        $ics_content .= "VERSION:2.0\r\n";
        $ics_content .= "PRODID:-//" . SITE_NAME . "//ES\r\n";
        $ics_content .= "BEGIN:VEVENT\r\n";
        $ics_content .= "UID:" . $reserva['id'] . "@" . SITE_NAME . "\r\n";
        $ics_content .= "DTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
        $ics_content .= "DTSTART:" . $inicio->format('Ymd\THis') . "\r\n";
        $ics_content .= "DTEND:" . $fin->format('Ymd\THis') . "\r\n";
        $ics_content .= "SUMMARY:Cita - {$reserva['servicio_nombre']}\r\n";
        $ics_content .= "DESCRIPTION:Reserva en " . SITE_NAME . "\\nCódigo: {$reserva['id']}\\nCliente: {$reserva['nombre_cliente']}\r\n";
        $ics_content .= "LOCATION:" . SITE_NAME . "\r\n";
        $ics_content .= "STATUS:CONFIRMED\r\n";
        $ics_content .= "END:VEVENT\r\n";
        $ics_content .= "END:VCALENDAR\r\n";
        
        registrarNotificacion($reserva['id'], 'calendario', 'enviado', 'Evento de calendario (ICS) creado');
        registrarLog("Evento de calendario (ICS) creado para reserva {$reserva['id']}", 'INFO');
        
        return true;
        
    } catch (Exception $e) {
        registrarNotificacion($reserva['id'], 'calendario', 'fallido', $e->getMessage());
        registrarLog("Error al crear evento: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Enviar todas las notificaciones para una reserva
 */
function enviarTodasNotificaciones($reserva) {
    $resultados = [
        'email' => enviarEmail($reserva),
        'whatsapp' => enviarWhatsApp($reserva),
        'calendario' => crearEventoCalendario($reserva)
    ];
    
    return $resultados;
}
?>

<?php
/**
 * Script para enviar correos manualmente usando servicios externos
 * Útil cuando SMTP directo no funciona en XAMPP
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';
require_once __DIR__ . '/../includes/require_login.php';

/**
 * Enviar correo usando API de servicio externo (SendGrid, Mailgun, etc.)
 */
function enviarCorreoExterno($reserva) {
    try {
        // Opción 1: Usar SendGrid API (gratis para 100 emails/día)
        return enviarConSendGrid($reserva);
        
    } catch (Exception $e) {
        registrarLog("Error al enviar correo externo: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Enviar correo usando SendGrid API
 */
function enviarConSendGrid($reserva) {
    // Para usar SendGrid:
    // 1. Registrarse en https://sendgrid.com/
    // 2. Obtener API Key
    // 3. Configurar en config.php
    
    $apiKey = ''; // Tu API Key de SendGrid
    if (empty($apiKey)) {
        registrarLog("SendGrid no configurado", 'INFO');
        return false;
    }
    
    $data = [
        'personalizations' => [
            [
                'to' => [
                    [
                        'email' => $reserva['correo'],
                        'name' => $reserva['nombre_cliente']
                    ]
                ],
                'subject' => "Confirmación de Reserva - " . SITE_NAME
            ]
        ],
        'from' => [
            'email' => ADMIN_EMAIL,
            'name' => SITE_NAME
        ],
        'content' => [
            [
                'type' => 'text/html',
                'value' => crearMensajeEmailHTML($reserva)
            ]
        ]
    ];
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://api.sendgrid.com/v3/mail/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_TIMEOUT => 30
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 202) {
        registrarLog("Correo enviado via SendGrid a {$reserva['correo']}", 'INFO');
        return true;
    } else {
        throw new Exception("SendGrid error: HTTP $httpCode - $response");
    }
}

/**
 * Enviar correo usando función mail() (solo funciona en hosting real)
 */
function enviarCorreoHosting($reserva) {
    $destinatario = $reserva['correo'];
    $asunto = "Confirmación de Reserva - " . SITE_NAME;
    $mensaje = crearMensajeEmailHTML($reserva);
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=utf-8\r\n";
    $headers .= "From: " . SITE_NAME . " <" . ADMIN_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . ADMIN_EMAIL . "\r\n";
    
    $enviado = mail($destinatario, $asunto, $mensaje, $headers);
    
    if ($enviado) {
        registrarLog("Correo enviado via hosting a {$destinatario}", 'INFO');
        return true;
    } else {
        throw new Exception("Error al enviar correo via hosting");
    }
}

/**
 * Función principal que intenta diferentes métodos
 */
function enviarCorreoFinal($reserva) {
    // Intentar con hosting primero
    if (enviarCorreoHosting($reserva)) {
        return true;
    }
    
    // Fallback a servicio externo
    if (enviarCorreoExterno($reserva)) {
        return true;
    }
    
    return false;
}

// Ejemplo de uso
if (isset($_GET['test'])) {
    $reservaEjemplo = [
        'id' => 'TEST-' . time(),
        'nombre_cliente' => 'Cliente de Prueba',
        'correo' => 'sotorodriguez4140@gmail.com',
        'telefono' => '123456789',
        'servicio_nombre' => 'Tatuaje Minimalista',
        'fecha' => date('Y-m-d'),
        'hora_inicio' => '14:00',
        'hora_fin' => '15:00',
        'duracion' => 60,
        'precio' => 50000,
        'mensaje' => 'Mensaje de prueba'
    ];
    
    echo "<h1>Probando envío de correo</h1>";
    
    if (enviarCorreoFinal($reservaEjemplo)) {
        echo "<p style='color: green;'>✅ Correo enviado exitosamente</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al enviar correo</p>";
        echo "<p>En XAMPP local, la función mail() no funciona. Necesitas:</p>";
        echo "<ul>";
        echo "<li>1. Usar un hosting real (cPanel, etc.) donde mail() funcione</li>";
        echo "<li>2. Configurar SendGrid o Mailgun para envío de correos</li>";
        echo "<li>3. Usar PHPMailer con Composer instalado</li>";
        echo "</ul>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Probar Envío de Correo</title>
</head>
<body>
    <h1>Sistema de Notificaciones</h1>
    <p>Para probar el envío de correos:</p>
    <a href="?test=1">Probar envío de correo</a>
    
    <h2>Alternativas para XAMPP:</h2>
    <ol>
        <li><strong>Usar hosting real:</strong> Subir el sitio a un hosting donde mail() funcione</li>
        <li><strong>SendGrid:</strong> Registrarse y configurar API Key</li>
        <li><strong>Mailgun:</strong> Servicio similar a SendGrid</li>
        <li><strong>PHPMailer:</strong> Instalar Composer y usar PHPMailer</li>
    </ol>
    
    <h2>Estado actual del sistema:</h2>
    <ul>
        <li>✅ WhatsApp: Funcionando</li>
        <li>✅ Calendario: Funcionando (archivos ICS)</li>
        <li>❌ Correos: Necesita configuración adicional</li>
    </ul>
</body>
</html>

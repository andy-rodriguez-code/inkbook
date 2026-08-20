<?php
/**
 * Envio de correos reales con PHPMailer
 * Requiere: composer require phpmailer/phpmailer
 */

require_once __DIR__ . '/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviarCorreoReal($destinatario, $nombre_destinatario, $asunto, $cuerpo_html, $cuerpo_texto = '') {
    if (empty(SMTP_USER) || empty(SMTP_PASS)) {
        registrarLog('SMTP no configurado. Correo no enviado a ' . $destinatario, 'WARNING');
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(SMTP_FROM_EMAIL ?: SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($destinatario, $nombre_destinatario);
        $mail->Subject = $asunto;
        $mail->Body    = $cuerpo_html;
        $mail->AltBody = $cuerpo_texto ?: strip_tags($cuerpo_html);
        $mail->isHTML(true);

        $mail->send();
        registrarLog("Correo enviado a $destinatario", 'INFO');
        return true;

    } catch (Exception $e) {
        registrarLog("Error al enviar correo a $destinatario: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

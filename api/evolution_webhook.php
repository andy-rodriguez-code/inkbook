<?php
/**
 * Webhook de Evolution API
 * Recibe los eventos de WhatsApp (mensajes, estado de conexion) de la instancia ANDYCODE
 * URL: https://pabontattoo.digitalvertex.tech/api/evolution_webhook.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/funciones.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo no permitido']);
    exit;
}

// Evolution envia el API key en el header "apikey" (o como Bearer en Authorization)
$apiKey = $_SERVER['HTTP_APIKEY'] ?? '';
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if ($apiKey === '' && strpos($auth, 'Bearer ') === 0) {
    $apiKey = substr($auth, 7);
}

if (empty(WHATSAPP_API_KEY) || empty($apiKey) || !hash_equals(WHATSAPP_API_KEY, $apiKey)) {
    registrarLog('Webhook Evolution: API key invalida desde ' . ($_SERVER['REMOTE_ADDR'] ?? 'desconocido'), 'WARNING');
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Payload invalido']);
    exit;
}

$evento = $payload['event'] ?? 'desconocido';
$instancia = $payload['instance'] ?? '-';
$data = $payload['data'] ?? [];

switch ($evento) {
    case 'messages.upsert':
        $key = $data['key'] ?? [];
        $desdeMi = !empty($key['fromMe']);
        $remitente = $key['remoteJid'] ?? 'desconocido';
        $texto = $data['message']['conversation'] ?? ($data['messageType'] ?? 'mensaje no textual');
        registrarLog(
            "WhatsApp [$instancia] " . ($desdeMi ? 'ENVIADO' : 'RECIBIDO') . " de $remitente: " . substr($texto, 0, 300),
            'INFO'
        );
        break;

    case 'connection.update':
        $estado = $data['state'] ?? 'desconocido';
        registrarLog(
            "WhatsApp [$instancia] estado de conexion: $estado",
            in_array($estado, ['close', 'refused'], true) ? 'WARNING' : 'INFO'
        );
        break;

    case 'qrcode.updated':
        registrarLog("WhatsApp [$instancia] nuevo QR generado (requiere re-vincular)", 'WARNING');
        break;

    default:
        registrarLog("WhatsApp [$instancia] evento $evento", 'INFO');
}

echo json_encode(['success' => true]);

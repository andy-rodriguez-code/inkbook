<?php
require_once __DIR__ . '/../includes/config.php';

// ===== CONFIGURACIÓN DE WHATSAPP VIA EVOLUTION API =====

$config['instance_key'] = defined('WHATSAPP_INSTANCE_KEY') ? WHATSAPP_INSTANCE_KEY : 'ANDYCODE';

$config['token'] = defined('WHATSAPP_API_KEY') ? WHATSAPP_API_KEY : '';

$config['api_base'] = defined('WHATSAPP_API_BASE_URL') ? WHATSAPP_API_BASE_URL : 'https://evolution-api-1-mu1f.onrender.com';

$config['numero_admin'] = defined('WHATSAPP_PHONE') ? WHATSAPP_PHONE : '';

return $config;
?>

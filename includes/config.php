<?php
/**
 * Archivo de Configuracion del Sistema
 * Carga variables desde .env y define constantes globales
 */

require_once __DIR__ . '/env.php';

$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

cargarEnv(__DIR__ . '/../.env');

date_default_timezone_set('America/Bogota');

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'estudio_tatuajes');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

define('SITE_NAME', getenv('SITE_NAME') ?: 'Pabon Company');
define('SITE_URL', getenv('SITE_URL') ?: 'http://localhost');
define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: '');
define('DIRECCION', getenv('DIRECCION') ?: '');
define('TELEFONO', getenv('TELEFONO') ?: '');

define('SESSION_LIFETIME', 3600);

define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL') ?: '');
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: 'Pabon Company');

define('GOOGLE_CALENDAR_CLIENT_ID', getenv('GOOGLE_CALENDAR_CLIENT_ID') ?: '');
define('GOOGLE_CALENDAR_CLIENT_SECRET', getenv('GOOGLE_CALENDAR_CLIENT_SECRET') ?: '');
define('GMAIL_CLIENT_ID', getenv('GMAIL_CLIENT_ID') ?: '');
define('GMAIL_CLIENT_SECRET', getenv('GMAIL_CLIENT_SECRET') ?: '');

define('WHATSAPP_ENABLED', getenv('WHATSAPP_ENABLED') ? filter_var(getenv('WHATSAPP_ENABLED'), FILTER_VALIDATE_BOOLEAN) : false);
define('WHATSAPP_API_KEY', getenv('WHATSAPP_API_KEY') ?: '');
define('WHATSAPP_PHONE', getenv('WHATSAPP_PHONE') ?: '');
define('WHATSAPP_INSTANCE_KEY', getenv('WHATSAPP_INSTANCE_KEY') ?: 'ANDYCODE');
define('WHATSAPP_API_BASE_URL', getenv('WHATSAPP_API_BASE_URL') ?: 'https://evolution-api-1-mu1f.onrender.com');
define('WHATSAPP_PHONE_PREFIX', getenv('WHATSAPP_PHONE_PREFIX') ?: '57');

define('CALENDAR_ENABLED', getenv('CALENDAR_ENABLED') ? filter_var(getenv('CALENDAR_ENABLED'), FILTER_VALIDATE_BOOLEAN) : false);
define('GOOGLE_CALENDAR_ID', getenv('GOOGLE_CALENDAR_ID') ?: '');

define('ADMIN_PASSWORD_HASH', getenv('ADMIN_PASSWORD_HASH') ?: '');

$app_debug = getenv('APP_DEBUG') ? filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN) : false;
if ($app_debug) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(0);
}

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');

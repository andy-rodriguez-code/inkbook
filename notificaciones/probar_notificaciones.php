<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';
require_once __DIR__ . '/../includes/require_login.php';
require_once __DIR__ . '/enviar_notificaciones.php';

// Datos de prueba
$reserva_prueba = [
    'id' => 'TEST-' . time(),
    'servicio_nombre' => 'Tatuaje Personalizado',
    'nombre_cliente' => 'Juan Pérez',
    'correo' => 'cliente@ejemplo.com',
    'telefono' => '+573001234567',
    'fecha' => date('Y-m-d', strtotime('+7 days')),
    'hora_inicio' => '14:00',
    'hora_fin' => '16:00',
    'duracion' => 120,
    'precio' => 150000,
    'mensaje' => 'Prueba del sistema de notificaciones'
];

echo "🔧 Probando sistema de notificaciones...\n\n";

// Probar email al cliente
echo "📧 Enviando email al cliente... ";
if (enviarEmail($reserva_prueba)) {
    echo "✅ ÉXITO\n";
} else {
    echo "❌ FALLÓ\n";
}

// Probar WhatsApp
echo "📱 Enviando WhatsApp... ";
if (enviarWhatsApp($reserva_prueba)) {
    echo "✅ ÉXITO\n";
} else {
    echo "❌ FALLÓ\n";
}

// Probar calendario
echo "📅 Creando evento de calendario... ";
if (crearEventoCalendario($reserva_prueba)) {
    echo "✅ ÉXITO\n";
} else {
    echo "❌ FALLÓ\n";
}

echo "\n🎉 Prueba completada. Revisa los logs para más detalles.\n";
?>

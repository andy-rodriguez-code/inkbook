<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

header('Content-Type: application/json');

$fecha = $_GET['fecha'] ?? '';
$servicio_id = isset($_GET['servicio_id']) ? intval($_GET['servicio_id']) : 0;

if (empty($fecha) || $servicio_id <= 0) {
    echo json_encode(['success' => false, 'horarios' => []]);
    exit;
}

try {
    $db = getDB();

    $stmt = $db->prepare("SELECT duracion_minutos FROM servicios WHERE id = ? AND activo = 1");
    $stmt->execute([$servicio_id]);
    $servicio = $stmt->fetch();

    if (!$servicio) {
        echo json_encode(['success' => false, 'horarios' => []]);
        exit;
    }

    $duracion = (int)$servicio['duracion_minutos'];
    $horarios_ops = obtenerHorariosOperacion($db);
    $dia_semana = (int)(new DateTime($fecha))->format('w');
    $horario_dia = $horarios_ops[$dia_semana] ?? null;

    if (!$horario_dia || !$horario_dia['activo']) {
        echo json_encode(['success' => true, 'horarios' => [], 'cerrado' => true]);
        exit;
    }

    $stmt = $db->prepare("SELECT hora_inicio, hora_fin FROM reservas WHERE fecha = ? AND estado != 'cancelada' ORDER BY hora_inicio");
    $stmt->execute([$fecha]);
    $reservas = $stmt->fetchAll();

    $horarios = [];
    $apertura = strtotime($horario_dia['apertura']);
    $cierre = strtotime($horario_dia['cierre']);

    $current = $apertura;
    while ($current + ($duracion * 60) <= $cierre) {
        $hora_inicio = date('H:i', $current);
        $hora_fin = date('H:i', $current + ($duracion * 60));

        $disponible = true;
        foreach ($reservas as $reserva) {
            $res_inicio = strtotime($reserva['hora_inicio']);
            $res_fin = strtotime($reserva['hora_fin']);
            if ($current < $res_fin && ($current + $duracion * 60) > $res_inicio) {
                $disponible = false;
                break;
            }
        }

        $horarios[] = [
            'hora' => $hora_inicio,
            'hora_fin' => $hora_fin,
            'disponible' => $disponible
        ];

        $current += $duracion * 60;
    }

    echo json_encode([
        'success' => true,
        'horarios' => $horarios,
        'apertura' => $horario_dia['apertura'],
        'cierre' => $horario_dia['cierre']
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'horarios' => []]);
}

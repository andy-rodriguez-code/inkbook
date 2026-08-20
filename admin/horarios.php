<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/require_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/horarios');
    exit;
}

$accion = $_POST['accion'] ?? '';
if ($accion !== 'actualizar_horarios') {
    header('Location: /admin/horarios');
    exit;
}

$db = getDB();

$stmt = $db->prepare(
    "INSERT INTO horarios (dia_semana, hora_apertura, hora_cierre, activo)
     VALUES (:dia, :apertura, :cierre, :activo)
     ON DUPLICATE KEY UPDATE
     hora_apertura = VALUES(hora_apertura),
     hora_cierre = VALUES(hora_cierre),
     activo = VALUES(activo)"
);

for ($i = 1; $i <= 7; $i++) {
    $dia_semana = ($i === 7) ? 0 : $i;

    $activo = isset($_POST['activo'][$i]) ? (int)$_POST['activo'][$i] : 0;
    $apertura = $_POST['apertura'][$i] ?? '09:00';
    $cierre = $_POST['cierre'][$i] ?? '18:00';

    $stmt->execute([
        'dia' => $dia_semana,
        'apertura' => $apertura,
        'cierre' => $cierre,
        'activo' => $activo,
    ]);
}

header('Content-Type: application/json');
echo json_encode(['success' => true]);
exit;

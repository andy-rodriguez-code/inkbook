<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';

session_start();

$mensaje = '';
$tipo_mensaje = 'success';

// ===========================================
// ACTUALIZAR HORARIOS EXISTENTES
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'actualizar_horarios') {
    try {
        $db = getDB();

        foreach ($_POST['id'] as $id_horario) {
            $activo = isset($_POST['activo'][$id_horario]) ? 1 : 0;
            $apertura = $_POST['apertura'][$id_horario] ?? '10:00';
            $cierre = $_POST['cierre'][$id_horario] ?? '18:00';

            if (strlen($apertura) == 5) $apertura .= ':00';
            if (strlen($cierre) == 5) $cierre .= ':00';

            $stmt = $db->prepare("UPDATE horarios SET hora_apertura = ?, hora_cierre = ?, activo = ? WHERE id = ?");
            $stmt->execute([$apertura, $cierre, $activo, $id_horario]);
        }

        $mensaje = '✅ Horarios actualizados correctamente.';
        $tipo_mensaje = 'success';
    } catch (PDOException $e) {
        $mensaje = '❌ Error al actualizar los horarios: ' . $e->getMessage();
        $tipo_mensaje = 'error';
    }
}

// ===========================================
// CARGAR HORARIOS EXISTENTES
// ===========================================
try {
    $db = getDB();
    $stmt = $db->query("SELECT id, dia_semana, hora_apertura, hora_cierre, activo FROM horarios WHERE id BETWEEN 1 AND 7 ORDER BY id ASC");
    $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error al cargar los horarios: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración de Horarios</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    </style>
</head>
<body class="bg-gray-50 font-sans">

<div class="max-w-4xl mx-auto mt-10 bg-white shadow-xl rounded-xl overflow-hidden">
    <div class="gradient-bg p-6 text-white">
        <h2 class="text-xl font-bold"><i class="fas fa-clock mr-2"></i> Configuración de Horarios</h2>
    </div>

    <?php if (!empty($mensaje)): ?>
        <div class="p-4 <?php echo $tipo_mensaje === 'success' ? 'bg-green-100 text-green-800 border-l-4 border-green-600' : 'bg-red-100 text-red-800 border-l-4 border-red-600'; ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="p-6 space-y-4">
        <input type="hidden" name="accion" value="actualizar_horarios">

        <?php foreach ($horarios as $h): ?>
            <?php
                $dia = $h['dia_semana'];
                $id = $h['id'];
                $apertura = substr($h['hora_apertura'], 0, 5);
                $cierre = substr($h['hora_cierre'], 0, 5);
                $activo = (int)$h['activo'] === 1;
            ?>
            <input type="hidden" name="id[]" value="<?php echo $id; ?>">
            <div class="border rounded-lg p-4 flex flex-col md:flex-row md:items-center md:justify-between hover:shadow-md transition">
                <div class="flex items-center space-x-4">
                    <input type="checkbox" 
                    id="activo_<?php echo $id; ?>" 
                    name="activo[<?php echo $id; ?>]" <?php echo $activo ? 'checked' : ''; ?> 
                    onchange="toggleDia(<?php echo $id; ?>)" 
                    class="w-5 h-5 text-purple-600">
                    <label for="activo_<?php echo $id; ?>" class="text-lg font-semibold"><?php echo ucfirst($dia); ?></label>
                </div>
                <div class="flex space-x-4 mt-3 md:mt-0">
                    <div>
                        <label class="text-sm text-gray-600 block mb-1">Apertura</label>
                        <input type="time" name="apertura[<?php echo $id; ?>]" id="apertura_<?php echo $id; ?>" value="<?php echo $apertura; ?>" <?php echo !$activo ? 'disabled' : ''; ?> class="px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500 disabled:bg-gray-100">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600 block mb-1">Cierre</label>
                        <input type="time" name="cierre[<?php echo $id; ?>]" id="cierre_<?php echo $id; ?>" value="<?php echo $cierre; ?>" <?php echo !$activo ? 'disabled' : ''; ?> class="px-3 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500 disabled:bg-gray-100">
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="flex justify-end mt-6">
            <button type="submit" class="gradient-bg text-white font-semibold py-3 px-8 rounded-lg hover:shadow-lg transition">Guardar Cambios</button>
        </div>
    </form>
</div>

<script>
function toggleDia(id) {
    const checkbox = document.getElementById('activo_' + id);
    document.getElementById('apertura_' + id).disabled = !checkbox.checked;
    document.getElementById('cierre_' + id).disabled = !checkbox.checked;
}
</script>
</body>
</html>

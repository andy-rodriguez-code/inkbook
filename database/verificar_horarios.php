<?php
/**
 * Script para verificar y poblar la tabla de horarios
 * Ejecuta este archivo una vez para asegurarte de que la tabla tenga datos
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

try {
    $db = getDB();
    
    echo "<h2>Verificando tabla de horarios...</h2>";
    
    // Verificar si hay datos
    $stmt = $db->query("SELECT COUNT(*) as total FROM horarios");
    $total = $stmt->fetch()['total'];
    
    echo "<p>Registros encontrados: <strong>$total</strong></p>";
    
    if ($total == 0) {
        echo "<p style='color: orange;'>La tabla está vacía. Insertando horarios por defecto...</p>";
        
        // Insertar horarios por defecto
        $horarios_default = [
            [0, '10:00:00', '18:00:00', 0], // Domingo cerrado
            [1, '10:00:00', '20:00:00', 1], // Lunes
            [2, '10:00:00', '20:00:00', 1], // Martes
            [3, '10:00:00', '20:00:00', 1], // Miércoles
            [4, '10:00:00', '20:00:00', 1], // Jueves
            [5, '10:00:00', '20:00:00', 1], // Viernes
            [6, '11:00:00', '18:00:00', 1]  // Sábado
        ];
        
        $stmt = $db->prepare("
            INSERT INTO horarios (dia_semana, hora_apertura, hora_cierre, activo)
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($horarios_default as $horario) {
            $stmt->execute($horario);
        }
        
        echo "<p style='color: green;'>✓ Horarios insertados correctamente</p>";
    }
    
    // Mostrar todos los horarios
    echo "<h3>Horarios actuales en la base de datos:</h3>";
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Día Semana</th><th>Hora Apertura</th><th>Hora Cierre</th><th>Activo</th></tr>";
    
    $stmt = $db->query("SELECT * FROM horarios ORDER BY dia_semana");
    $horarios = $stmt->fetchAll();
    
    $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    
    foreach ($horarios as $h) {
        $activo_text = $h['activo'] ? 'Sí' : 'No';
        $dia_nombre = $dias[$h['dia_semana']];
        echo "<tr>";
        echo "<td>{$h['id']}</td>";
        echo "<td>{$dia_nombre} ({$h['dia_semana']})</td>";
        echo "<td>{$h['hora_apertura']}</td>";
        echo "<td>{$h['hora_cierre']}</td>";
        echo "<td>{$activo_text}</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    echo "<br><p style='color: green;'><strong>✓ Verificación completada</strong></p>";
    echo "<p><a href='../admin/horarios.php'>Ir a la página de horarios</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

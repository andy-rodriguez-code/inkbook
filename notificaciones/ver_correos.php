<?php
/**
 * Página web para ver y gestionar correos guardados
 * Acceso: http://localhost/fressha/notificaciones/ver_correos.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/funciones.php';
require_once __DIR__ . '/../includes/require_login.php';

// Incluir sistema local de correos
require_once __DIR__ . '/guardar_correos_local.php';

$correos = listarCorreosGuardados();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📧 Correos Guardados - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 1.2em;
            opacity: 0.9;
        }
        
        .content {
            padding: 40px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            border-left: 4px solid #667eea;
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9em;
        }
        
        .correos-list {
            display: grid;
            gap: 20px;
        }
        
        .correo-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            border-left: 4px solid #28a745;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .correo-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .correo-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .correo-title {
            font-size: 1.3em;
            font-weight: bold;
            color: #333;
        }
        
        .correo-date {
            color: #666;
            font-size: 0.9em;
        }
        
        .correo-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .detail-label {
            font-weight: bold;
            color: #555;
            min-width: 80px;
        }
        
        .detail-value {
            color: #333;
        }
        
        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a6fd8;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
        }
        
        .instructions {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .instructions h3 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .instructions ol {
            margin-left: 20px;
        }
        
        .instructions li {
            margin-bottom: 8px;
        }
        
        @media (max-width: 768px) {
            .content {
                padding: 20px;
            }
            
            .header {
                padding: 30px 20px;
            }
            
            .header h1 {
                font-size: 2em;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📧 Correos Guardados</h1>
            <p>Sistema de notificaciones - <?php echo SITE_NAME; ?></p>
        </div>
        
        <div class="content">
            <div class="instructions">
                <h3>📋 INSTRUCCIONES PARA ENVIAR CORREOS</h3>
                <ol>
                    <li><strong>Haz clic en "👁️ Ver Correo"</strong> para abrir el correo guardado</li>
                    <li><strong>Usa el botón "📋 Copiar Contenido"</strong> dentro del correo</li>
                    <li><strong>Abre Gmail, Outlook o tu cliente de correo</strong></li>
                    <li><strong>Pega el contenido</strong> y envía al cliente</li>
                    <li><strong>Destinatario:</strong> El email del cliente aparece en cada correo</li>
                    <li><strong>Asunto:</strong> "Confirmación de Reserva - <?php echo SITE_NAME; ?>"</li>
                </ol>
            </div>
            
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($correos); ?></div>
                    <div class="stat-label">Correos Guardados</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo date('d/m/Y'); ?></div>
                    <div class="stat-label">Fecha Actual</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo SITE_NAME; ?></div>
                    <div class="stat-label">Estudio</div>
                </div>
            </div>
            
            <?php if (empty($correos)): ?>
                <div class="empty-state">
                    <h3>📭 No hay correos guardados</h3>
                    <p>Los correos aparecerán aquí cuando se realicen nuevas reservas.</p>
                </div>
            <?php else: ?>
                <div class="correos-list">
                    <?php foreach ($correos as $correo): 
                        // Extraer información del nombre del archivo
                        $nombreArchivo = $correo['nombre'];
                        $partes = explode('_', $nombreArchivo);
                        $reservaId = $partes[1] ?? 'Desconocido';
                        $fecha = isset($partes[2]) ? str_replace('-', '/', $partes[2]) : 'Desconocida';
                        $hora = isset($partes[3]) ? str_replace('.html', '', str_replace('-', ':', $partes[3])) : 'Desconocida';
                    ?>
                    <div class="correo-item">
                        <div class="correo-header">
                            <div class="correo-title">📧 Reserva: <?php echo htmlspecialchars($reservaId); ?></div>
                            <div class="correo-date"><?php echo htmlspecialchars($correo['fecha']); ?></div>
                        </div>
                        
                        <div class="correo-details">
                            <div class="detail-item">
                                <span class="detail-label">📁 Archivo:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($correo['nombre']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">📏 Tamaño:</span>
                                <span class="detail-value"><?php echo number_format($correo['tamaño'] / 1024, 2); ?> KB</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">📅 Fecha:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($fecha); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">⏰ Hora:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($hora); ?></span>
                            </div>
                        </div>
                        
                        <div class="actions">
                            <a href="correos_guardados/<?php echo htmlspecialchars($correo['nombre']); ?>" target="_blank" class="btn btn-primary">
                                👁️ Ver Correo
                            </a>
                            <a href="correos_guardados/<?php echo htmlspecialchars($correo['nombre']); ?>" download class="btn btn-secondary">
                                💾 Descargar
                            </a>
                            <a href="probar_notificaciones.php" class="btn btn-success">
                                🔄 Probar Nuevo
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                <p><strong><?php echo SITE_NAME; ?></strong> - Sistema de Notificaciones</p>
                <p style="color: #666; font-size: 0.9em;">
                    Correos guardados automáticamente - Última actualización: <?php echo date('d/m/Y H:i:s'); ?>
                </p>
            </div>
        </div>
    </div>
</body>
</html>

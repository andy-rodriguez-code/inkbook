-- ============================================================
-- Migracion v2: Normaliza el esquema de la BD al canonico
-- ============================================================
-- ANTES DE EJECUTAR: haz backup de la base de datos actual
--   mysqldump -u root estudio_tatuajes > backup_pre_migracion.sql
-- ============================================================
-- Este script es idempotente: verifica information_schema
-- antes de cada ALTER, no falla si ya se ejecuto antes.
-- ============================================================

USE estudio_tatuajes;

-- ------------------------------------------------------------
-- 1. Agregar columnas faltantes en servicios
-- ------------------------------------------------------------
SET @col_imagen = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'servicios' AND COLUMN_NAME = 'imagen');
SET @sql = IF(@col_imagen = 0,
  'ALTER TABLE servicios ADD COLUMN imagen VARCHAR(255) DEFAULT NULL AFTER link_pago',
  'SELECT "servicios.imagen ya existe" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- 2. Agregar columnas faltantes en reservas
-- ------------------------------------------------------------
SET @col_hora_fin = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'hora_fin');
SET @sql = IF(@col_hora_fin = 0,
  'ALTER TABLE reservas ADD COLUMN hora_fin TIME AFTER hora_inicio',
  'SELECT "reservas.hora_fin ya existe" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_estado_pago = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'estado_pago');
SET @sql = IF(@col_estado_pago = 0,
  'ALTER TABLE reservas ADD COLUMN estado_pago ENUM(''pendiente'',''pagado'',''fallido'') DEFAULT ''pendiente'' AFTER estado',
  'SELECT "reservas.estado_pago ya existe" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_notif_correo = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'notificacion_correo_enviada');
SET @sql = IF(@col_notif_correo = 0,
  'ALTER TABLE reservas ADD COLUMN notificacion_correo_enviada TINYINT(1) DEFAULT 0 AFTER estado_pago',
  'SELECT "reservas.notificacion_correo_enviada ya existe" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_notif_wa = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'notificacion_whatsapp_enviada');
SET @sql = IF(@col_notif_wa = 0,
  'ALTER TABLE reservas ADD COLUMN notificacion_whatsapp_enviada TINYINT(1) DEFAULT 0 AFTER notificacion_correo_enviada',
  'SELECT "reservas.notificacion_whatsapp_enviada ya existe" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_evento_cal = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'evento_calendario_creado');
SET @sql = IF(@col_evento_cal = 0,
  'ALTER TABLE reservas ADD COLUMN evento_calendario_creado TINYINT(1) DEFAULT 0 AFTER notificacion_whatsapp_enviada',
  'SELECT "reservas.evento_calendario_creado ya existe" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_mensaje = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'mensaje');
SET @sql = IF(@col_mensaje = 0,
  'ALTER TABLE reservas ADD COLUMN mensaje TEXT AFTER evento_calendario_creado',
  'SELECT "reservas.mensaje ya existe" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_fecha_reserva = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'fecha_reserva');
SET @sql = IF(@col_fecha_reserva = 0,
  'ALTER TABLE reservas ADD COLUMN fecha_reserva TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER mensaje',
  'SELECT "reservas.fecha_reserva ya existe" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Si la columna hora existe (esquema viejo) y hora_inicio no existe, migrar datos
SET @col_hora = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'hora');
SET @col_hora_inicio = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'hora_inicio');
SET @sql = IF(@col_hora > 0 AND @col_hora_inicio = 0,
  'ALTER TABLE reservas CHANGE COLUMN hora hora_inicio TIME NOT NULL',
  'SELECT "reservas.hora_inicio ok" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Si hora_inicio tiene datos NULL (de la migracion anterior), establecer valor seguro
UPDATE reservas SET hora_inicio = '09:00' WHERE hora_inicio IS NULL;
UPDATE reservas SET hora_fin = '10:00' WHERE hora_fin IS NULL;

-- Convertir id VARCHAR a INT AUTO_INCREMENT si es necesario
SET @col_type = (SELECT DATA_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND COLUMN_NAME = 'id');
SET @sql = IF(@col_type = 'varchar',
  'ALTER TABLE reservas MODIFY COLUMN id INT AUTO_INCREMENT',
  'SELECT "reservas.id INT ok" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Si los valores id no son INT (legacy RES-...), regenerarlos
UPDATE reservas SET id = 0 WHERE id IS NULL OR CAST(id AS CHAR) = '0';

-- ------------------------------------------------------------
-- 3. Normalizar dia_semana en horarios a TINYINT 0-6
-- ------------------------------------------------------------
-- Paso 1: si dia_semana es ENUM de strings, convertirlo
SET @col_type = (SELECT DATA_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'horarios' AND COLUMN_NAME = 'dia_semana');

-- Si es enum, hacer ALTER a TINYINT con mapeo via columna temporal
SET @sql = IF(@col_type = 'enum',
  CONCAT(
    'ALTER TABLE horarios ADD COLUMN dia_semana_temp TINYINT;',
    'UPDATE horarios SET dia_semana_temp = CASE dia_semana ',
      'WHEN ''Domingo'' THEN 0 WHEN ''Lunes'' THEN 1 WHEN ''Martes'' THEN 2 ',
      'WHEN ''Miercoles'' THEN 3 WHEN ''Jueves'' THEN 4 ',
      'WHEN ''Viernes'' THEN 5 WHEN ''Sabado'' THEN 6 ELSE 1 END;',
    'ALTER TABLE horarios DROP COLUMN dia_semana;',
    'ALTER TABLE horarios CHANGE COLUMN dia_semana_temp dia_semana TINYINT NOT NULL COMMENT ''0=Domingo, 6=Sabado'';',
    'ALTER TABLE horarios ADD UNIQUE KEY unique_day (dia_semana);'
  ),
  'SELECT "horarios.dia_semana no es ENUM" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Paso 2: si dia_semana tiene valores 1-7 (Lunes=1..Domingo=7), convertir a 0-6
UPDATE horarios SET dia_semana = 0 WHERE dia_semana = 7;
-- Si hay valores fuera de rango, corregir
UPDATE horarios SET dia_semana = 1 WHERE dia_semana < 0 OR dia_semana > 6;

-- ------------------------------------------------------------
-- 4. Convertir notificaciones.reserva_id a INT
-- ------------------------------------------------------------
SET @col_type = (SELECT DATA_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'notificaciones' AND COLUMN_NAME = 'reserva_id');
SET @sql = IF(@col_type = 'varchar',
  'ALTER TABLE notificaciones MODIFY COLUMN reserva_id INT NOT NULL',
  'SELECT "notificaciones.reserva_id INT ok" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Agregar valor 'guardado' al ENUM de estado si no existe
SET @col_type = (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'notificaciones' AND COLUMN_NAME = 'estado');
SET @sql = IF(@col_type NOT LIKE '%guardado%',
  'ALTER TABLE notificaciones MODIFY COLUMN estado ENUM(''enviado'',''fallido'',''pendiente'',''guardado'') DEFAULT ''pendiente''',
  'SELECT "notificaciones.estado guardado ok" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- 5. Verificar indices
-- ------------------------------------------------------------
-- idx_fecha_hora en reservas
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'reservas' AND INDEX_NAME = 'idx_fecha_hora');
SET @sql = IF(@idx_exists = 0,
  'CREATE INDEX idx_fecha_hora ON reservas (fecha, hora_inicio, hora_fin)',
  'SELECT "idx_fecha_hora ok" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- unique_day en horarios
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = 'estudio_tatuajes' AND TABLE_NAME = 'horarios' AND INDEX_NAME = 'unique_day');
SET @sql = IF(@idx_exists = 0,
  'CREATE UNIQUE INDEX unique_day ON horarios (dia_semana)',
  'SELECT "unique_day ok" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Tabla reviews (si no existe)
SET @sql = IF(
  NOT EXISTS (SELECT * FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews'),
  'CREATE TABLE `reviews` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `nombre_cliente` VARCHAR(255) NOT NULL,
    `calificacion` TINYINT NOT NULL CHECK (calificacion >= 1 AND calificacion <= 5),
    `comentario` TEXT,
    `servicio` VARCHAR(255),
    `fecha` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `activo` TINYINT(1) DEFAULT 1
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
  'SELECT "reviews table already exists" AS msg');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Migracion completada. Verifica con:
--   SELECT dia_semana, hora_apertura, hora_cierre, activo FROM horarios ORDER BY dia_semana;
--   SHOW COLUMNS FROM reservas;
-- ============================================================

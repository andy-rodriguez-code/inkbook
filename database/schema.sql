-- Base de Datos: estudio_tatuajes
-- Sistema de Reservas para Estudio de Tatuajes

-- Tabla de Servicios
CREATE TABLE IF NOT EXISTS `servicios` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `nombre` VARCHAR(255) NOT NULL,
  `descripcion` TEXT,
  `precio` DECIMAL(10,2) NOT NULL,
  `duracion_minutos` INT NOT NULL COMMENT 'Duración en minutos',
  `categoria` VARCHAR(100),
  `link_pago` VARCHAR(500),
  `activo` BOOLEAN DEFAULT TRUE,
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Reservas
CREATE TABLE IF NOT EXISTS `reservas` (
  `id` VARCHAR(50) PRIMARY KEY,
  `servicio_id` INT NOT NULL,
  `nombre_cliente` VARCHAR(255) NOT NULL,
  `telefono` VARCHAR(20) NOT NULL,
  `correo` VARCHAR(255) NOT NULL,
  `fecha` DATE NOT NULL,
  `hora_inicio` TIME NOT NULL,
  `hora_fin` TIME NOT NULL,
  `estado` ENUM('pendiente', 'confirmada', 'cancelada') DEFAULT 'pendiente',
  `estado_pago` ENUM('pendiente', 'pagado', 'fallido') DEFAULT 'pendiente',
  `notificacion_correo_enviada` TINYINT(1) DEFAULT 0,
  `notificacion_whatsapp_enviada` TINYINT(1) DEFAULT 0,
  `evento_calendario_creado` TINYINT(1) DEFAULT 0,
  `mensaje` TEXT,
  `fecha_reserva` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`servicio_id`) REFERENCES `servicios`(`id`) ON DELETE CASCADE,
  INDEX `idx_fecha_hora` (`fecha`, `hora_inicio`, `hora_fin`),
  INDEX `idx_servicio` (`servicio_id`),
  INDEX `idx_estado` (`estado`),
  INDEX `idx_correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Horarios de Operación
CREATE TABLE IF NOT EXISTS `horarios` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `dia_semana` TINYINT NOT NULL COMMENT '0=Domingo, 1=Lunes, ..., 6=Sábado',
  `hora_apertura` TIME NOT NULL,
  `hora_cierre` TIME NOT NULL,
  `activo` TINYINT(1) DEFAULT 1,
  UNIQUE KEY `unique_day` (`dia_semana`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Log de Notificaciones
CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `reserva_id` VARCHAR(50) NOT NULL,
  `tipo` ENUM('email', 'whatsapp', 'calendario') NOT NULL,
  `estado` ENUM('enviado', 'fallido', 'pendiente') DEFAULT 'pendiente',
  `fecha_envio` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `mensaje` TEXT,
  FOREIGN KEY (`reserva_id`) REFERENCES `reservas`(`id`) ON DELETE CASCADE,
  INDEX `idx_reserva` (`reserva_id`),
  INDEX `idx_tipo` (`tipo`),
  INDEX `idx_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

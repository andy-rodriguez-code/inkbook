-- Base de Datos: estudio_tatuajes
-- Sistema de Reservas para Estudio de Tatuajes
-- Schema Canonico v2

-- Tabla de Usuarios (Admin)
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nombre` VARCHAR(255) NOT NULL,
  `rol` ENUM('admin', 'staff') DEFAULT 'admin',
  `activo` TINYINT(1) DEFAULT 1,
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Servicios
CREATE TABLE IF NOT EXISTS `servicios` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `nombre` VARCHAR(255) NOT NULL,
  `descripcion` TEXT,
  `precio` DECIMAL(10,2) NOT NULL,
  `duracion_minutos` INT NOT NULL COMMENT 'Duracion en minutos',
  `categoria` VARCHAR(100),
  `link_pago` VARCHAR(500),
  `imagen` VARCHAR(255) DEFAULT NULL,
  `activo` BOOLEAN DEFAULT TRUE,
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Reservas
CREATE TABLE IF NOT EXISTS `reservas` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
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
  FOREIGN KEY (`servicio_id`) REFERENCES `servicios`(`id`) ON DELETE RESTRICT,
  INDEX `idx_fecha_hora` (`fecha`, `hora_inicio`, `hora_fin`),
  INDEX `idx_servicio` (`servicio_id`),
  INDEX `idx_estado` (`estado`),
  INDEX `idx_correo` (`correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Horarios de Operacion
CREATE TABLE IF NOT EXISTS `horarios` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `dia_semana` TINYINT NOT NULL COMMENT '0=Domingo, 1=Lunes, ..., 6=Sabado',
  `hora_apertura` TIME NOT NULL,
  `hora_cierre` TIME NOT NULL,
  `activo` TINYINT(1) DEFAULT 1,
  UNIQUE KEY `unique_day` (`dia_semana`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Log de Notificaciones
CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `reserva_id` INT NOT NULL,
  `tipo` ENUM('email', 'whatsapp', 'calendario') NOT NULL,
  `estado` ENUM('enviado', 'fallido', 'pendiente', 'guardado') DEFAULT 'pendiente',
  `fecha_envio` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `mensaje` TEXT,
  FOREIGN KEY (`reserva_id`) REFERENCES `reservas`(`id`) ON DELETE CASCADE,
  INDEX `idx_reserva` (`reserva_id`),
  INDEX `idx_tipo` (`tipo`),
  INDEX `idx_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Reviews/Reseñas
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `nombre_cliente` VARCHAR(255) NOT NULL,
  `calificacion` TINYINT NOT NULL CHECK (calificacion >= 1 AND calificacion <= 5),
  `comentario` TEXT,
  `servicio` VARCHAR(255),
  `fecha` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `activo` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

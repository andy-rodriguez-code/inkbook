-- Migracion: Tabla de Usuarios para Autenticacion
-- Reemplaza el esquema de contrasena unica en .env por login con email + password

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nombre` VARCHAR(255) NOT NULL,
  `rol` ENUM('admin', 'staff') DEFAULT 'admin',
  `activo` TINYINT(1) DEFAULT 1,
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuario admin por defecto (contrasena: admin123)
-- Generar hash propio: php -r "echo password_hash('tu-contrasena', PASSWORD_BCRYPT);"
INSERT INTO `usuarios` (`email`, `password`, `nombre`, `rol`)
VALUES ('admin@inkbook.com', '$2y$10$2F5kQocMp8FiorgFUrg/luWT8Zp0W46SBYKmPzdWyj4SRm.7rdOSK', 'Administrador', 'admin');

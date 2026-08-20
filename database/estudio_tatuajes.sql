
-- ------------------------------------------------------------
-- Base de datos: estudio_tatuajes
-- ------------------------------------------------------------

CREATE DATABASE IF NOT EXISTS estudio_tatuajes;
USE estudio_tatuajes;

-- ------------------------------------------------------------
-- Tabla: servicios
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS servicios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  descripcion TEXT NULL,
  precio DECIMAL(10,2) NOT NULL,
  duracion VARCHAR(50) NULL,
  categoria ENUM('Tatuaje','Perforación') NOT NULL,
  link_pago VARCHAR(255) NOT NULL,
  imagen VARCHAR(255) DEFAULT 'default.jpg',
  activo TINYINT(1) DEFAULT 1,
  fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO servicios (nombre, descripcion, precio, duracion, categoria, link_pago) VALUES
('Tatuaje Minimalista', 'Diseño pequeño y discreto, ideal para primeros tatuajes.', 150000, '1 hora', 'Tatuaje', 'https://tupago.com/pago/tatuaje-minimalista'),
('Tatuaje en Sombras - Sesión Antebrazo', 'Sombras artísticas en antebrazo, incluye diseño personalizado.', 800000, '3 horas', 'Tatuaje', 'https://tupago.com/pago/tatuaje-antebrazo'),
('Tatuaje en Sombras - Sesión Brazo', 'Tatuaje completo en sombras sobre todo el brazo.', 1200000, '4 horas', 'Tatuaje', 'https://tupago.com/pago/tatuaje-brazo'),
('Tatuaje Mediano - 4 Horas', 'Diseño mediano con tiempo estimado de 4 horas.', 400000, '4 horas', 'Tatuaje', 'https://tupago.com/pago/tatuaje-mediano'),
('Perforación Sencilla', 'Perforación básica con material estéril incluido.', 30000, '15 minutos', 'Perforación', 'https://tupago.com/pago/perforacion-sencilla'),
('Perforación Nariz', 'Perforación profesional de nariz con aro o tope.', 45000, '20 minutos', 'Perforación', 'https://tupago.com/pago/perforacion-nariz');

-- ------------------------------------------------------------
-- Tabla: reservas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  servicio_id INT NOT NULL,
  nombre_cliente VARCHAR(100) NOT NULL,
  telefono VARCHAR(20) NOT NULL,
  correo VARCHAR(100) NOT NULL,
  fecha DATE NOT NULL,
  hora TIME NOT NULL,
  estado ENUM('pendiente','confirmada','cancelada') DEFAULT 'pendiente',
  mensaje TEXT NULL,
  fecha_reserva TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (servicio_id) REFERENCES servicios(id)
);

-- ------------------------------------------------------------
-- Tabla: reviews
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  servicio_id INT NULL,
  nombre_cliente VARCHAR(100) NOT NULL,
  rating INT CHECK (rating BETWEEN 1 AND 5),
  comentario TEXT,
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (servicio_id) REFERENCES servicios(id)
);

-- ------------------------------------------------------------
-- Tabla: horarios
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS horarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  dia_semana ENUM('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo') UNIQUE,
  hora_apertura TIME NOT NULL,
  hora_cierre TIME NOT NULL,
  activo TINYINT(1) DEFAULT 1
);

INSERT INTO horarios (dia_semana, hora_apertura, hora_cierre) VALUES
('Lunes', '09:00:00', '19:00:00'),
('Martes', '09:00:00', '19:00:00'),
('Miércoles', '09:00:00', '19:00:00'),
('Jueves', '09:00:00', '19:00:00'),
('Viernes', '09:00:00', '19:00:00'),
('Sábado', '09:00:00', '18:00:00'),
('Domingo', '10:00:00', '17:00:00');

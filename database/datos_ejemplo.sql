-- Datos de Ejemplo para el Sistema de Reservas
-- Base de Datos: estudio_tatuajes

INSERT IGNORE INTO servicios (nombre, descripcion, precio, duracion_minutos, categoria, link_pago, activo) VALUES
('Tatuaje Pequeno', 'Tatuaje de hasta 5cm. Ideal para disenos minimalistas.', 150000.00, 60, 'Tatuajes', 'https://ejemplo.com/pago/tatuaje-pequeno', 1),
('Tatuaje Mediano', 'Tatuaje de 5cm a 15cm. Perfecto para disenos con mas detalle.', 300000.00, 120, 'Tatuajes', 'https://ejemplo.com/pago/tatuaje-mediano', 1),
('Tatuaje Grande', 'Tatuaje de mas de 15cm. Para disenos complejos.', 500000.00, 180, 'Tatuajes', 'https://ejemplo.com/pago/tatuaje-grande', 1),
('Perforacion Simple', 'Perforacion en oreja, nariz o labio. Incluye joya basica.', 50000.00, 30, 'Perforaciones', 'https://ejemplo.com/pago/perforacion-simple', 1),
('Perforacion Multiple', 'Hasta 3 perforaciones en una sesion. Incluye joyas basicas.', 120000.00, 45, 'Perforaciones', 'https://ejemplo.com/pago/perforacion-multiple', 1);

INSERT IGNORE INTO horarios (dia_semana, hora_apertura, hora_cierre, activo) VALUES
(0, '10:00:00', '18:00:00', 0),
(1, '09:00:00', '19:00:00', 1),
(2, '09:00:00', '19:00:00', 1),
(3, '09:00:00', '19:00:00', 1),
(4, '09:00:00', '19:00:00', 1),
(5, '09:00:00', '19:00:00', 1),
(6, '09:00:00', '18:00:00', 1);

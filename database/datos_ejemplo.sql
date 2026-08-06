-- Datos de Ejemplo para el Sistema de Reservas
-- Base de Datos: estudio_tatuajes

-- Insertar Servicios de Ejemplo (si no existen)
INSERT INTO `servicios` (`nombre`, `descripcion`, `precio`, `duracion_minutos`, `categoria`, `link_pago`, `activo`) VALUES
('Tatuaje Pequeño', 'Tatuaje de hasta 5cm. Ideal para diseños minimalistas y delicados.', 150000.00, 60, 'Tatuajes', 'https://ejemplo.com/pago/tatuaje-pequeno', 1),
('Tatuaje Mediano', 'Tatuaje de 5cm a 15cm. Perfecto para diseños con más detalle.', 300000.00, 120, 'Tatuajes', 'https://ejemplo.com/pago/tatuaje-mediano', 1),
('Tatuaje Grande', 'Tatuaje de más de 15cm. Para diseños complejos y elaborados.', 500000.00, 180, 'Tatuajes', 'https://ejemplo.com/pago/tatuaje-grande', 1),
('Perforación Simple', 'Una perforación en oreja, nariz o labio. Incluye joya básica.', 50000.00, 30, 'Perforaciones', 'https://ejemplo.com/pago/perforacion-simple', 1),
('Perforación Múltiple', 'Hasta 3 perforaciones en una sesión. Incluye joyas básicas.', 120000.00, 45, 'Perforaciones', 'https://ejemplo.com/pago/perforacion-multiple', 1)
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

-- Insertar Horarios de Operación (si no existen)
INSERT INTO `horarios` (`dia_semana`, `hora_apertura`, `hora_cierre`, `activo`) VALUES
(0, '10:00:00', '18:00:00', 0), -- Domingo cerrado
(1, '10:00:00', '20:00:00', 1), -- Lunes
(2, '10:00:00', '20:00:00', 1), -- Martes
(3, '10:00:00', '20:00:00', 1), -- Miércoles
(4, '10:00:00', '20:00:00', 1), -- Jueves
(5, '10:00:00', '20:00:00', 1), -- Viernes
(6, '11:00:00', '18:00:00', 1)  -- Sábado
ON DUPLICATE KEY UPDATE `hora_apertura` = VALUES(`hora_apertura`), `hora_cierre` = VALUES(`hora_cierre`);

-- Insertar Reservas de Ejemplo
-- Nota: Ajusta las fechas según necesites
INSERT INTO `reservas` (`id`, `servicio_id`, `nombre_cliente`, `telefono`, `correo`, `fecha`, `hora_inicio`, `hora_fin`, `estado`, `estado_pago`, `notificacion_correo_enviada`, `notificacion_whatsapp_enviada`, `evento_calendario_creado`, `mensaje`) VALUES
('RES-20241220-A1B2C3', 2, 'María González', '+57 300 123 4567', 'maria@ejemplo.com', '2024-12-20', '14:00:00', '16:00:00', 'confirmada', 'pagado', 1, 1, 1, 'Cliente prefiere diseño en blanco y negro'),
('RES-20241220-D4E5F6', 4, 'Carlos Ramírez', '+57 301 234 5678', 'carlos@ejemplo.com', '2024-12-20', '16:00:00', '16:30:00', 'pendiente', 'pendiente', 1, 0, 0, ''),
('RES-20241221-G7H8I9', 3, 'Ana Martínez', '+57 302 345 6789', 'ana@ejemplo.com', '2024-12-21', '10:00:00', '13:00:00', 'confirmada', 'pagado', 1, 1, 1, 'Primera sesión de manga completa'),
('RES-20241221-J1K2L3', 1, 'Pedro López', '+57 303 456 7890', 'pedro@ejemplo.com', '2024-12-21', '15:30:00', '16:30:00', 'pendiente', 'pendiente', 1, 0, 0, ''),
('RES-20241222-M4N5O6', 5, 'Laura Sánchez', '+57 304 567 8901', 'laura@ejemplo.com', '2024-12-22', '11:00:00', '11:45:00', 'confirmada', 'pagado', 1, 1, 1, '3 perforaciones en oreja derecha')
ON DUPLICATE KEY UPDATE `nombre_cliente` = VALUES(`nombre_cliente`);

-- Insertar Notificaciones de Ejemplo
INSERT INTO `notificaciones` (`reserva_id`, `tipo`, `estado`, `mensaje`) VALUES
('RES-20241220-A1B2C3', 'email', 'enviado', 'Confirmación de reserva enviada a maria@ejemplo.com'),
('RES-20241220-A1B2C3', 'whatsapp', 'enviado', 'Notificación WhatsApp enviada a +57 300 123 4567'),
('RES-20241220-A1B2C3', 'calendario', 'enviado', 'Evento de calendario creado'),
('RES-20241220-D4E5F6', 'email', 'enviado', 'Confirmación de reserva enviada a carlos@ejemplo.com'),
('RES-20241221-G7H8I9', 'email', 'enviado', 'Confirmación de reserva enviada a ana@ejemplo.com'),
('RES-20241221-G7H8I9', 'whatsapp', 'enviado', 'Notificación WhatsApp enviada a +57 302 345 6789')
ON DUPLICATE KEY UPDATE `estado` = VALUES(`estado`);

# 💈 Sistema de Reservas para Estudio de Tatuajes

Sistema web completo desarrollado en **PHP** con base de datos **MySQL**, diseñado para estudios de tatuajes y perforaciones. Permite a los clientes reservar servicios, seleccionar fecha y hora, y recibir confirmaciones automáticas.

## 🚀 Características

- ✅ **Reservas en línea** con selección de fecha y hora
- ✅ **Gestión de servicios** (CRUD completo)
- ✅ **Cálculo automático** de horarios disponibles
- ✅ **Detección de conflictos** para evitar doble reserva
- ✅ **Panel administrativo** completo
- ✅ **Configuración de horarios** por día de la semana
- ✅ **Diseño responsive** con TailwindCSS
- ✅ **Base de datos MySQL** con PDO
- ✅ **Sistema de notificaciones** (preparado para email, WhatsApp, calendario)

## 📋 Requisitos

- PHP 8.0 o superior
- MySQL 8.0 o superior
- XAMPP, WAMP, LAMP o servidor similar
- Navegador web moderno

## 🔧 Instalación

### 1. Clonar o descargar el proyecto

Coloca los archivos en la carpeta `htdocs` de XAMPP (o la carpeta correspondiente de tu servidor).

### 2. Crear la base de datos

1. Abre phpMyAdmin (http://localhost/phpmyadmin)
2. Crea una nueva base de datos llamada `estudio_tatuajes`
3. Selecciona la base de datos
4. Ve a la pestaña "SQL"
5. Ejecuta el contenido del archivo `database/schema.sql`
6. (Opcional) Ejecuta el archivo `database/datos_ejemplo.sql` para insertar datos de prueba

### 3. Configurar la conexión

Edita el archivo `includes/config.php` y ajusta las credenciales de tu base de datos:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'estudio_tatuajes');
define('DB_USER', 'root');
define('DB_PASS', ''); // Tu contraseña de MySQL
```

### 4. Acceder al sistema

- **Sitio web público:** http://localhost/tu-carpeta/
- **Panel administrativo:** http://localhost/tu-carpeta/admin/dashboard.php

## 📁 Estructura del Proyecto

```
proyecto-tatuajes/
│
├── index.php                 # Página principal con servicios
├── reserva.php              # Formulario de reserva
├── confirmar_reserva.php    # Confirmación de reserva
│
├── includes/
│   ├── config.php           # Configuración del sistema
│   ├── db.php               # Conexión a base de datos
│   └── funciones.php        # Funciones auxiliares
│
├── admin/
│   ├── dashboard.php        # Panel de control
│   ├── servicios.php        # Gestión de servicios
│   ├── reservas.php         # Gestión de reservas
│   └── horarios.php         # Configuración de horarios
│
├── database/
│   ├── schema.sql           # Estructura canonica de la base de datos
│   ├── migracion_v2.sql     # Migracion idempotente para bases existentes
│   └── datos_ejemplo.sql    # Datos de prueba
│
└── logs/
    └── sistema.log          # Log de eventos del sistema
```

## 🗄️ Estructura de la Base de Datos

### Tabla: servicios
- Almacena los servicios ofrecidos (tatuajes, perforaciones, etc.)
- Campos: id, nombre, descripcion, duracion, precio, link_pago, activo

### Tabla: reservas
- Almacena todas las reservas de clientes
- Campos: id, servicio_id, cliente_nombre, cliente_email, cliente_telefono, fecha, hora_inicio, hora_fin, estado, estado_pago, notas

### Tabla: horarios
- Define los horarios de operación por día de la semana
- Campos: id, dia_semana (0-6), hora_apertura, hora_cierre, activo

### Tabla: notificaciones
- Log de notificaciones enviadas
- Campos: id, reserva_id, tipo, destinatario, estado, mensaje_error

## 🎨 Uso del Sistema

### Para Clientes

1. Visita la página principal
2. Selecciona un servicio
3. Elige fecha y hora disponible
4. Completa tus datos personales
5. Confirma la reserva
6. Procede al pago (si aplica)

### Para Administradores

1. Accede al panel admin
2. **Dashboard:** Ver estadísticas y reservas recientes
3. **Servicios:** Crear, editar o eliminar servicios
4. **Reservas:** Ver y gestionar todas las reservas
5. **Horarios:** Configurar horarios de atención

## 🔐 Seguridad

- ✅ Uso de PDO con prepared statements
- ✅ Sanitización de datos de entrada
- ✅ Validación en cliente y servidor
- ✅ Protección contra SQL injection
- ✅ Manejo seguro de sesiones

## 📝 Notas Importantes

- Las notificaciones por email y WhatsApp requieren configuración adicional en `includes/config.php`
- El sistema usa la zona horaria `America/Bogota` por defecto
- Los logs se guardan en la carpeta `logs/`
- En producción, desactiva los errores de PHP en `includes/config.php`

## 🛠️ Próximas Mejoras

- [ ] Sistema de autenticación para administradores
- [ ] Integración completa con APIs de notificaciones
- [ ] Recordatorios automáticos 24h antes
- [ ] Portal de clientes para gestionar sus citas
- [ ] Reportes y gráficos avanzados
- [ ] Exportación de datos a Excel/PDF

## 👨‍💻 Desarrollado por

**Andrés Soto**  
Sistema de reservas completo en PHP + MySQL con automatizaciones y notificaciones inteligentes.

## 📄 Licencia

Este proyecto es de código abierto y está disponible bajo la licencia MIT.

---

¿Necesitas ayuda? Revisa los logs en `logs/sistema.log` para información de depuración.

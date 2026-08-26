# Revisión: Notificaciones de WhatsApp y Correo al Crear Reserva

**Fecha:** 2026-08-25
**Alcance:** Flujo de notificación cuando el cliente confirma una reserva (formulario público → `confirmar_reserva.php` → `notificaciones/enviar_notificaciones.php`)

---

## 1. Flujo actual

Cuando el cliente envía el formulario de reserva (`confirmar_reserva.php:130`):

1. Se crea la reserva en BD (`crearReserva`).
2. Se llama `enviarTodasNotificaciones()` (`confirmar_reserva.php:146`), que ejecuta **sincrónicamente** dentro del mismo request:
   - `enviarEmail($reserva)` → correo al **cliente**
   - `enviarWhatsApp($reserva)` → WhatsApp al **administrador**
   - `crearEventoCalendario($reserva)` → Google Calendar o ICS
3. Se actualizan los flags `notificacion_correo_enviada`, `notificacion_whatsapp_enviada`, `evento_calendario_creado` en la tabla `reservas` (`confirmar_reserva.php:148-160`).
4. Se registra cada intento en la tabla `notificaciones`.

**Nota:** el fallo de una notificación NO bloquea la reserva (try/catch interno). Bien.

---

## 2. WhatsApp (`enviarWhatsApp` — `enviar_notificaciones.php:168`)

### 2.1 BUG: el cliente NUNCA recibe el WhatsApp
El mensaje para el cliente se construye (`$mensajeCliente`, líneas 188-197), pero **nunca se envía**. Solo se hace la petición cURL al número del administrador:

```php
$dataAdmin = [
    "number" => $config['numero_prueba'], // Tu número para recibir notificaciones
    "text" => $mensajeAdmin
];
```

`$mensajeCliente` es código muerto. El teléfono del cliente se limpia (línea 185) pero no se usa para ningún envío. Decisión a tomar: ¿el cliente debería recibir confirmación por WhatsApp o solo el admin? Hoy solo el admin.

### 2.2 "numero_prueba" es en realidad el número del admin
`configuracion_andycode.php:12` mapea `numero_prueba` a `WHATSAPP_PHONE` (número del estudio). El nombre es engañoso y sugiere config temporal. Conviene renombrar a `numero_admin`.

### 2.3 Sin código de país en el teléfono del cliente
Se limpia a solo dígitos (`preg_replace('/[^0-9]/', '')`) pero no se agrega prefijo de país (57). Si algún día se envía al cliente, cualquier número sin prefijo fallará.

### 2.4 Solo acepta HTTP 201 como éxito
Si Evolution API devuelve `200` o `202` (respuestas válidas en otras configuraciones), se trata como fallo. Específico de Evolution OK, pero frágil.

### 2.5 SSL deshabilitado
`CURLOPT_SSL_VERIFYPEER => false` (línea 233). Inseguro — deja el envío expuesto a MITM. El API base es HTTPS; se puede y debe verificar.

### 2.6 Envío síncrono con timeout de 15s
El request del usuario puede colgarse hasta 15 segundos si Evolution API está lenta (la instancia está en Render, los cold starts son comunes). Sumado al email y calendario, la confirmación de reserva puede demorar bastante.

### 2.7 Config incompleta en `.env`
`WHATSAPP_INSTANCE_KEY` y `WHATSAPP_API_BASE_URL` **no están definidas en `includes/config.php`**. `configuracion_andycode.php` usa `defined()` y cae en defaults hardcodeados (`ANDYCODE` y la URL de Render). No se pueden configurar por `.env`.

### 2.8 Inconsistencia con `defined()`
`configuracion_andycode.php:8` y `:12` usan `WHATSAPP_API_KEY` y `WHATSAPP_PHONE` **sin** `defined()`, a diferencia de las líneas 6 y 10. Funciona solo porque incluye `config.php` primero, pero es frágil.

### 2.9 Sin reintentos
Si la API falla, queda registrado como `fallido` en `notificaciones` y listo. No hay reintento automático ni cola.

---

## 3. Correo (`enviarEmail` — `enviar_notificaciones.php:48`)

### 3.1 El admin nunca recibe correo vía SMTP
`enviarEmail` solo envía al **cliente** (`$reserva['correo']`, línea 56). El correo al administrador **solo existe en el fallback local** (`guardarCorreoLocal` crea `admin_reserva_*.html` y `cliente_reserva_*.html`). Si SMTP está configurado y funciona, el admin no recibe ninguna notificación por correo de la nueva reserva. Asimétrico con WhatsApp, donde solo recibe el admin.

### 3.2 Placeholders sin reemplazar en el correo al cliente
El email al cliente dice literalmente `[Tu dirección aquí]` y `[Tu teléfono aquí]` (`enviar_notificaciones.php:124-125` y `158-159`). No existen constantes `DIRECCION` / `TELEFONO` en `config.php`. Se envían datos falsos al cliente.

### 3.3 Doble registro en `notificaciones` (modo local)
Cuando cae al fallback local se registra DOS veces:
1. `guardarCorreoLocal` → `registrarNotificacion(..., 'guardado', ...)` (`guardar_correos_local.php:41`)
2. `enviarEmail` → `registrarNotificacion(..., 'guardado', ...)` (`enviar_notificaciones.php:68`)

Resultado: 2 filas duplicadas por correo en la tabla `notificaciones`.

### 3.4 Flag `notificacion_correo_enviada = 1` aunque NO se envió
En modo local, `enviarEmail` retorna `true` (porque "guardó" los HTML) y `confirmar_reserva.php` marca el flag como enviado. La semántica es incorrecta: el correo quedó guardado, no enviado.

### 3.5 En XAMPP sin SMTP nunca sale un correo real
Si `SMTP_USER`/`SMTP_PASS` están vacíos (default en `.env`), todo queda como HTML en `correos_guardados/` y el admin debe enviar manualmente desde `ver_correos.php`. Es un fallback aceptable para desarrollo, pero en producción no debería existir este camino.

### 3.6 Detalles menores
- El HTML del email no declara `<meta charset>` (PHPMailer compensa con `CharSet = 'UTF-8'`, pero conviene declararlo).
- Asunto sin acentos: `"Confirmacion de Reserva"`.
- `enviar_correo_manual.php` (SendGrid) tiene API key hardcodeada vacía — código muerto, no se usa en el flujo.

---

## 4. BUG en el flujo de datos

`confirmar_reserva.php:132-143` construye `$datos_notificacion` **sin** el campo `mensaje` (notas del cliente), aunque la reserva sí lo guarda en BD.

Pero los templates lo usan:
- WhatsApp admin: `$reserva['mensaje']` (`enviar_notificaciones.php:210-212`)
- Correo admin local: `$reserva['mensaje']` (`guardar_correos_local.php:103, 132-133`)

**Resultado: las notas del cliente NUNCA llegan a ninguna notificación.** Fix de 1 línea: agregar `'mensaje' => $notas` al array.

---

## 5. Seguridad

| Archivo | Riesgo |
|---|---|
| `ver_correos.php` | **Público, sin autenticación.** Cualquiera ve la lista de correos guardados (IDs de reserva, fechas, tamaños). Los links de descarga apuntan a `correos_guardados/` que SÍ está bloqueado por `.htaccess` (403 en Apache), pero la lista en sí filtra metadatos de reservas. |
| `probar_notificaciones.php` | **Público, sin autenticación.** Cualquiera que conozca la URL dispara WhatsApps reales al número del admin y genera correos/eventos de prueba. Vector de abuso/spam. |
| `guardar_correos_local.php?ver_correos=1` | **Público.** Misma página de listado sin auth. |
| `correos_guardados/.htaccess` | OK en Apache (`Require all denied`). PERO si se sirve con el server interno de PHP (`php -S`), el `.htaccess` **no aplica** y los HTML con datos de clientes quedan expuestos. |

Los scripts de `notificaciones/` no tienen ningún check de sesión de admin (`grep` de `sesionValida`/`session_start` no encontró nada en la carpeta).

---

## 6. Recomendaciones (por prioridad)

### Críticas
1. **Pasar `'mensaje' => $notas` en `$datos_notificacion`** (`confirmar_reserva.php:132`). Fix de 1 línea.
2. **Autenticar** `ver_correos.php`, `probar_notificaciones.php`, `enviar_correo_manual.php` y el modo `?ver_correos=1` (reusar el login de admin existente; borrar o mover fuera de `public/` si aplica).
3. **Definir comportamiento del WhatsApp al cliente**: hoy se construye el mensaje pero no se envía. Enviar al cliente (con prefijo de país) o eliminar el código muerto y documentar que solo el admin recibe WhatsApp.

### Importantes
4. **Email al admin vía SMTP** cuando SMTP está activo (segundo `addAddress`/`send` en `enviarCorreoReal`, o un segundo llamado con el template `crearCorreoAdministrador`).
5. **Reemplazar placeholders** `[Tu dirección aquí]` / `[Tu teléfono aquí]` por constantes desde `.env`.
6. **Corregir doble registro `guardado`** (registrar solo en un lugar).
7. **Flag semántico**: si se guardó localmente, marcar `notificacion_correo_enviada = 0` o agregar estado intermedio.
8. **Habilitar verificación SSL** (`CURLOPT_SSL_VERIFYPEER => true`) y aceptar cualquier 2xx.
9. **Mover `WHATSAPP_INSTANCE_KEY` y `WHATSAPP_API_BASE_URL` a `config.php`** (leibles desde `.env`), y usar `defined()` consistente en `configuracion_andycode.php`.

### Mejoras de arquitectura
10. **Procesar notificaciones fuera del request** (cron o cola que lea `notificaciones` con estado `pendiente` y reintente). Hoy todo es síncrono: email + WhatsApp (15s timeout) + calendario dentro del submit del cliente.
11. **Retry automático**: la tabla `notificaciones` ya existe y tiene estados — un script de reintento para `fallido`/`pendiente` es directo.
12. Renombrar `numero_prueba` → `numero_admin` en `configuracion_andycode.php` y `.env`.
13. Agregar `<meta charset="UTF-8">` al HTML del email.

---

## 7. Resumen ejecutivo

| Aspecto | Estado |
|---|---|
| Correo al cliente | ✅ Funciona vía SMTP; fallback local en XAMPP |
| Correo al admin | ❌ Solo existe en modo local (HTML manual); nunca por SMTP |
| WhatsApp al admin | ✅ Funciona (Evolution API → `WHATSAPP_PHONE`) |
| WhatsApp al cliente | ❌ Nunca se envía (código muerto) |
| Notas del cliente en notificaciones | ❌ BUG: no se pasan en `$datos_notificacion` |
| Scripts de notificaciones protegidos | ❌ Públicos sin autenticación |
| Reintentos / cola | ❌ No hay; todo síncrono en el request |

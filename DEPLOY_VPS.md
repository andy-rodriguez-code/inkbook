# Guía de Deploy con EasyPanel — Inkbook (Sistema de Reservas)

Guía paso a paso para montar el proyecto en un VPS con **EasyPanel** (panel que orquesta Docker + Caddy).

> Esta versión **reemplaza** la guía bare-metal (Apache/MySQL manual). Con EasyPanel todo corre en contenedores: Caddy hace de proxy con SSL automático, y cada "servicio" es un contenedor.

---

## 0. Cómo queda la arquitectura en EasyPanel

```
Internet
   │
   ▼
Caddy (EasyPanel) ── HTTPS automático con Let's Encrypt ──► Servicio "app" (Apache + PHP 8.2, imagen Dockerfile de producción)
                                                              │
                                                              ▼
                                                    Servicio "mysql" (MySQL 8)
```

- **Un proyecto** EasyPanel `inkbook` con **2 servicios**:
  - `app`: aplicación PHP + Apache, construida desde GitHub con el `Dockerfile` (versión de producción).
  - `mysql`: base de datos MySQL 8 (plantilla de EasyPanel).
- La configuración NO usa archivo `.env`: las variables se setean en el panel (variables de entorno del contenedor) — el código las lee con `getenv()`, exactamente igual que si vinieran del `.env`.
- Los archivos de runtime (logs, correos guardados, token de Google Calendar) viven en **volúmenes** que persisten entre deploys.

---

## 1. Cambios en el repo que ya quedaron listos (NO tocar en el server)

Antes de subir a GitHub, este proyecto ya fue adaptado para EasyPanel. Subí estos cambios con git:

| Archivo | Qué hace |
|---|---|
| `Dockerfile` | **Reemplazado por la versión de producción.** Imagen multi-stage: compila el frontend React con Node 22 y sirve con Apache + PHP 8.2 (extensiones `pdo_mysql`, `curl`, `mbstring`, `zip`, `xml` + `unzip` para Composer, `mod_rewrite`, `AllowOverride All`) |
| `.dockerignore` | **Nuevo.** Evita que el `.env` local (con tus credenciales), `.git`, `node_modules`, `vendor`, logs y docs terminen dentro de la imagen |
| `.htaccess` | **Actualizado.** (1) La redirección HTTPS ahora respeta `X-Forwarded-Proto` — sin esto, detrás de Caddy entra en **loop infinito de redirección**. (2) Bloquea `.env`, `.git`, `database/`, `includes/`, `logs/`, `vendor/`, etc. |
| `.gitignore` | **Actualizado.** `composer.lock` ya no se ignora: ahora se commitea y los builds del server son reproducibles (instalan exactamente las mismas versiones) |

Verificá que estén commitheados y pusheados a `main` antes de seguir.

```bash
git add .htaccess .dockerignore Dockerfile .gitignore composer.lock DEPLOY_VPS.md
git commit -m "fix: Dockerfile de produccion (zip/unzip para composer, build frontend, mod_rewrite)"
git push origin main
```

---

## 2. Requisitos previos

- VPS con EasyPanel instalado (o cuenta en app.easypanel.io apuntando a tu VPS).
- Un dominio con registro **A** apuntando a la IP del VPS (ej: `pabontattoo.com`).
- El repo en GitHub (público, o privado con tu cuenta conectada a EasyPanel).
- RAM: con 1 GB alcanza, pero el build de `npm run build` anda más cómodo con 2 GB (EasyPanel deja limitar memoria por servicio).

---

## 3. Crear el proyecto

1. En EasyPanel: **Projects → Create Project** → nombre `inkbook`.
2. Entrá al proyecto. Ahora hay que agregar 2 servicios (primero la BD, después la app).

---

## 4. Servicio 1: MySQL (plantilla Database)

1. En el proyecto, **Add Service → Database → MySQL** (versión 8.x).
2. Nombre del servicio: `mysql` (importante: este nombre es el **host interno** que usará la app).
3. En la configuración de la BD seteá:
   - **Database name**: `estudio_tatuajes`
   - **Database user**: `inkbook`
   - **Password**: una contraseña fuerte (anotala, la vas a usar en el paso 6)
   - **Root password**: otra contraseña fuerte
4. Esperá a que quede `Running`.

> El hostname interno del contenedor de BD es el **nombre del servicio** (`mysql`). Los contenedores del mismo proyecto se ven entre sí por ese nombre. No se expone ningún puerto al exterior (más seguro).

---

## 5. Servicio 2: la aplicación (Application + Dockerfile)

1. **Add Service → Application**.
2. Pestaña **Source / Git**:
   - Repository: `https://github.com/TU_USUARIO/TU_REPO.git`
   - Branch: `main`
   - Auto Deploy: **On** (para que cada push actualice solo).
3. Pestaña **Build**:
   - Build method: **Dockerfile**
   - Dockerfile path: dejalo vacío (usa el `Dockerfile` de la raíz, que ya es la versión de producción — el viejo fue reemplazado)
4. Pestaña **Ports / Domains**:
   - Container port: `80` (el `EXPOSE` de la imagen).
   - Todavía NO agregues el dominio — primero el build.
5. Pestaña **Advanced → Environment**: agregá TODAS las variables del paso 6.
6. **Deploy**. Esperá el build (descarga base, `npm ci`, build del frontend, `composer install`). Tarda unos minutos la primera vez.

---

## 6. Variables de entorno del servicio `app` (reemplazan al `.env`)

En EasyPanel: servicio `app` → **Advanced → Environment Variables**. Agregá estas (los nombres coinciden exactamente con los que lee `config.php`):

```ini
# Base de Datos (host = nombre del servicio MySQL)
DB_HOST=mysql
DB_NAME=estudio_tatuajes
DB_USER=inkbook
DB_PASS=LA_PASSWORD_QUE_PUSISTE_EN_MYSQL
DB_CHARSET=utf8mb4

# Sistema
SITE_NAME=Pabon Company
SITE_URL=https://pabontattoo.com
ADMIN_EMAIL=tu@email.com

# Estudio (aparecen en el correo de confirmación al cliente)
DIRECCION=Calle 123 #45-67, Bogota
TELEFONO=+57 300 000 0000

# SMTP (Gmail App Password - ver seccion 13.1)
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=
SMTP_PASS=
SMTP_FROM_EMAIL=
SMTP_FROM_NAME=Pabon Company

# WhatsApp (Evolution API - ver seccion 13.2)
WHATSAPP_ENABLED=false
WHATSAPP_API_KEY=
WHATSAPP_PHONE=
WHATSAPP_INSTANCE_KEY=ANDYCODE
WHATSAPP_API_BASE_URL=https://evolution-api-1-mu1f.onrender.com
WHATSAPP_PHONE_PREFIX=57

# Google Calendar (opcional - ver seccion 13.3)
CALENDAR_ENABLED=false
GOOGLE_CALENDAR_ID=

# Debug: SIEMPRE false en produccion
APP_DEBUG=false
```

Reglas importantes:

- **`SITE_URL` sin barra final** (el middleware de login construye `SITE_URL/admin/login.php`).
- No hace falta `ADMIN_PASSWORD_HASH`: el login usa la tabla `usuarios` (paso 8). Dejalo solo si querés el fallback.
- Los valores son strings planas; nada de comillas (en EasyPanel no se parsean como el `.env`).
- Si más adelante cambiás una variable, hay que **redeployar** el servicio para que tome efecto.

---

## 7. Volúmenes (persistencia entre deploys)

Cada vez que se redeploya, el contenedor se recrea y **todo lo que esté fuera de un volumen se pierde**. Montá estos:

En el servicio `app` → **Storage / Mounts**:

| Path en el contenedor | Para qué |
|---|---|
| `/var/www/html/logs` | `sistema.log` y `rate_limit.json` |
| `/var/www/html/notificaciones/correos_guardados` | Correos HTML del fallback local (cuando SMTP falla) |
| `/var/www/html/includes/google-credentials` | Token de Google Calendar (solo si lo usás; opcional) |

> Nota: los volúmenes toman los permisos de la imagen al primer montaje (el Dockerfile hace `chown www-data`). Si ves errores de escritura, abrí la **Terminal** del servicio y corré `chown -R www-data:www-data /var/www/html/logs /var/www/html/notificaciones/correos_guardados`.

---

## 8. Importar el esquema de la BD y crear el admin

El build de la imagen ya corre con el código adentro. Hacelo desde la **Terminal del servicio `app`** (botón Terminal en el servicio):

### 8.1 Instalar el cliente MySQL dentro del contenedor (una sola vez por build)

```bash
apt-get update && apt-get install -y default-mysql-client
```

### 8.2 Importar el esquema

```bash
mysql -h mysql -u inkbook -p'LA_PASSWORD' estudio_tatuajes < database/schema.sql
```

Opcional, datos de ejemplo (servicios y horarios de muestra):

```bash
mysql -h mysql -u inkbook -p'LA_PASSWORD' estudio_tatuajes < database/datos_ejemplo.sql
```

### 8.3 Crear el usuario administrador

Generá el hash de tu contraseña:

```bash
php -r "echo password_hash('TU_PASSWORD_SEGURA', PASSWORD_BCRYPT);"
```

Insertá el usuario:

```bash
mysql -h mysql -u inkbook -p'LA_PASSWORD' estudio_tatuajes -e "INSERT INTO usuarios (email, password, nombre, rol) VALUES ('admin@tudominio.com', 'PEGA_AQUI_EL_HASH', 'Administrador', 'admin');"
```

> Si borrás el volumen de la BD o la recreás de cero, este paso se repite (los datos quedan en el volumen de MySQL, no en el contenedor de la app).

---

## 9. Dominio + SSL

1. Servicio `app` → pestaña **Domains**.
2. Agregá `pabontattoo.com` (y `www.pabontattoo.com` si querés) → **Port 80**.
3. EasyPanel genera el certificado Let's Encrypt solo (Caddy) y redirige HTTP → HTTPS en el edge.
4. El `.htaccess` del repo ya es proxy-aware: NO va a haber loop de redirección.

---

## 10. Checklist de verificación

1. **Deploy verde**: en Deployments no hay errores de build.
2. **Frontend**: `https://pabontattoo.com` carga el SPA de React.
3. **Rutas SPA**: `https://pabontattoo.com/reservar/1` carga el formulario (si da 404 de Apache, revisá que el deploy use el `Dockerfile` actualizado — el viejo no habilita `AllowOverride`).
4. **Admin**: `https://pabontattoo.com/admin/login.php` → login con el usuario del paso 8.3 → redirige a `/admin/dashboard`.
5. **BD**: desde el panel admin creá/ver servicios → persisten (conexión `DB_HOST=mysql` OK).
6. **Reserva de prueba**: completá una reserva completa y revisá el log:
   - Terminal del servicio `app` → `tail -f /var/www/html/logs/sistema.log` → debe decir "Reserva creada exitosamente".
7. **Fallback de correo**: si SMTP está vacío, en `notificaciones/correos_guardados/` se generan los 2 HTML (cliente + admin).
8. **Seguridad**: 
   - `https://pabontattoo.com/database/schema.sql` → **403** (bloqueado por el `.htaccess`).
   - `https://pabontattoo.com/logs/sistema.log` → **403**.
   - `https://pabontattoo.com/.env` → 404/403 (el `.env` ni siquiera entra a la imagen por el `.dockerignore`).
9. **Persistencia**: redeployá el servicio y verificá que `logs/sistema.log` conserva las entradas viejas (volumen OK).

---

## 11. Actualizaciones (deploy continuo)

Con **Auto Deploy** activo, el flujo es:

```bash
# LOCAL: commitear y pushear
git add .
git commit -m "feat: ..."
git push origin main
```

EasyPanel detecta el push, rebuilda la imagen y redeploya solo. Nada más.

Casos que requieren pasos extra después del deploy:

| Cambio | Extra |
|---|---|
| Nuevo volumen o path nuevo de runtime | Montarlo en Storage y redeployar |
| Cambio en variables de entorno | Editarlas y redeployar |
| Migración de BD (SQL nuevo) | Correrlo en la Terminal del servicio `app` |
| `composer.json` cambió | El build ya hace `composer install` — nada extra |

---

## 12. Backups

### BD (recomendado: la función nativa de EasyPanel)

El servicio MySQL de EasyPanel tiene pestaña **Backup**: programá backups diarios (idealmente a S3 o storage externo, no solo local).

### Manual (alternativa)

Desde la Terminal del servicio `mysql`:

```bash
mysqldump -u inkbook -p'LA_PASSWORD' estudio_tatuajes > /backup_$(date +%F).sql
```

> El script `database/backup.sh` del repo sigue útil si algún día corrés la BD en un server propio, pero en EasyPanel usá el backup nativo.

---

## 13. Notificaciones en producción

### 13.1 Email (Gmail SMTP)

1. Activá 2FA en la cuenta de Gmail → **App Passwords** → generá una app password.
2. En el servicio `app` → Environment: `SMTP_USER=tu@gmail.com`, `SMTP_PASS=APP_PASSWORD` (16 chars, sin espacios), `SMTP_FROM_EMAIL=tu@gmail.com`.
3. Redeploy.
4. Probá desde la Terminal: `php notificaciones/probar_notificaciones.php` (con WHATSAPP/calendario apagados solo testea email).

Comportamiento: el cliente recibe confirmación y `ADMIN_EMAIL` recibe el aviso de nueva reserva. Si SMTP falla, cae al fallback local (HTML en el volumen) sin romper la reserva.

### 13.2 WhatsApp (Evolution API)

Environment del servicio `app`:

- `WHATSAPP_ENABLED=true`
- `WHATSAPP_API_KEY` = tu apikey
- `WHATSAPP_PHONE` = número del admin con prefijo (`573000000000`)
- `WHATSAPP_INSTANCE_KEY` = instancia (default `ANDYCODE`)
- `WHATSAPP_API_BASE_URL` = URL de tu Evolution API
- `WHATSAPP_PHONE_PREFIX=57`

La app envía por HTTPS con SSL verificado (extensión `curl` ya está en la imagen). Probá con `php notificaciones/probar_notificaciones.php` desde la Terminal y mirá `logs/sistema.log`.

### 13.3 Google Calendar (opcional)

1. Environment: `CALENDAR_ENABLED=true` + `GOOGLE_CALENDAR_ID`.
2. Subí tus credenciales OAuth al volumen `/var/www/html/includes/google-credentials` (vía la Terminal del servicio: creá el archivo con `cat > /var/www/html/includes/google-credentials/... << 'EOF'` y pegá el JSON).

---

## 14. Troubleshooting específico de EasyPanel

| Síntoma | Causa probable | Solución |
|---|---|---|
| Build falla: `zip extension and unzip/7z commands are both missing` | Dockerfile viejo (sin `unzip` ni ext `zip`) | Verificá que el repo tiene el `Dockerfile` actualizado (paso 1) y redeployá |
| Pantalla en blanco y en consola `MIME type of text/html` en el module script | Apache no encuentra `/assets/*` del build y sirve `index.html` | El `.htaccess` ya mapea `/assets/` → `frontend/dist/assets/`; si persiste, verificá que el deploy tiene el `.htaccess` actual |
| Loop infinito de redirección al entrar | `.htaccess` viejo sin condición `X-Forwarded-Proto` | Verificá que el repo tiene el `.htaccess` actualizado (paso 1) y redeployá |
| 404 en `/reservar/1` pero la raíz carga | Apache con `AllowOverride None` (Dockerfile viejo) | Deploy con el `Dockerfile` actual (paso 1) |
| "Connection refused" / error de BD | `DB_HOST` mal (no es `localhost` en Docker) | `DB_HOST=mysql` (nombre del servicio de BD, mismo proyecto) |
| Correos/logs desaparecen en cada deploy | Falta montar volúmenes | Paso 7 |
| Error de permisos al escribir en volumen | Volumen con dueño incorrecto | Terminal: `chown -R www-data:www-data /var/www/html/logs /var/www/html/notificaciones/correos_guardados` |
| WhatsApp `fallido` con error de cURL | Imagen vieja sin ext `curl` | Usar el `Dockerfile` actual (la tiene) |
| Build falla en `npm run build` por memoria | RAM insuficiente en el build | Subí el memory limit del servicio, o build local y subí `frontend/dist` |
| El `.env` local no existe en el server | Es correcto: está gitignoreado y excluido por `.dockerignore` | La config va por Environment Variables (paso 6) |
| Cambios de env no se aplican | Variables se leen al arrancar el proceso | Editá y **redeployá** el servicio |
| BD se perdió al recrear el servicio | El servicio se borró con su volumen | Usá los backups del paso 12; NO borres el volumen de MySQL |

---

## 15. Alternativa: servicio Docker Compose (opcional)

Si preferís un solo servicio con compose, podés usar el `docker-compose.yml` del repo PERO ajustándolo para producción (hoy está en modo desarrollo: `APP_DEBUG=true`, MySQL `root/root`, puerto 8080, sin build del frontend). En ese caso: agregá el build multi-stage al compose, variables reales, volúmenes y dominio en puerto 80. Para la mayoría de los casos, el camino de esta guía (2 servicios: `app` + `mysql`) es más simple y más fácil de mantener.

---

## 16. Resumen rápido de órdenes

1. Push del repo con los archivos nuevos (`Dockerfile` de producción, `.dockerignore`, `.htaccess`, `composer.lock`).
2. Proyecto EasyPanel `inkbook`.
3. Servicio `mysql` (plantilla Database) → BD `estudio_tatuajes`, user `inkbook`.
4. Servicio `app` (Application, Dockerfile default, puerto 80) + Environment Variables (paso 6) + Volúmenes (paso 7) → Deploy.
5. Terminal del servicio `app`: importar `schema.sql` + crear usuario admin (paso 8).
6. Dominio + SSL automático (paso 9).
7. Checklist (paso 10) + notificaciones (paso 13).

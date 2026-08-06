# Credenciales de Google Calendar

Esta carpeta debe contener el archivo `service-account.json` con las credenciales de la cuenta de servicio de Google.

## Pasos para obtener el archivo:

1. Ve a [Google Cloud Console](https://console.cloud.google.com/)
2. Crea un proyecto o selecciona uno existente
3. Habilita Google Calendar API
4. Crea una cuenta de servicio
5. Genera una clave JSON
6. Descarga el archivo y renómbralo a `service-account.json`
7. Colócalo en esta carpeta

## Estructura del archivo JSON:

El archivo debe tener esta estructura:

```json
{
  "type": "service_account",
  "project_id": "tu-proyecto-id",
  "private_key_id": "tu-private-key-id",
  "private_key": "-----BEGIN PRIVATE KEY-----\n...\n-----END PRIVATE KEY-----\n",
  "client_email": "tu-cuenta@tu-proyecto.iam.gserviceaccount.com",
  "client_id": "tu-client-id",
  "auth_uri": "https://accounts.google.com/o/oauth2/auth",
  "token_uri": "https://oauth2.googleapis.com/token",
  "auth_provider_x509_cert_url": "https://www.googleapis.com/oauth2/v1/certs",
  "client_x509_cert_url": "https://www.googleapis.com/robot/v1/metadata/x509/tu-cuenta%40tu-proyecto.iam.gserviceaccount.com"
}
```

## Configuración adicional:

1. Comparte tu calendario con el email de la cuenta de servicio
2. Asigna permisos de "Hacer cambios en los eventos"
3. Configura `GOOGLE_CALENDAR_ID` en `includes/config.php`

## Seguridad:

- **NO** subas este archivo a repositorios públicos
- **NO** compartas las credenciales
- Mantén el archivo seguro en tu servidor

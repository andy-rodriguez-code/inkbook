<?php
/**
 * Integracion con Google Calendar API
 * Requiere: composer require google/apiclient
 * Configurar GOOGLE_CALENDAR_CLIENT_ID y GOOGLE_CALENDAR_CLIENT_SECRET en .env
 */

require_once __DIR__ . '/config.php';

use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Google\Service\Calendar\EventDateTime;

function crearEventoGoogleCalendar($reserva) {
    try {
        if (!CALENDAR_ENABLED) {
            return false;
        }

        if (empty(GOOGLE_CALENDAR_CLIENT_ID) || empty(GOOGLE_CALENDAR_CLIENT_SECRET)) {
            registrarLog("Google Calendar: credenciales no configuradas", 'WARNING');
            return false;
        }

        $client = new Client();
        $client->setApplicationName(SITE_NAME);
        $client->setClientId(GOOGLE_CALENDAR_CLIENT_ID);
        $client->setClientSecret(GOOGLE_CALENDAR_CLIENT_SECRET);
        $client->setAccessType('offline');
        $client->setScopes(Calendar::CALENDAR_EVENTS);

        $tokenPath = __DIR__ . '/google-credentials/token.json';
        if (file_exists($tokenPath)) {
            $accessToken = json_decode(file_get_contents($tokenPath), true);
            $client->setAccessToken($accessToken);
        }

        if ($client->isAccessTokenExpired()) {
            if ($client->getRefreshToken()) {
                $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
            } else {
                registrarLog("Google Calendar: token no disponible. Ejecuta admin/google-auth.php primero.", 'WARNING');
                return false;
            }
        }

        if (!file_exists($tokenPath) && $client->getAccessToken()) {
            if (!file_exists(dirname($tokenPath))) {
                mkdir(dirname($tokenPath), 0755, true);
            }
            file_put_contents($tokenPath, json_encode($client->getAccessToken()));
        }

        $service = new Calendar($client);

        $event = new Event();
        $event->setSummary($reserva['servicio_nombre'] . ' - ' . $reserva['nombre_cliente']);
        $event->setDescription(
            "Cliente: {$reserva['nombre_cliente']}\n" .
            "Telefono: {$reserva['telefono']}\n" .
            "Email: {$reserva['correo']}\n" .
            "Precio: " . formatearPrecio($reserva['precio'])
        );

        $start = new EventDateTime();
        $start->setDateTime($reserva['fecha'] . 'T' . $reserva['hora_inicio'] . ':00');
        $start->setTimeZone('America/Bogota');
        $event->setStart($start);

        $end = new EventDateTime();
        $end->setDateTime($reserva['fecha'] . 'T' . $reserva['hora_fin'] . ':00');
        $end->setTimeZone('America/Bogota');
        $event->setEnd($end);

        $calendarId = GOOGLE_CALENDAR_ID ?: 'primary';
        $createdEvent = $service->events->insert($calendarId, $event);

        registrarLog("Google Calendar: evento creado {$createdEvent->getId()} para reserva {$reserva['id']}", 'INFO');
        return $createdEvent->getId();

    } catch (Exception $e) {
        registrarLog("Error en Google Calendar: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

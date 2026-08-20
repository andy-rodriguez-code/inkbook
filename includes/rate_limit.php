<?php
/**
 * Rate limiting basado en IP usando archivo JSON
 * Sin dependencias externas.
 */

function checkRateLimit($identifier, $maxRequests = 5, $windowSeconds = 60) {
    $rateFile = __DIR__ . '/../logs/rate_limit.json';
    $rateDir = dirname($rateFile);

    if (!file_exists($rateDir)) {
        mkdir($rateDir, 0755, true);
    }

    $data = [];
    if (file_exists($rateFile)) {
        $data = json_decode(file_get_contents($rateFile), true) ?: [];
    }

    $now = time();

    foreach ($data as $key => $timestamps) {
        $data[$key] = array_values(array_filter($timestamps, function($t) use ($now, $windowSeconds) {
            return ($now - $t) < $windowSeconds;
        }));
        if (empty($data[$key])) {
            unset($data[$key]);
        }
    }

    if (!isset($data[$identifier])) {
        $data[$identifier] = [];
    }

    if (count($data[$identifier]) >= $maxRequests) {
        return false;
    }

    $data[$identifier][] = $now;
    file_put_contents($rateFile, json_encode($data), LOCK_EX);
    return true;
}

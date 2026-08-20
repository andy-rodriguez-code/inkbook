<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/csrf.php';

header('Content-Type: application/json');
echo json_encode(['csrf_token' => generarTokenCSRF()]);

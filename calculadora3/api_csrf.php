<?php
/**
 * Entrega token CSRF de sesión para el lector (calculadora).
 */
ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/lector_security.php';

$token = improgyp_calc_lector_csrf_token();

echo json_encode([
    'ok' => true,
    'csrf_token' => $token,
], JSON_UNESCAPED_UNICODE);

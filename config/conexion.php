<?php
// Abre la conexión de todos los módulos con parámetros privados de cada instalación.
$configuracionLocal = __DIR__ . '/conexion.local.php';

try {
    if (!is_file($configuracionLocal)) {
        throw new RuntimeException('Falta config/conexion.local.php.');
    }

    $bd = require $configuracionLocal;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $bd['host'], $bd['puerto'], $bd['base']);
    $pdo = new PDO($dsn, $bd['usuario'], $bd['contrasena'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['status' => 'error', 'mensaje' => 'No se pudo conectar a la base de datos.']);
    } else {
        readfile(__DIR__ . '/../prueba/error_conexion.html');
    }
    exit;
}

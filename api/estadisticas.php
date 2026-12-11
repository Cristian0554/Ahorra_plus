<?php
// Controlador HTTP. HU-05. Agrupa movimientos y aportes por fecha y categoría para el reporte.
require_once __DIR__ . '/../config/inicio-api.php';

$id_usuario = iniciarApi();
if ($id_usuario <= 0) {
    http_response_code(401);
    echo json_encode(array("status" => "error", "mensaje" => "Sesión expirada."));
    exit();
}

require_once dirname(__FILE__) . '/../config/conexion.php';
require_once __DIR__ . '/../backend/servicios/EstadisticasServicio.php';

try {
    echo json_encode(procesarEstadisticas(new EstadisticasRepositorio($pdo), $id_usuario, $_SESSION['usuario_nombre'] ?? 'Usuario'), JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    responderFalloApi($error);
}

<?php
// Controlador HTTP. HU-02. Calcula los indicadores a partir de los datos del usuario que inició sesión.
require_once __DIR__ . '/../config/inicio-api.php';

$id_usuario = iniciarApi();
if ($id_usuario <= 0) {
    http_response_code(401);
    echo json_encode(array("status" => "error", "mensaje" => "Sesión expirada."));
    exit();
}

require_once dirname(__FILE__) . '/../config/conexion.php';
require_once __DIR__ . '/../backend/servicios/DashboardServicio.php';

try {
    echo json_encode(procesarDashboard(new DashboardRepositorio($pdo), $id_usuario), JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    responderFalloApi($error);
}

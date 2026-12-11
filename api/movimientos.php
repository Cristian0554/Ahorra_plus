<?php
// Controlador HTTP. HU-03. Ajusta la cuenta al registrar, editar o eliminar un ingreso o gasto.
require_once __DIR__ . '/../config/inicio-api.php';

$id_usuario = iniciarApiEscritura();
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../backend/servicios/MovimientosServicio.php';

try {
    echo json_encode(procesarMovimientos(new MovimientosRepositorio($pdo), $pdo, $id_usuario, $_POST));
} catch (Throwable $error) {
    responderFalloApi($error);
}

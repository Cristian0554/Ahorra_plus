<?php
// Controlador HTTP. HU-04. Gestiona las metas y los traspasos entre saldo disponible y ahorro.
require_once __DIR__ . '/../config/inicio-api.php';

$id_usuario = iniciarApiEscritura();
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../backend/servicios/MetasServicio.php';

try {
    echo json_encode(procesarMetas(new MetasRepositorio($pdo), $pdo, $id_usuario, $_POST));
} catch (Throwable $error) {
    responderFalloApi($error);
}

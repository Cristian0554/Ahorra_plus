<?php
// Controlador HTTP. HU-06. Valida y guarda los datos de perfil del usuario autenticado.
require_once __DIR__ . '/../config/inicio-api.php';

$id_usuario = iniciarApiEscritura();
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../backend/servicios/PerfilServicio.php';

try {
    [$_SESSION['usuario_nombre'], $_SESSION['usuario_email']] = procesarPerfil(new PerfilRepositorio($pdo), $id_usuario, $_POST);
    echo json_encode(['status' => 'success', 'mensaje' => 'Perfil actualizado correctamente.']);
} catch (Throwable $error) {
    responderFalloApi($error);
}

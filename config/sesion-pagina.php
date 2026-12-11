<?php
require_once __DIR__ . '/../backend/repositorios/PaginasRepositorio.php';
// HU-01. Aplica la validación de sesión a todas las pantallas privadas.
// Inicia la sesion de una pantalla privada y aplica el limite de inactividad.
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
header('Cache-Control: no-store, private');

$tiempo_inactividad = 1800;
if (isset($_SESSION['ultimo_acceso']) && (time() - $_SESSION['ultimo_acceso'] > $tiempo_inactividad)) {
    session_unset();
    session_destroy();
    header("Location: index.html");
    exit();
}
$_SESSION['ultimo_acceso'] = time();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.html");
    exit();
}

if (!isset($_SESSION['csrf_escritura'])) {
    $_SESSION['csrf_escritura'] = bin2hex(random_bytes(32));
}

// El tema se lee de la cuenta autenticada para que las sesiones compartan la misma preferencia.
require_once __DIR__ . '/conexion.php';
$stmtTema = PaginasRepositorio::consultarTema($pdo);
$stmtTema->execute(['id' => (int) $_SESSION['usuario_id']]);
$tema_usuario = $stmtTema->fetchColumn() ?: 'claro';

/** Calcula el texto del avatar a partir del nombre que muestra la pantalla. */
function inicialesUsuario(array $partesNombre): string
{
    return count($partesNombre) >= 2
        ? strtoupper(substr($partesNombre[0], 0, 1) . substr($partesNombre[1], 0, 1))
        : strtoupper(substr($partesNombre[0], 0, 2));
}

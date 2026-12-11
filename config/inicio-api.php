<?php
require_once __DIR__ . '/../backend/servicios/validacion.php';
// Autenticación, validación y errores compartidos por los endpoints.
function errorApi(int $codigo, string $mensaje): void
{
    http_response_code($codigo);
    echo json_encode(['status' => 'error', 'mensaje' => $mensaje]);
    exit;
}

function iniciarApi(): int
{
    ini_set('display_errors', 0);
    header('Content-Type: application/json; charset=UTF-8');
    session_start();
    return (int) ($_SESSION['usuario_id'] ?? 0);
}

function iniciarApiEscritura(): int
{
    $id = iniciarApi();
    if ($id <= 0) errorApi(401, 'Inicia sesión nuevamente.');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        errorApi(405, 'Método no permitido.');
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!isset($_SESSION['csrf_escritura']) || !hash_equals($_SESSION['csrf_escritura'], $token)) {
        errorApi(403, 'Recarga la página e intenta de nuevo.');
    }
    foreach ($_POST as $valor) {
        if (!is_string($valor)) errorApi(422, 'Los datos enviados no son válidos.');
    }
    return $id;
}

function responderFalloApi(Throwable $error): void
{
    if ($error instanceof DatosInvalidos) errorApi(422, $error->getMessage());
    if ($error instanceof DomainException) errorApi(409, $error->getMessage());
    error_log('AhorraPlus API: ' . $error->getMessage());
    errorApi(500, 'No se pudo completar la operación. Intenta nuevamente.');
}
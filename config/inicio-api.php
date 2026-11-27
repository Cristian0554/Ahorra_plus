<?php
// HU-01 a HU-06. Prepara las respuestas JSON y recupera el usuario de la sesión.
// Configuración común de los endpoints JSON y lectura del usuario autenticado.
function iniciarApi(bool $mostrarLineaError = false): int
{
    ini_set('display_errors', 0);
    error_reporting(E_ALL);
    header("Content-Type: application/json; charset=UTF-8");
    session_start();

    // Conserva el formato de error fatal que espera cada módulo.
    register_shutdown_function(function () use ($mostrarLineaError) {
        $error = error_get_last();
        if ($error === null || !in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR))) {
            return;
        }

        $prefijo = $mostrarLineaError ? "Error PHP en línea " . $error['line'] . ": " : "Error PHP: ";
        echo json_encode(array("status" => "error", "mensaje" => $prefijo . $error['message']));
    });

    return isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : 0;
}

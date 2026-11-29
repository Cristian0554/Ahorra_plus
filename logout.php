<?php
// HU-01. Elimina la sesión y su cookie para cerrar el acceso en este navegador.
// logout.php
session_start();

// Destruir todas las variables de sesión
$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirigir de vuelta al inicio de sesión
header('Cache-Control: no-store, private');
header("Location: index.html");
exit();
?>
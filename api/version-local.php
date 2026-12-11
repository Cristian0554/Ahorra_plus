<?php
// Herramienta de desarrollo. Detecta cambios en el código mediante una huella local.
// Devuelve una huella de los archivos de la aplicación solo a conexiones locales.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$raiz = dirname(__DIR__);
$patrones = ['*.php', '*.html', 'backend/servicios/*.php', 'backend/repositorios/*.php', '*.css', '*.js', 'api/*.php', 'config/*.php', 'css/*.css', 'js/*.js'];
$huella = hash_init('sha256');

foreach ($patrones as $patron) {
    foreach (glob($raiz . '/' . $patron) as $archivo) {
        if (!is_file($archivo)) {
            continue;
        }

        hash_update($huella, substr($archivo, strlen($raiz)) . "\n");
        hash_update_file($huella, $archivo);
    }
}

echo json_encode(['version' => hash_final($huella)]);
<?php
// HU-07. Cambia la apariencia únicamente de la cuenta autenticada.
require_once __DIR__ . '/../config/inicio-api.php';
$id_usuario = iniciarApi();
if ($id_usuario <= 0) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'mensaje' => 'Vuelve a iniciar sesión.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$token = $_POST['csrf'] ?? null;
if (!isset($_SESSION['csrf_tema']) || !is_string($token) || !hash_equals($_SESSION['csrf_tema'], $token)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'mensaje' => 'Recarga Configuración e intenta de nuevo.']);
    exit;
}
$tema = $_POST['tema'] ?? null;
if (!in_array($tema, ['claro', 'oscuro', 'sistema'], true)) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'mensaje' => 'Selecciona un tema válido.']);
    exit;
}
require_once __DIR__ . '/../config/conexion.php';
try {
    $stmt = $pdo->prepare('UPDATE usuario SET TEMA = :tema WHERE ID_USUARIO = :id');
    $stmt->execute(['tema' => $tema, 'id' => $id_usuario]);
    echo json_encode(['status' => 'success']);
} catch (PDOException $error) {
    error_log('Ahorra+: no se pudo guardar el tema. Código: ' . $error->getCode());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'mensaje' => 'No se pudo guardar tu preferencia.']);
}
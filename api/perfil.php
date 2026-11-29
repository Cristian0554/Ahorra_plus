<?php
// HU-06. Valida y guarda los datos de perfil del usuario autenticado.
// Valida los datos personales y actualiza el perfil del usuario autenticado.
require_once __DIR__ . '/../config/inicio-api.php';

$id_usuario = iniciarApi();
if ($id_usuario <= 0) {
    echo json_encode(array("status" => "error", "mensaje" => "Sesión expirada. Inicia sesión nuevamente."));
    exit();
}

require_once dirname(__FILE__) . '/../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "mensaje" => "Método no permitido."));
    exit();
}

$nombre    = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
$email     = isset($_POST['email']) ? trim($_POST['email']) : '';
$telefono  = $_POST['telefono'] ?? null;
$ciudad    = isset($_POST['ciudad']) ? trim($_POST['ciudad']) : '';
$fecha_nac = isset($_POST['fecha_nacimiento']) ? trim($_POST['fecha_nacimiento']) : '';
$moneda    = isset($_POST['moneda']) ? trim($_POST['moneda']) : 'COP — Peso colombiano';

if (empty($nombre) || empty($email)) {
    echo json_encode(array("status" => "error", "mensaje" => "El nombre completo y el correo electrónico son obligatorios."));
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(array("status" => "error", "mensaje" => "Ingresa un correo electrónico válido."));
    exit();
}

try {
    // Detectar nombres reales de columnas en la tabla usuario
    $colsStmt = $pdo->query("SHOW COLUMNS FROM usuario");
    $columnas_db = $colsStmt ? $colsStmt->fetchAll(PDO::FETCH_COLUMN) : array();

    $col_nombre = in_array('NOMBRE_COMPLETO', $columnas_db) ? 'NOMBRE_COMPLETO' : 'NOMBRE';
    $col_correo = in_array('EMAIL', $columnas_db) ? 'EMAIL' : (in_array('CORREO_ELECTRONICO', $columnas_db) ? 'CORREO_ELECTRONICO' : 'CORREO');

    // Verificar que el correo no esté usado por otro usuario
    $stmtDup = $pdo->prepare("SELECT ID_USUARIO FROM usuario WHERE {$col_correo} = :email AND ID_USUARIO != :id LIMIT 1");
    $stmtDup->execute(array('email' => $email, 'id' => $id_usuario));
    if ($stmtDup->fetchColumn() !== false) {
        echo json_encode(array("status" => "error", "mensaje" => "Ese correo electrónico ya está registrado en otra cuenta."));
        exit();
    }

    $campos_set = array("{$col_nombre} = :nombre", "{$col_correo} = :email");
    $params     = array(
        'nombre' => $nombre,
        'email'  => $email,
        'id'     => $id_usuario
    );

    if (in_array('TELEFONO', $columnas_db) && $telefono !== null) {
        // Conserva los teléfonos antiguos si el usuario solo cambia otro dato.
        if (!is_string($telefono) || !preg_match('/^[0-9]{10}$/D', $telefono)) {
            $stmtTelefono = $pdo->prepare('SELECT TELEFONO FROM usuario WHERE ID_USUARIO = :id');
            $stmtTelefono->execute(['id' => $id_usuario]);
            if ($telefono !== $stmtTelefono->fetchColumn()) {
                echo json_encode(['status' => 'error', 'mensaje' => 'El teléfono debe contener exactamente 10 dígitos.']);
                exit();
            }
        } else {
            $campos_set[] = 'TELEFONO = :telefono';
            $params['telefono'] = $telefono;
        }
    }
    if (in_array('CIUDAD', $columnas_db)) {
        $campos_set[] = "CIUDAD = :ciudad";
        $params['ciudad'] = $ciudad;
    }
    if (in_array('FECHA_NACIMIENTO', $columnas_db)) {
        $campos_set[] = "FECHA_NACIMIENTO = :fecha_nac";
        $params['fecha_nac'] = !empty($fecha_nac) ? $fecha_nac : null;
    }
    if (in_array('MONEDA', $columnas_db)) {
        $campos_set[] = "MONEDA = :moneda";
        $params['moneda'] = $moneda;
    }

    $sql = "UPDATE usuario SET " . implode(', ', $campos_set) . " WHERE ID_USUARIO = :id";
    $pdo->prepare($sql)->execute($params);

    // Actualizar sesión activa
    $_SESSION['usuario_nombre'] = $nombre;
    $_SESSION['usuario_email']  = $email;

    echo json_encode(array("status" => "success", "mensaje" => "Perfil actualizado correctamente."));
} catch (Exception $e) {
    echo json_encode(array("status" => "error", "mensaje" => "Error SQL al actualizar el perfil: " . $e->getMessage()));
}
<?php
// HU-03. Ajusta la cuenta al registrar, editar o eliminar un ingreso o gasto.
// Registra, edita y elimina movimientos con su ajuste de saldo.
require_once __DIR__ . '/../config/inicio-api.php';

$id_usuario = iniciarApi(true);
if ($id_usuario <= 0) {
    echo json_encode(array("status" => "error", "mensaje" => "Sesión expirada. Inicia sesión nuevamente."));
    exit();
}

$ruta_conexion = dirname(__FILE__) . '/../config/conexion.php';
if (!file_exists($ruta_conexion)) {
    echo json_encode(array("status" => "error", "mensaje" => "No se encontró config/conexion.php"));
    exit();
}
require_once $ruta_conexion;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array("status" => "error", "mensaje" => "Método no permitido."));
    exit();
}

$accion = isset($_POST['accion']) ? trim($_POST['accion']) : '';

// Acepta una fecha de calendario o el formato fecha y hora de clientes anteriores.
function fechaMovimientoValida(string $fecha): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?: (?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d)?$/D', $fecha, $partes)) {
        return false;
    }
    return checkdate((int)$partes[2], (int)$partes[3], (int)$partes[1]);
}

// 1. EDITAR MOVIMIENTO (MONTO, DESCRIPCIÓN Y FECHA)
if ($accion === 'editar_movimiento') {
    $tipo        = isset($_POST['tipo']) ? trim($_POST['tipo']) : '';
    $id_mov      = isset($_POST['id_movimiento']) ? (int)$_POST['id_movimiento'] : 0;
    $nuevo_monto = isset($_POST['nuevo_monto']) ? (float)$_POST['nuevo_monto'] : 0;
    $nueva_desc  = isset($_POST['nueva_descripcion']) ? trim($_POST['nueva_descripcion']) : '';
    $nueva_fecha = isset($_POST['nueva_fecha']) ? trim($_POST['nueva_fecha']) : '';

    if (!in_array($tipo, array('ingreso', 'gasto')) || $id_mov <= 0 || $nuevo_monto <= 0) {
        echo json_encode(array("status" => "error", "mensaje" => "Datos inválidos para editar el movimiento."));
        exit();
    }

    if (empty($nueva_desc)) {
        $nueva_desc = ($tipo === 'ingreso') ? 'Ingreso registrado' : 'Gasto registrado';
    }

    if ($nueva_fecha !== '' && !fechaMovimientoValida($nueva_fecha)) {
        echo json_encode(array("status" => "error", "mensaje" => "Selecciona una fecha válida."));
        exit();
    }

    $solo_dia  = !empty($nueva_fecha) ? substr(trim($nueva_fecha), 0, 10) : date('Y-m-d');
    $fecha_sql = $solo_dia . ' ' . date('H:i:s');

    $tabla  = ($tipo === 'ingreso') ? 'ingreso' : 'gasto';
    $col_id = ($tipo === 'ingreso') ? 'ID_INGRESO' : 'ID_GASTO';

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM {$tabla} WHERE {$col_id} = :id AND ID_USUARIO = :user LIMIT 1");
        $stmt->execute(array('id' => $id_mov, 'user' => $id_usuario));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new Exception("El movimiento no existe o no tienes permiso para editarlo.");
        }

        $monto_anterior = (float)$row['MONTO'];
        $diferencia     = $nuevo_monto - $monto_anterior;

        $col_fecha = 'FECHA';
        if (array_key_exists('FECHA_INGRESO', $row)) $col_fecha = 'FECHA_INGRESO';
        if (array_key_exists('FECHA_GASTO', $row))   $col_fecha = 'FECHA_GASTO';

        $sqlUpd = "UPDATE {$tabla} SET MONTO = :monto, DESCRIPCION = :desc, {$col_fecha} = :fecha WHERE {$col_id} = :id AND ID_USUARIO = :user";
        $pdo->prepare($sqlUpd)->execute(array(
            'monto' => $nuevo_monto,
            'desc'  => $nueva_desc,
            'fecha' => $fecha_sql,
            'id'    => $id_mov,
            'user'  => $id_usuario
        ));

        if ($tipo === 'ingreso') {
            if (!empty($row['ID_CUENTA'])) {
                $pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :dif WHERE ID_CUENTA = :cuenta")
                    ->execute(array('dif' => $diferencia, 'cuenta' => $row['ID_CUENTA']));
            } else {
                $pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :dif WHERE ID_USUARIO = :user LIMIT 1")
                    ->execute(array('dif' => $diferencia, 'user' => $id_usuario));
            }
        } else {
            if (!empty($row['ID_CUENTA'])) {
                $pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :dif WHERE ID_CUENTA = :cuenta")
                    ->execute(array('dif' => $diferencia, 'cuenta' => $row['ID_CUENTA']));
            } else {
                $pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :dif WHERE ID_USUARIO = :user LIMIT 1")
                    ->execute(array('dif' => $diferencia, 'user' => $id_usuario));
            }
        }

        $pdo->commit();
        echo json_encode(array("status" => "success", "mensaje" => "Movimiento actualizado correctamente."));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(array("status" => "error", "mensaje" => "Error SQL: " . $e->getMessage()));
    }
    exit();
}

// 2. ELIMINAR MOVIMIENTO (DESDE MOVIMIENTOS.PHP)
if ($accion === 'eliminar') {
    $tipo   = isset($_POST['tipo']) ? trim($_POST['tipo']) : '';
    $id_mov = isset($_POST['id_movimiento']) ? (int)$_POST['id_movimiento'] : 0;

    if (!in_array($tipo, array('ingreso', 'gasto')) || $id_mov <= 0) {
        echo json_encode(array("status" => "error", "mensaje" => "Datos inválidos para eliminar el movimiento."));
        exit();
    }

    $tabla  = ($tipo === 'ingreso') ? 'ingreso' : 'gasto';
    $col_id = ($tipo === 'ingreso') ? 'ID_INGRESO' : 'ID_GASTO';

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT * FROM {$tabla} WHERE {$col_id} = :id AND ID_USUARIO = :user LIMIT 1");
        $stmt->execute(array('id' => $id_mov, 'user' => $id_usuario));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new Exception("El movimiento ya no existe.");
        }

        $monto_mov = (float)$row['MONTO'];

        if ($tipo === 'ingreso') {
            if (!empty($row['ID_CUENTA'])) {
                $pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :monto WHERE ID_CUENTA = :cuenta")
                    ->execute(array('monto' => $monto_mov, 'cuenta' => $row['ID_CUENTA']));
            } else {
                $pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :monto WHERE ID_USUARIO = :user LIMIT 1")
                    ->execute(array('monto' => $monto_mov, 'user' => $id_usuario));
            }
        } else {
            if (!empty($row['ID_CUENTA'])) {
                $pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :monto WHERE ID_CUENTA = :cuenta")
                    ->execute(array('monto' => $monto_mov, 'cuenta' => $row['ID_CUENTA']));
            } else {
                $pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :monto WHERE ID_USUARIO = :user LIMIT 1")
                    ->execute(array('monto' => $monto_mov, 'user' => $id_usuario));
            }
        }

        $pdo->prepare("DELETE FROM {$tabla} WHERE {$col_id} = :id AND ID_USUARIO = :user")
            ->execute(array('id' => $id_mov, 'user' => $id_usuario));

        $pdo->commit();
        echo json_encode(array("status" => "success", "mensaje" => "Movimiento eliminado correctamente."));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(array("status" => "error", "mensaje" => "Error SQL: " . $e->getMessage()));
    }
    exit();
}

// 3. REGISTRAR NUEVO INGRESO O GASTO (DESDE DASHBOARD.PHP)
$tipo_mov    = isset($_POST['tipo']) ? trim($_POST['tipo']) : (isset($_POST['tipo_movimiento']) ? trim($_POST['tipo_movimiento']) : '');
$monto       = isset($_POST['monto']) ? (float)$_POST['monto'] : 0;
$descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
$id_cat      = isset($_POST['id_categoria']) && $_POST['id_categoria'] !== '' ? (int)$_POST['id_categoria'] : null;
$fecha_input = isset($_POST['fecha']) && !empty($_POST['fecha']) ? trim($_POST['fecha']) : date('Y-m-d H:i:s');

if (!fechaMovimientoValida($fecha_input)) {
    echo json_encode(array("status" => "error", "mensaje" => "Selecciona una fecha válida."));
    exit();
}

$tipo_mov = strtolower($tipo_mov);
if ($tipo_mov === 'ingresos') $tipo_mov = 'ingreso';
if ($tipo_mov === 'gastos')   $tipo_mov = 'gasto';

if (!in_array($tipo_mov, array('ingreso', 'gasto')) || $monto <= 0) {
    echo json_encode(array("status" => "error", "mensaje" => "Verifica el tipo de movimiento y que el monto sea mayor a 0."));
    exit();
}

try {
    $pdo->beginTransaction();

    $stmtCuenta = $pdo->prepare("SELECT ID_CUENTA, SALDO FROM cuenta WHERE ID_USUARIO = :user LIMIT 1");
    $stmtCuenta->execute(array('user' => $id_usuario));
    $cuenta = $stmtCuenta->fetch(PDO::FETCH_ASSOC);

    if (!$cuenta) {
        $pdo->prepare("INSERT INTO cuenta (ID_USUARIO, NOMBRE, TIPO, SALDO) VALUES (:user, 'Cuenta Principal', 'EFECTIVO', 0.00)")
            ->execute(array('user' => $id_usuario));
        $id_cuenta        = (int)$pdo->lastInsertId();
        $saldo_disponible = 0.0;
    } else {
        $id_cuenta        = (int)$cuenta['ID_CUENTA'];
        $saldo_disponible = (float)$cuenta['SALDO'];
    }

    if ($tipo_mov === 'gasto' && $monto > $saldo_disponible) {
        throw new Exception("Saldo insuficiente para registrar este gasto. Disponible: $" . number_format($saldo_disponible, 2, ',', '.'));
    }

    if ($id_cat === null || $id_cat <= 0) {
        $stmtCat = $pdo->query("SELECT ID_CATEGORIA FROM categoria LIMIT 1");
        $primera_cat = $stmtCat ? $stmtCat->fetchColumn() : false;
        $id_cat = ($primera_cat !== false) ? (int)$primera_cat : 1;
    }

    $tabla = ($tipo_mov === 'ingreso') ? 'ingreso' : 'gasto';
    if (empty($descripcion)) {
        $descripcion = ($tipo_mov === 'ingreso') ? 'Ingreso registrado' : 'Gasto registrado';
    }

    // Detectar columnas reales de la tabla destino
    $colsStmt = $pdo->query("SHOW COLUMNS FROM {$tabla}");
    $columnas = $colsStmt ? $colsStmt->fetchAll(PDO::FETCH_COLUMN) : array();

    $campos  = array('ID_USUARIO', 'MONTO', 'DESCRIPCION');
    $valores = array(':user', ':monto', ':desc');
    $params  = array(
        'user'  => $id_usuario,
        'monto' => $monto,
        'desc'  => $descripcion
    );

    if (in_array('ID_CUENTA', $columnas)) {
        $campos[]  = 'ID_CUENTA';
        $valores[] = ':cuenta';
        $params['cuenta'] = $id_cuenta;
    }
    if (in_array('ID_CATEGORIA', $columnas)) {
        $campos[]  = 'ID_CATEGORIA';
        $valores[] = ':cat';
        $params['cat'] = $id_cat;
    }

    if (in_array('FECHA', $columnas)) {
        $campos[]  = 'FECHA';
        $valores[] = ':fecha';
        $params['fecha'] = $fecha_input;
    } elseif (in_array('FECHA_INGRESO', $columnas)) {
        $campos[]  = 'FECHA_INGRESO';
        $valores[] = ':fecha';
        $params['fecha'] = $fecha_input;
    } elseif (in_array('FECHA_GASTO', $columnas)) {
        $campos[]  = 'FECHA_GASTO';
        $valores[] = ':fecha';
        $params['fecha'] = $fecha_input;
    }

    $sql = "INSERT INTO {$tabla} (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $valores) . ")";
    $pdo->prepare($sql)->execute($params);

    if ($tipo_mov === 'ingreso') {
        $pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :monto WHERE ID_CUENTA = :cuenta")
            ->execute(array('monto' => $monto, 'cuenta' => $id_cuenta));
    } else {
        $pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :monto WHERE ID_CUENTA = :cuenta")
            ->execute(array('monto' => $monto, 'cuenta' => $id_cuenta));
    }

    $pdo->commit();
    echo json_encode(array("status" => "success", "mensaje" => ucfirst($tipo_mov) . " registrado correctamente."));
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(array("status" => "error", "mensaje" => "Error al guardar: " . $e->getMessage()));
}
<?php
// HU-04. Gestiona las metas y los traspasos entre saldo disponible y ahorro.
// Crea metas y coordina sus aportes, retiros y eliminación con la cuenta.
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

$mapa_tipos = array(
    'Vacaciones' => 1,
    'Emergencia' => 2,
    'Tecnología' => 3,
    'Hogar'      => 4,
    'Educación'  => 5,
    'Vehículo'   => 6,
    'Evento'     => 7,
    'Inversión'  => 8
);

// 1. CREAR NUEVA META
if ($accion === 'crear') {
    $nombre         = isset($_POST['nombre_meta']) ? trim($_POST['nombre_meta']) : '';
    $monto_objetivo = isset($_POST['monto_objetivo']) ? (float)$_POST['monto_objetivo'] : 0;
    $categoria      = isset($_POST['categoria']) ? trim($_POST['categoria']) : 'Vacaciones';
    $fecha_limite   = isset($_POST['fecha_limite']) ? trim($_POST['fecha_limite']) : '';
    $notas          = isset($_POST['notas']) ? trim($_POST['notas']) : '';

    if (empty($nombre) || $monto_objetivo <= 0) {
        echo json_encode(array("status" => "error", "mensaje" => "Ingresa el nombre y un monto válido."));
        exit();
    }

    $fecha_sql    = !empty($fecha_limite) ? $fecha_limite : null;
    $id_tipo_meta = isset($mapa_tipos[$categoria]) ? $mapa_tipos[$categoria] : 1;

    try {
        $stmtCheckTipo = $pdo->prepare("SELECT ID_TIPO_META FROM tipo_meta WHERE ID_TIPO_META = :id LIMIT 1");
        $stmtCheckTipo->execute(array('id' => $id_tipo_meta));
        if ($stmtCheckTipo->fetchColumn() === false) {
            $primer_tipo = $pdo->query("SELECT ID_TIPO_META FROM tipo_meta LIMIT 1")->fetchColumn();
            if ($primer_tipo !== false) {
                $id_tipo_meta = (int)$primer_tipo;
            }
        }

        // Una meta empieza el día en que se registra, aunque la fecha límite quede vacía.
        $sql = "INSERT INTO meta (ID_USUARIO, ID_TIPO_META, NOMBRE_META, MONTO_OBJETIVO, MONTO_ACTUAL, CATEGORIA, FECHA_INICIO, FECHA_LIMITE, NOTAS)
                VALUES (:id, :tipo, :nombre, :objetivo, 0.00, :cat, :inicio, :fecha, :notas)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array(
            'id'       => $id_usuario,
            'tipo'     => $id_tipo_meta,
            'nombre'   => $nombre,
            'objetivo' => $monto_objetivo,
            'cat'      => $categoria,
            'inicio'   => date('Y-m-d'),
            'fecha'    => $fecha_sql,
            'notas'    => $notas
        ));

        echo json_encode(array("status" => "success", "mensaje" => "Meta creada correctamente."));
    } catch (Exception $e) {
        echo json_encode(array("status" => "error", "mensaje" => "Error SQL: " . $e->getMessage()));
    }
    exit();
}

// 2. AGREGAR AHORRO (DESCUENTA DE LA CUENTA DISPONIBLE)
if ($accion === 'abonar') {
    $id_meta = isset($_POST['id_meta']) ? (int)$_POST['id_meta'] : 0;
    $monto   = isset($_POST['monto_abono']) ? (float)$_POST['monto_abono'] : 0;

    if ($id_meta <= 0 || $monto <= 0) {
        echo json_encode(array("status" => "error", "mensaje" => "Monto de ahorro inválido."));
        exit();
    }

    try {
        $pdo->beginTransaction();

        $stmtCuenta = $pdo->prepare("SELECT ID_CUENTA, SALDO FROM cuenta WHERE ID_USUARIO = :user LIMIT 1");
        $stmtCuenta->execute(array('user' => $id_usuario));
        $cuenta = $stmtCuenta->fetch(PDO::FETCH_ASSOC);

        if (!$cuenta) {
            throw new Exception("No tienes una cuenta activa.");
        }

        $saldo_disponible = (float)$cuenta['SALDO'];
        $id_cuenta        = (int)$cuenta['ID_CUENTA'];

        if ($monto > $saldo_disponible) {
            throw new Exception("Saldo insuficiente. Disponible: $" . number_format($saldo_disponible, 2, ',', '.'));
        }

        $stmtCheck = $pdo->prepare("SELECT MONTO_ACTUAL, MONTO_OBJETIVO FROM meta WHERE ID_META = :meta AND ID_USUARIO = :user LIMIT 1");
        $stmtCheck->execute(array('meta' => $id_meta, 'user' => $id_usuario));
        $meta = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$meta) {
            throw new Exception("La meta no existe.");
        }

        $restante_meta = max(0, (float)$meta['MONTO_OBJETIVO'] - (float)$meta['MONTO_ACTUAL']);
        if ($restante_meta > 0 && $monto > $restante_meta) {
            throw new Exception("Supera el restante de la meta ($" . number_format($restante_meta, 2, ',', '.') . ").");
        }

        $pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :monto WHERE ID_CUENTA = :cuenta")
            ->execute(array('monto' => $monto, 'cuenta' => $id_cuenta));

        $pdo->prepare("UPDATE meta SET MONTO_ACTUAL = MONTO_ACTUAL + :monto WHERE ID_META = :meta AND ID_USUARIO = :user")
            ->execute(array('monto' => $monto, 'meta' => $id_meta, 'user' => $id_usuario));

        try {
            $pdo->prepare("INSERT INTO ahorro (ID_META, MONTO, FECHA) VALUES (:meta, :monto, NOW())")
                ->execute(array('meta' => $id_meta, 'monto' => $monto));
        } catch (Exception $ignored) {}

        $pdo->commit();
        echo json_encode(array("status" => "success", "mensaje" => "Ahorro transferido con éxito."));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(array("status" => "error", "mensaje" => $e->getMessage()));
    }
    exit();
}

// 3. SACAR DINERO (DEVUELVE A LA CUENTA DISPONIBLE)
if ($accion === 'retirar') {
    $id_meta = isset($_POST['id_meta']) ? (int)$_POST['id_meta'] : 0;
    $monto   = isset($_POST['monto_retiro']) ? (float)$_POST['monto_retiro'] : 0;

    if ($id_meta <= 0 || $monto <= 0) {
        echo json_encode(array("status" => "error", "mensaje" => "Monto de retiro inválido."));
        exit();
    }

    try {
        $pdo->beginTransaction();

        $stmtCheck = $pdo->prepare("SELECT MONTO_ACTUAL FROM meta WHERE ID_META = :meta AND ID_USUARIO = :user LIMIT 1");
        $stmtCheck->execute(array('meta' => $id_meta, 'user' => $id_usuario));
        $ahorrado_actual = $stmtCheck->fetchColumn();

        if ($ahorrado_actual === false) {
            throw new Exception("La meta no existe.");
        }

        $ahorrado_actual = (float)$ahorrado_actual;
        if ($monto > $ahorrado_actual) {
            throw new Exception("No puedes sacar más de lo ahorrado ($" . number_format($ahorrado_actual, 2, ',', '.') . ").");
        }

        $stmtCuenta = $pdo->prepare("SELECT ID_CUENTA FROM cuenta WHERE ID_USUARIO = :user LIMIT 1");
        $stmtCuenta->execute(array('user' => $id_usuario));
        $id_cuenta = $stmtCuenta->fetchColumn();

        if ($id_cuenta === false) {
            throw new Exception("No tienes una cuenta activa.");
        }

        $pdo->prepare("UPDATE meta SET MONTO_ACTUAL = MONTO_ACTUAL - :monto WHERE ID_META = :meta AND ID_USUARIO = :user")
            ->execute(array('monto' => $monto, 'meta' => $id_meta, 'user' => $id_usuario));

        $pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :monto WHERE ID_CUENTA = :cuenta")
            ->execute(array('monto' => $monto, 'cuenta' => $id_cuenta));

        try {
            $pdo->prepare("INSERT INTO ahorro (ID_META, MONTO, FECHA) VALUES (:meta, :monto, NOW())")
                ->execute(array('meta' => $id_meta, 'monto' => -$monto));
        } catch (Exception $ignored) {}

        $pdo->commit();
        echo json_encode(array("status" => "success", "mensaje" => "Dinero devuelto a tu saldo disponible."));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(array("status" => "error", "mensaje" => $e->getMessage()));
    }
    exit();
}

// 4. ELIMINAR META (DEVUELVE EL SALDO AHORRADO A LA CUENTA)
if ($accion === 'eliminar') {
    $id_meta = isset($_POST['id_meta']) ? (int)$_POST['id_meta'] : 0;

    if ($id_meta <= 0) {
        echo json_encode(array("status" => "error", "mensaje" => "ID de meta no válido."));
        exit();
    }

    try {
        $pdo->beginTransaction();

        $stmtCheck = $pdo->prepare("SELECT MONTO_ACTUAL FROM meta WHERE ID_META = :meta AND ID_USUARIO = :user LIMIT 1");
        $stmtCheck->execute(array('meta' => $id_meta, 'user' => $id_usuario));
        $monto_ahorrado = $stmtCheck->fetchColumn();

        if ($monto_ahorrado === false) {
            throw new Exception("La meta no existe.");
        }

        if ((float)$monto_ahorrado > 0) {
            $pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :monto WHERE ID_USUARIO = :user LIMIT 1")
                ->execute(array('monto' => (float)$monto_ahorrado, 'user' => $id_usuario));
        }

        $pdo->prepare("DELETE FROM ahorro WHERE ID_META = :meta")->execute(array('meta' => $id_meta));
        $pdo->prepare("DELETE FROM meta WHERE ID_META = :meta AND ID_USUARIO = :user")->execute(array('meta' => $id_meta, 'user' => $id_usuario));

        $pdo->commit();
        echo json_encode(array("status" => "success", "mensaje" => "Meta eliminada y saldo devuelto."));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(array("status" => "error", "mensaje" => "Error SQL al eliminar: " . $e->getMessage()));
    }
    exit();
}

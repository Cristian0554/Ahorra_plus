<?php
require_once __DIR__ . '/../repositorios/MetasRepositorio.php';
require_once __DIR__ . '/validacion.php';

/** HU-04. Gestiona las metas y los traspasos entre saldo disponible y ahorro. */
function procesarMetas(MetasRepositorio $repositorio, PDO $pdo, int $id_usuario, array $entrada): array
{
    $accion = isset($entrada['accion']) ? trim($entrada['accion']) : '';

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
        $nombre         = isset($entrada['nombre_meta']) ? trim($entrada['nombre_meta']) : '';
        $monto_objetivo = montoApi($entrada['monto_objetivo'] ?? null);
        $categoria      = isset($entrada['categoria']) ? trim($entrada['categoria']) : 'Vacaciones';
        $fecha_limite   = isset($entrada['fecha_limite']) ? trim($entrada['fecha_limite']) : '';
        $notas          = isset($entrada['notas']) ? trim($entrada['notas']) : '';

        if (empty($nombre) || $monto_objetivo <= 0) {
            throw new DatosInvalidos("Ingresa el nombre y un monto válido.");
        }

        if ($fecha_limite !== '' && !fechaCalendarioApi($fecha_limite)) {
            throw new DatosInvalidos('Selecciona una fecha límite válida.');
        }
        $fecha_sql = $fecha_limite !== '' ? $fecha_limite : null;
        $id_tipo_meta = isset($mapa_tipos[$categoria]) ? $mapa_tipos[$categoria] : 1;

        try {
            $stmtCheckTipo = $repositorio->buscarTipo();
            $stmtCheckTipo->execute(array('id' => $id_tipo_meta));
            if ($stmtCheckTipo->fetchColumn() === false) {
                $primer_tipo = $repositorio->primerTipo()->fetchColumn();
                if ($primer_tipo !== false) {
                    $id_tipo_meta = (int)$primer_tipo;
                }
            }

            $stmt = $repositorio->insertarMeta();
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

            return array("status" => "success", "mensaje" => "Meta creada correctamente.");
        } catch (Throwable $e) {
            throw $e;
        }
    }

    // 2. AGREGAR AHORRO (DESCUENTA DE LA CUENTA DISPONIBLE)
    if ($accion === 'abonar') {
        $id_meta = isset($entrada['id_meta']) ? (int)$entrada['id_meta'] : 0;
        $monto   = montoApi($entrada['monto_abono'] ?? null);

        if ($id_meta <= 0 || $monto <= 0) {
            throw new DatosInvalidos("Monto de ahorro inválido.");
        }

        try {
            $pdo->beginTransaction();

            $stmtCuenta = $repositorio->cuentaPrincipal();
            $stmtCuenta->execute(array('user' => $id_usuario));
            $cuenta = $stmtCuenta->fetch(PDO::FETCH_ASSOC);

            if (!$cuenta) {
                throw new DomainException("No tienes una cuenta activa.");
            }

            $saldo_disponible = (float)$cuenta['SALDO'];
            $id_cuenta        = (int)$cuenta['ID_CUENTA'];

            if ($monto > $saldo_disponible) {
                throw new DomainException("Saldo insuficiente. Disponible: $" . number_format($saldo_disponible, 2, ',', '.'));
            }

            $stmtCheck = $repositorio->buscarProgreso();
            $stmtCheck->execute(array('meta' => $id_meta, 'user' => $id_usuario));
            $meta = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$meta) {
                throw new DomainException("La meta no existe.");
            }

            $restante_meta = max(0, (float)$meta['MONTO_OBJETIVO'] - (float)$meta['MONTO_ACTUAL']);
            if ($monto > $restante_meta) {
                throw new DomainException("Supera el restante de la meta ($" . number_format($restante_meta, 2, ',', '.') . ").");
            }

            $repositorio->descontarDeCuenta()
                ->execute(array('monto' => $monto, 'cuenta' => $id_cuenta));

            $repositorio->sumarAMeta()
                ->execute(array('monto' => $monto, 'meta' => $id_meta, 'user' => $id_usuario));

            // El historial se guarda en la misma transacción que los saldos.
            $repositorio->insertarHistorial()
                ->execute(array('meta' => $id_meta, 'cuenta' => $id_cuenta, 'monto' => $monto));

            $pdo->commit();
            return array("status" => "success", "mensaje" => "Ahorro transferido con éxito.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // 3. SACAR DINERO (DEVUELVE A LA CUENTA DISPONIBLE)
    if ($accion === 'retirar') {
        $id_meta = isset($entrada['id_meta']) ? (int)$entrada['id_meta'] : 0;
        $monto   = montoApi($entrada['monto_retiro'] ?? null);

        if ($id_meta <= 0 || $monto <= 0) {
            throw new DatosInvalidos("Monto de retiro inválido.");
        }

        try {
            $pdo->beginTransaction();

            $stmtCheck = $repositorio->saldoDeMeta();
            $stmtCheck->execute(array('meta' => $id_meta, 'user' => $id_usuario));
            $ahorrado_actual = $stmtCheck->fetchColumn();

            if ($ahorrado_actual === false) {
                throw new DomainException("La meta no existe.");
            }

            $ahorrado_actual = (float)$ahorrado_actual;
            if ($monto > $ahorrado_actual) {
                throw new DomainException("No puedes sacar más de lo ahorrado ($" . number_format($ahorrado_actual, 2, ',', '.') . ").");
            }

            $stmtCuenta = $repositorio->idCuentaPrincipal();
            $stmtCuenta->execute(array('user' => $id_usuario));
            $id_cuenta = $stmtCuenta->fetchColumn();

            if ($id_cuenta === false) {
                throw new DomainException("No tienes una cuenta activa.");
            }

            $repositorio->restarDeMeta()
                ->execute(array('monto' => $monto, 'meta' => $id_meta, 'user' => $id_usuario));

            $repositorio->abonarACuenta()
                ->execute(array('monto' => $monto, 'cuenta' => $id_cuenta));

            // El historial se guarda en la misma transacción que los saldos.
            $repositorio->insertarHistorial()
                ->execute(array('meta' => $id_meta, 'cuenta' => $id_cuenta, 'monto' => -$monto));

            $pdo->commit();
            return array("status" => "success", "mensaje" => "Dinero devuelto a tu saldo disponible.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // 4. ELIMINAR META (DEVUELVE EL SALDO AHORRADO A LA CUENTA)
    if ($accion === 'eliminar') {
        $id_meta = isset($entrada['id_meta']) ? (int)$entrada['id_meta'] : 0;

        if ($id_meta <= 0) {
            throw new DatosInvalidos("ID de meta no válido.");
        }

        try {
            $pdo->beginTransaction();

            $stmtCheck = $repositorio->saldoDeMeta();
            $stmtCheck->execute(array('meta' => $id_meta, 'user' => $id_usuario));
            $monto_ahorrado = $stmtCheck->fetchColumn();

            if ($monto_ahorrado === false) {
                throw new DomainException("La meta no existe.");
            }

            if ((float)$monto_ahorrado > 0) {
                $repositorio->abonarACuentaPrincipal()
                    ->execute(array('monto' => (float)$monto_ahorrado, 'user' => $id_usuario));
            }

            $repositorio->eliminarHistorial()->execute(array('meta' => $id_meta));
            $repositorio->eliminarMeta()->execute(array('meta' => $id_meta, 'user' => $id_usuario));

            $pdo->commit();
            return array("status" => "success", "mensaje" => "Meta eliminada y saldo devuelto.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    throw new DatosInvalidos('Selecciona una acción de metas válida.');
}

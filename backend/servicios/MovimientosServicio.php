<?php
require_once __DIR__ . '/../repositorios/MovimientosRepositorio.php';
require_once __DIR__ . '/validacion.php';

// Acepta una fecha de calendario o el formato fecha y hora de clientes anteriores.
function fechaMovimientoValida(string $fecha): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?: (?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d)?$/D', $fecha, $partes)) {
        return false;
    }
    return checkdate((int)$partes[2], (int)$partes[3], (int)$partes[1]);
}

/** HU-03. Ajusta la cuenta al registrar, editar o eliminar un ingreso o gasto. */
function procesarMovimientos(MovimientosRepositorio $repositorio, PDO $pdo, int $id_usuario, array $entrada): array
{
    $accion = isset($entrada['accion']) ? trim($entrada['accion']) : '';

    // 1. EDITAR MOVIMIENTO (MONTO, DESCRIPCIÓN Y FECHA)
    if ($accion === 'editar_movimiento') {
        $tipo        = isset($entrada['tipo']) ? trim($entrada['tipo']) : '';
        $id_mov      = isset($entrada['id_movimiento']) ? (int)$entrada['id_movimiento'] : 0;
        $nuevo_monto = montoApi($entrada['nuevo_monto'] ?? null);
        $nueva_desc  = isset($entrada['nueva_descripcion']) ? trim($entrada['nueva_descripcion']) : '';
        $nueva_fecha = isset($entrada['nueva_fecha']) ? trim($entrada['nueva_fecha']) : '';

        if (!in_array($tipo, array('ingreso', 'gasto')) || $id_mov <= 0 || $nuevo_monto <= 0) {
            throw new DatosInvalidos("Datos inválidos para editar el movimiento.");
        }

        if (empty($nueva_desc)) {
            $nueva_desc = ($tipo === 'ingreso') ? 'Ingreso registrado' : 'Gasto registrado';
        }

        if ($nueva_fecha !== '' && !fechaMovimientoValida($nueva_fecha)) {
            throw new DatosInvalidos("Selecciona una fecha válida.");
        }

        $solo_dia  = !empty($nueva_fecha) ? substr(trim($nueva_fecha), 0, 10) : date('Y-m-d');
        $fecha_sql = $solo_dia . ' ' . date('H:i:s');

        $tabla  = ($tipo === 'ingreso') ? 'ingreso' : 'gasto';
        $col_id = ($tipo === 'ingreso') ? 'ID_INGRESO' : 'ID_GASTO';

        try {
            $pdo->beginTransaction();

            $stmt = $repositorio->bloquearMovimiento($tabla, $col_id);
            $stmt->execute(array('id' => $id_mov, 'user' => $id_usuario));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new DomainException("El movimiento no existe o no tienes permiso para editarlo.");
            }

            $monto_anterior = (float)$row['MONTO'];
            $diferencia     = $nuevo_monto - $monto_anterior;

            if ($tipo === 'gasto' && $diferencia > 0) {
                $cuenta = !empty($row['ID_CUENTA'])
                    ? $repositorio->bloquearSaldoDeCuenta()
                    : $repositorio->bloquearSaldoPrincipal();
                $parametros = ['user' => $id_usuario];
                if (!empty($row['ID_CUENTA'])) $parametros['cuenta'] = $row['ID_CUENTA'];
                $cuenta->execute($parametros);
                $disponible = $cuenta->fetchColumn();
                if ($disponible === false || $diferencia > (float)$disponible) {
                    throw new DomainException('El saldo disponible no cubre el aumento del gasto.');
                }
            }

            $col_fecha = 'FECHA';
            if (array_key_exists('FECHA_INGRESO', $row)) $col_fecha = 'FECHA_INGRESO';
            if (array_key_exists('FECHA_GASTO', $row))   $col_fecha = 'FECHA_GASTO';

            $repositorio->editarMovimiento($tabla, $col_fecha, $col_id)->execute(array(
                'monto' => $nuevo_monto,
                'desc'  => $nueva_desc,
                'fecha' => $fecha_sql,
                'id'    => $id_mov,
                'user'  => $id_usuario
            ));

            if ($tipo === 'ingreso') {
                if (!empty($row['ID_CUENTA'])) {
                    $repositorio->abonarDiferenciaACuenta()
                        ->execute(array('dif' => $diferencia, 'cuenta' => $row['ID_CUENTA']));
                } else {
                    $repositorio->abonarDiferenciaACuentaPrincipal()
                        ->execute(array('dif' => $diferencia, 'user' => $id_usuario));
                }
            } else {
                if (!empty($row['ID_CUENTA'])) {
                    $repositorio->descontarDiferenciaDeCuenta()
                        ->execute(array('dif' => $diferencia, 'cuenta' => $row['ID_CUENTA']));
                } else {
                    $repositorio->descontarDiferenciaDeCuentaPrincipal()
                        ->execute(array('dif' => $diferencia, 'user' => $id_usuario));
                }
            }

            $pdo->commit();
            return array("status" => "success", "mensaje" => "Movimiento actualizado correctamente.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    // 2. ELIMINAR MOVIMIENTO (DESDE MOVIMIENTOS.PHP)
    if ($accion === 'eliminar') {
        $tipo   = isset($entrada['tipo']) ? trim($entrada['tipo']) : '';
        $id_mov = isset($entrada['id_movimiento']) ? (int)$entrada['id_movimiento'] : 0;

        if (!in_array($tipo, array('ingreso', 'gasto')) || $id_mov <= 0) {
            throw new DatosInvalidos("Datos inválidos para eliminar el movimiento.");
        }

        $tabla  = ($tipo === 'ingreso') ? 'ingreso' : 'gasto';
        $col_id = ($tipo === 'ingreso') ? 'ID_INGRESO' : 'ID_GASTO';

        try {
            $pdo->beginTransaction();

            $stmt = $repositorio->bloquearMovimiento($tabla, $col_id);
            $stmt->execute(array('id' => $id_mov, 'user' => $id_usuario));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new DomainException("El movimiento ya no existe.");
            }

            $monto_mov = (float)$row['MONTO'];

            if ($tipo === 'ingreso') {
                if (!empty($row['ID_CUENTA'])) {
                    $repositorio->descontarDeCuenta()
                        ->execute(array('monto' => $monto_mov, 'cuenta' => $row['ID_CUENTA']));
                } else {
                    $repositorio->descontarDeCuentaPrincipal()
                        ->execute(array('monto' => $monto_mov, 'user' => $id_usuario));
                }
            } else {
                if (!empty($row['ID_CUENTA'])) {
                    $repositorio->abonarACuenta()
                        ->execute(array('monto' => $monto_mov, 'cuenta' => $row['ID_CUENTA']));
                } else {
                    $repositorio->abonarACuentaPrincipal()
                        ->execute(array('monto' => $monto_mov, 'user' => $id_usuario));
                }
            }

            $repositorio->eliminarMovimiento($tabla, $col_id)
                ->execute(array('id' => $id_mov, 'user' => $id_usuario));

            $pdo->commit();
            return array("status" => "success", "mensaje" => "Movimiento eliminado correctamente.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    // 3. REGISTRAR NUEVO INGRESO O GASTO (DESDE DASHBOARD.PHP)
    $tipo_mov    = isset($entrada['tipo']) ? trim($entrada['tipo']) : (isset($entrada['tipo_movimiento']) ? trim($entrada['tipo_movimiento']) : '');
    $monto       = montoApi($entrada['monto'] ?? null);
    $descripcion = isset($entrada['descripcion']) ? trim($entrada['descripcion']) : '';
    $id_cat      = isset($entrada['id_categoria']) && $entrada['id_categoria'] !== '' ? (int)$entrada['id_categoria'] : null;
    $fecha_input = isset($entrada['fecha']) && !empty($entrada['fecha']) ? trim($entrada['fecha']) : date('Y-m-d H:i:s');

    if (!fechaMovimientoValida($fecha_input)) {
        throw new DatosInvalidos("Selecciona una fecha válida.");
    }

    $tipo_mov = strtolower($tipo_mov);
    if ($tipo_mov === 'ingresos') $tipo_mov = 'ingreso';
    if ($tipo_mov === 'gastos')   $tipo_mov = 'gasto';

    if (!in_array($tipo_mov, array('ingreso', 'gasto')) || $monto <= 0) {
        throw new DatosInvalidos("Verifica el tipo de movimiento y que el monto sea mayor a 0.");
    }

    try {
        $pdo->beginTransaction();

        $stmtCuenta = $repositorio->cuentaPrincipal();
        $stmtCuenta->execute(array('user' => $id_usuario));
        $cuenta = $stmtCuenta->fetch(PDO::FETCH_ASSOC);

        if (!$cuenta) {
            $repositorio->crearCuentaPrincipal()
                ->execute(array('user' => $id_usuario));
            $id_cuenta        = (int)$pdo->lastInsertId();
            $saldo_disponible = 0.0;
        } else {
            $id_cuenta        = (int)$cuenta['ID_CUENTA'];
            $saldo_disponible = (float)$cuenta['SALDO'];
        }

        if ($tipo_mov === 'gasto' && $monto > $saldo_disponible) {
            throw new DomainException("Saldo insuficiente para registrar este gasto. Disponible: $" . number_format($saldo_disponible, 2, ',', '.'));
        }

        if ($id_cat === null || $id_cat <= 0) {
            $stmtCat = $repositorio->primeraCategoria();
            $primera_cat = $stmtCat ? $stmtCat->fetchColumn() : false;
            $id_cat = ($primera_cat !== false) ? (int)$primera_cat : 1;
        }

        $tabla = ($tipo_mov === 'ingreso') ? 'ingreso' : 'gasto';
        if (empty($descripcion)) {
            $descripcion = ($tipo_mov === 'ingreso') ? 'Ingreso registrado' : 'Gasto registrado';
        }

        // Detectar columnas reales de la tabla destino
        $colsStmt = $repositorio->columnasDeMovimiento($tabla);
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

        $repositorio->insertarMovimiento($tabla, $campos, $valores)->execute($params);

        if ($tipo_mov === 'ingreso') {
            $repositorio->abonarACuenta()
                ->execute(array('monto' => $monto, 'cuenta' => $id_cuenta));
        } else {
            $repositorio->descontarDeCuenta()
                ->execute(array('monto' => $monto, 'cuenta' => $id_cuenta));
        }

        $pdo->commit();
        return array("status" => "success", "mensaje" => ucfirst($tipo_mov) . " registrado correctamente.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

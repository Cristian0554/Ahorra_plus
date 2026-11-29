<?php
// HU-03. Presenta el historial y el formulario para editar monto, descripción y fecha.
// Carga los ingresos y gastos para mostrar el historial y sus acciones de edición.
require_once __DIR__ . '/config/sesion-pagina.php';
$pagina_activa = 'movimientos';

require_once __DIR__ . '/config/conexion.php';

$id_usuario     = (int)$_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
$email_usuario  = $_SESSION['usuario_email'] ?? 'usuario@email.com';

$iniciales = inicialesUsuario(explode(' ', trim($nombre_usuario)));

$ingresos_mes = 0.0;
$gastos_mes   = 0.0;
$movimientos  = [];

try {
    $stmtIngMes = $pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = :id AND MONTH(FECHA) = MONTH(CURRENT_DATE()) AND YEAR(FECHA) = YEAR(CURRENT_DATE())");
    $stmtIngMes->execute(['id' => $id_usuario]);
    $ingresos_mes = (float)$stmtIngMes->fetchColumn();

    $stmtGasMes = $pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = :id AND MONTH(FECHA) = MONTH(CURRENT_DATE()) AND YEAR(FECHA) = YEAR(CURRENT_DATE())");
    $stmtGasMes->execute(['id' => $id_usuario]);
    $gastos_mes = (float)$stmtGasMes->fetchColumn();

    $sqlMov = "
        SELECT i.ID_INGRESO AS id, 'ingreso' AS tipo, i.DESCRIPCION AS descripcion,
               COALESCE(c.NOMBRE, 'Ingreso') AS categoria, i.MONTO AS monto, i.FECHA AS fecha
        FROM ingreso i
        LEFT JOIN categoria c ON i.ID_CATEGORIA = c.ID_CATEGORIA
        WHERE i.ID_USUARIO = :id1
        UNION ALL
        SELECT g.ID_GASTO AS id, 'gasto' AS tipo, g.DESCRIPCION AS descripcion,
               COALESCE(c.NOMBRE, 'Gasto') AS categoria, g.MONTO AS monto, g.FECHA AS fecha
        FROM gasto g
        LEFT JOIN categoria c ON g.ID_CATEGORIA = c.ID_CATEGORIA
        WHERE g.ID_USUARIO = :id2
        ORDER BY fecha DESC, id DESC
    ";
    $stmtMov = $pdo->prepare($sqlMov);
    $stmtMov->execute(['id1' => $id_usuario, 'id2' => $id_usuario]);
    $movimientos = $stmtMov->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$balance_neto = $ingresos_mes - $gastos_mes;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <script src="js/tema.js?v=2" data-preferencia="<?= htmlspecialchars($tema_usuario, ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="css/tema.css?v=1">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahorra+ | Movimientos</title>
    <style>
        <?php include __DIR__ . '/css/dashboard.css'; ?>
        <?php include __DIR__ . '/css/metas.css'; ?>
        <?php include __DIR__ . '/css/movimientos.css'; ?>
        <?php include __DIR__ . '/css/responsive.css'; ?>
    </style>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/avisos.css?v=1">
</head>
<body>

    <?php require __DIR__ . '/config/barra-lateral.php'; ?>

    <main class="main-content">
        <div class="mov-topbar">
            <div class="mov-topbar-title">
                <h1>Movimientos 💳</h1>
                <p>Historial completo de ingresos y gastos</p>
            </div>
            <div class="mov-topbar-actions">
                <button type="button" class="btn-icon-round" onclick="window.location.reload()" title="Actualizar">
                    <i data-lucide="refresh-cw" style="width: 16px;"></i>
                </button>
                <div class="avatar-top-badge"><?php echo $iniciales; ?></div>
            </div>
        </div>

        <section class="mov-kpi-grid">
            <div class="mov-kpi-card">
                <div class="mov-kpi-icon" style="background: var(--fondo-verde, #dcfce7); color: var(--texto-verde, #16a34a);">
                    <i data-lucide="trending-up" style="width: 22px;"></i>
                </div>
                <div>
                    <div class="mov-kpi-val">$<?php echo number_format($ingresos_mes, 2, ',', '.'); ?></div>
                    <div class="mov-kpi-lbl">Ingresos del mes</div>
                </div>
            </div>

            <div class="mov-kpi-card">
                <div class="mov-kpi-icon" style="background: var(--fondo-rojo, #fee2e2); color: var(--texto-rojo, #dc2626);">
                    <i data-lucide="trending-down" style="width: 22px;"></i>
                </div>
                <div>
                    <div class="mov-kpi-val">$<?php echo number_format($gastos_mes, 2, ',', '.'); ?></div>
                    <div class="mov-kpi-lbl">Gastos del mes</div>
                </div>
            </div>

            <div class="mov-kpi-card">
                <div class="mov-kpi-icon" style="background: var(--fondo-azul, #e0f2fe); color: var(--texto-azul, #2563eb);">
                    <i data-lucide="wallet" style="width: 22px;"></i>
                </div>
                <div>
                    <div class="mov-kpi-val">
                        <?php echo ($balance_neto >= 0 ? '+$' : '-$') . number_format(abs($balance_neto), 2, ',', '.'); ?>
                    </div>
                    <div class="mov-kpi-lbl">Balance neto</div>
                </div>
            </div>
        </section>

        <section class="mov-panel">
            <div class="mov-filtros-bar">
                <div class="mov-buscador-tabla">
                    <i data-lucide="search"></i>
                    <input type="text" id="inputBuscarMovimiento" placeholder="Buscar por descripción o categoría...">
                </div>
                <div class="mov-pills-grupo">
                    <button type="button" class="pill-filtro-mov activo" data-filtro="ingreso" aria-pressed="true">Ingresos</button>
                    <button type="button" class="pill-filtro-mov" data-filtro="gasto" aria-pressed="false">Gastos</button>
                    <button type="button" class="pill-filtro-mov" data-filtro="todos" aria-pressed="false">Todos</button>
                </div>
            </div>

            <div class="mov-tabla-wrapper">
                <table class="mov-tabla">
                    <thead>
                        <tr>
                            <th>DESCRIPCIÓN</th>
                            <th>CATEGORÍA</th>
                            <th>FECHA</th>
                            <th style="text-align: right;">MONTO</th>
                            <th style="text-align: right;">ACCIONES</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($movimientos)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px; color: #94a3b8; font-weight: 700;">
                                    No hay movimientos registrados aún.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($movimientos as $mov):
                                $es_ingreso = ($mov['tipo'] === 'ingreso');
                                $desc       = $mov['descripcion'] ?: ($es_ingreso ? 'Ingreso registrado' : 'Gasto registrado');
                                $cat        = $mov['categoria'];
                                $monto      = (float)$mov['monto'];
                                $ts         = !empty($mov['fecha']) ? strtotime($mov['fecha']) : false;
                                $fecha_fmt  = $ts ? date('d/m/Y', $ts) : '--';
                                $fecha_iso  = $ts ? date('Y-m-d', $ts) : date('Y-m-d');
                                $busqueda   = strtolower($desc . ' ' . $cat);
                            ?>
                            <tr class="fila-movimiento" data-tipo="<?php echo $mov['tipo']; ?>" data-busqueda="<?php echo htmlspecialchars($busqueda); ?>">
                                <td>
                                    <div class="mov-desc-cell">
                                        <div class="mov-row-icon" style="background: <?php echo $es_ingreso ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo $es_ingreso ? '#16a34a' : '#dc2626'; ?>;">
                                            <i data-lucide="<?php echo $es_ingreso ? 'briefcase' : 'shopping-cart'; ?>" style="width: 18px;"></i>
                                        </div>
                                        <div>
                                            <div class="mov-desc-titulo"><?php echo htmlspecialchars($desc); ?></div>
                                            <div class="mov-desc-sub"><?php echo $es_ingreso ? 'Ingreso' : 'Gasto'; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-cat-mov" style="background: <?php echo $es_ingreso ? '#dcfce7' : '#fef3c7'; ?>; color: <?php echo $es_ingreso ? '#15803d' : '#b45309'; ?>;">
                                        <?php echo htmlspecialchars($cat); ?>
                                    </span>
                                </td>
                                <td class="mov-fecha-txt"><?php echo $fecha_fmt; ?></td>
                                <td class="<?php echo $es_ingreso ? 'mov-monto-pos' : 'mov-monto-neg'; ?>">
                                    <?php echo ($es_ingreso ? '+$' : '-$') . number_format($monto, 2, ',', '.'); ?>
                                </td>
                                <td>
                                    <div class="mov-acciones-cell">
                                        <button type="button" class="btn-mov-edit" title="Editar movimiento"
                                                data-id="<?php echo $mov['id']; ?>"
                                                data-tipo="<?php echo $mov['tipo']; ?>"
                                                data-monto="<?php echo $monto; ?>"
                                                data-fecha="<?php echo $fecha_iso; ?>"
                                                data-desc="<?php echo htmlspecialchars($desc); ?>">
                                            <i data-lucide="pencil" style="width: 15px;"></i>
                                        </button>
                                        <button type="button" class="btn-mov-del" title="Eliminar movimiento"
                                                data-id="<?php echo $mov['id']; ?>"
                                                data-tipo="<?php echo $mov['tipo']; ?>"
                                                data-desc="<?php echo htmlspecialchars($desc); ?>">
                                            <i data-lucide="trash-2" style="width: 15px;"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr id="sinCoincidenciasMov" hidden>
                                <td colspan="5" style="text-align: center; padding: 40px; color: var(--texto-secundario);">
                                    No hay movimientos para este filtro.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- MODAL: EDITAR MOVIMIENTO COMPLETO (DESCRIPCIÓN, FECHA Y MONTO) -->
    <div id="modalEditarMontoMov" class="modal-overlay-metas">
        <div class="modal-box-meta" style="max-width: 440px;">
            <div class="modal-meta-header">
                <div>
                    <h3>Editar Movimiento ✏️</h3>
                    <p id="editDescMovimiento">Movimiento seleccionado</p>
                </div>
                <button type="button" class="btn-cerrar-x" id="btnCerrarEditarMov">
                    <i data-lucide="x" style="width: 18px;"></i>
                </button>
            </div>
            <form id="formEditarMontoMov" class="modal-meta-body">
                <input type="hidden" name="id_movimiento" id="editIdMovimiento">
                <input type="hidden" name="tipo" id="editTipoMovimiento">

                <div style="margin-bottom: 14px;">
                    <label class="campo-label">Descripción</label>
                    <input type="text" name="nueva_descripcion" id="editNuevaDescripcion" class="campo-input" required>
                </div>

                <div class="form-row-2" style="margin-bottom: 16px;">
                    <div>
                        <label class="campo-label">Monto ($)</label>
                        <input type="text" inputmode="decimal" data-dinero name="nuevo_monto" id="editNuevoMonto" class="campo-input" required>
                    </div>
                    <div>
                        <label class="campo-label">Fecha de creación</label>
                        <input type="date" name="nueva_fecha" id="editNuevaFecha" class="campo-input" required>
                    </div>
                </div>

                <div class="modal-meta-footer">
                    <button type="button" class="btn-cancelar-meta" id="btnCancelarEditarMov">Cancelar</button>
                    <button type="submit" class="btn-crear-meta-submit" id="btnSubmitEditarMov">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/avisos.js?v=1"></script>
    <script src="js/sesion.js?v=3"></script>
    <script src="js/movimientos.js?v=6"></script>
    <script src="js/responsive.js?v=2"></script>
    <script src="js/dinero.js?v=1"></script>
    <script src="js/recarga-local.js?v=1"></script>
</body>
</html>
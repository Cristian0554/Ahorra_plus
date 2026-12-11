<?php
require_once __DIR__ . '/backend/repositorios/PaginasRepositorio.php';
// HU-04. Muestra el objetivo, el avance y cuánto dinero falta para cada meta.
// Consulta el saldo y las metas, calcula el avance y presenta los formularios de ahorro.
require_once __DIR__ . '/config/sesion-pagina.php';
$pagina_activa = 'metas';

require_once __DIR__ . '/config/conexion.php';

$id_usuario     = (int)$_SESSION['usuario_id'];
$nombre_usuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
$email_usuario  = $_SESSION['usuario_email'] ?? 'usuario@email.com';

$iniciales = inicialesUsuario(explode(' ', trim($nombre_usuario)));

// Consultar saldo disponible actual en cuenta
$saldo_disponible = 0.0;
try {
    $stmtSaldo = PaginasRepositorio::saldoDisponible($pdo);
    $stmtSaldo->execute(['id' => $id_usuario]);
    $saldo_disponible = (float)$stmtSaldo->fetchColumn();
} catch (Exception $e) {}

// Consultar metas del usuario conectado
$metas = [];
$total_ahorrado = 0.0;
$metas_activas  = 0;
$completadas    = 0;
$proximo_venc   = null;

try {
    $stmt = PaginasRepositorio::listarMetas($pdo);
    $stmt->execute(['id' => $id_usuario]);
    $metas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $meses_es = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    $fecha_minima = null;

    foreach ($metas as $m) {
        $actual   = (float)$m['MONTO_ACTUAL'];
        $objetivo = (float)$m['MONTO_OBJETIVO'];
        $total_ahorrado += $actual;

        if ($objetivo > 0 && $actual >= $objetivo) {
            $completadas++;
        } else {
            $metas_activas++;
            if (!empty($m['FECHA_LIMITE'])) {
                $ts = strtotime($m['FECHA_LIMITE']);
                if ($ts && ($fecha_minima === null || $ts < $fecha_minima)) {
                    $fecha_minima = $ts;
                    $proximo_venc = $meses_es[(int)date('m', $ts) - 1] . ' ' . date('Y', $ts);
                }
            }
        }
    }
} catch (Exception $e) {}

$tiene_metas = !empty($metas);

$estilos_categoria = [
    'Vacaciones' => ['emoji' => '🏖️', 'bg' => '#e0f2fe', 'color' => '#1d4ed8'],
    'Emergencia' => ['emoji' => '🛡️', 'bg' => '#dcfce7', 'color' => '#16a34a'],
    'Tecnología' => ['emoji' => '💻', 'bg' => '#f3e8ff', 'color' => '#9333ea'],
    'Hogar'      => ['emoji' => '🏠', 'bg' => '#ffedd5', 'color' => '#ea580c'],
    'Educación'  => ['emoji' => '🎓', 'bg' => '#e0e7ff', 'color' => '#4338ca'],
    'Vehículo'   => ['emoji' => '🚗', 'bg' => '#fee2e2', 'color' => '#dc2626'],
    'Evento'     => ['emoji' => '💍', 'bg' => '#fef3c7', 'color' => '#f59e0b'],
    'Inversión'  => ['emoji' => '📈', 'bg' => '#ccfbf1', 'color' => '#0d9488'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <script src="js/tema.js?v=2" data-preferencia="<?= htmlspecialchars($tema_usuario, ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="css/tema.css?v=1">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahorra+ | Mis Metas</title>
    <style>
        <?php include __DIR__ . '/css/dashboard.css'; ?>
        <?php include __DIR__ . '/css/metas.css'; ?>
        <?php include __DIR__ . '/css/responsive.css'; ?>
    </style>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/avisos.css?v=1">
    <meta name="csrf-escritura" content="<?= htmlspecialchars($_SESSION['csrf_escritura'], ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>

    <?php require __DIR__ . '/config/barra-lateral.php'; ?>

    <main class="main-content">
        <!-- 4 KPI SUPERIORES -->
        <section class="kpi-grid">
            <div class="kpi-card" style="display: flex; align-items: center; gap: 14px;">
                <div class="kpi-icon-circ" style="background: var(--fondo-verde, #dcfce7); color: var(--texto-verde, #16a34a); margin: 0;">
                    <i data-lucide="piggy-bank" style="width: 22px;"></i>
                </div>
                <div>
                    <div class="kpi-value" style="margin: 0; font-size: 1.35rem;">
                        <?php echo $tiene_metas ? '$' . number_format($total_ahorrado, 0, ',', '.') : '$0'; ?>
                    </div>
                    <div class="kpi-label">Total ahorrado</div>
                </div>
            </div>

            <div class="kpi-card" style="display: flex; align-items: center; gap: 14px;">
                <div class="kpi-icon-circ" style="background: var(--fondo-azul, #e0f2fe); color: var(--texto-azul, #2563eb); margin: 0;">
                    <i data-lucide="target" style="width: 22px;"></i>
                </div>
                <div>
                    <div class="kpi-value" style="margin: 0; font-size: 1.35rem;"><?php echo $metas_activas; ?></div>
                    <div class="kpi-label">Metas activas</div>
                </div>
            </div>

            <div class="kpi-card" style="display: flex; align-items: center; gap: 14px;">
                <div class="kpi-icon-circ" style="background: var(--fondo-verde, #dcfce7); color: var(--texto-verde, #16a34a); margin: 0;">
                    <i data-lucide="check-circle-2" style="width: 22px;"></i>
                </div>
                <div>
                    <div class="kpi-value" style="margin: 0; font-size: 1.35rem;"><?php echo $completadas; ?></div>
                    <div class="kpi-label">Completadas</div>
                </div>
            </div>

            <div class="kpi-card" style="display: flex; align-items: center; gap: 14px;">
                <div class="kpi-icon-circ" style="background: var(--fondo-amarillo, #fef3c7); color: #f59e0b; margin: 0;">
                    <i data-lucide="clock" style="width: 22px;"></i>
                </div>
                <div>
                    <div class="kpi-value" style="margin: 0; font-size: 1.35rem;">
                        <?php echo $proximo_venc ? $proximo_venc : '--'; ?>
                    </div>
                    <div class="kpi-label">Próximo vencimiento</div>
                </div>
            </div>
        </section>

        <!-- BARRA DE TÍTULO Y BOTÓN + NUEVA META -->
        <div class="metas-header-bar">
            <h3>Todas las metas</h3>
            <button type="button" class="btn-nueva-meta" id="btnAbrirNuevaMeta">
                <i data-lucide="plus" style="width: 18px;"></i> Nueva meta
            </button>
        </div>

        <!-- LISTADO DE METAS O MENSAJE SIN REGISTROS -->
        <?php if (!$tiene_metas): ?>
            <div class="metas-vacio-card">
                <i data-lucide="target" style="width: 36px; height: 36px; color: #cbd5e1;"></i>
                <span>Sin metas registradas</span>
            </div>
        <?php else: ?>
            <section class="metas-grid">
                <?php
                $meses_cortos = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
                foreach ($metas as $meta):
                    $actual   = (float)$meta['MONTO_ACTUAL'];
                    $objetivo = (float)$meta['MONTO_OBJETIVO'];
                    $restante = max(0, $objetivo - $actual);
                    $pct      = ($objetivo > 0) ? min(100, round(($actual / $objetivo) * 100)) : 0;

                    $cat_nombre = $meta['CATEGORIA'] ?? 'Vacaciones';
                    $estilo     = $estilos_categoria[$cat_nombre] ?? $estilos_categoria['Vacaciones'];

                    $texto_vence = 'Sin fecha límite';
                    if (!empty($meta['FECHA_LIMITE'])) {
                        $ts = strtotime($meta['FECHA_LIMITE']);
                        if ($ts) {
                            $texto_vence = 'Vence: ' . $meses_cortos[(int)date('m', $ts) - 1] . ' ' . date('Y', $ts);
                        }
                    }
                ?>
                <div class="meta-card-item">
                    <div class="meta-card-top">
                        <div class="meta-title-group">
                            <div class="meta-cat-icon" style="background: <?php echo $estilo['bg']; ?>;">
                                <?php echo $estilo['emoji']; ?>
                            </div>
                            <div>
                                <h4><?php echo htmlspecialchars($meta['NOMBRE_META']); ?></h4>
                                <span><?php echo $texto_vence; ?></span>
                            </div>
                        </div>
                        <button type="button" class="btn-meta-menu" title="Eliminar meta"
                                data-id="<?php echo $meta['ID_META']; ?>"
                                data-nombre="<?php echo htmlspecialchars($meta['NOMBRE_META']); ?>">
                            <i data-lucide="more-horizontal" style="width: 16px;"></i>
                        </button>
                    </div>

                    <div>
                        <div class="meta-progress-labels">
                            <span style="color: var(--texto-principal, #0f172a);">$<?php echo number_format($actual, 0, ',', '.'); ?> ahorrados</span>
                            <span style="color: <?php echo $estilo['color']; ?>;"><?php echo $pct; ?>%</span>
                        </div>
                        <div class="meta-bar-track">
                            <div class="meta-bar-fill" style="width: <?php echo $pct; ?>%; background: <?php echo $estilo['color']; ?>;"></div>
                        </div>
                        <div class="meta-sub-values">
                            <span>Restante: $<?php echo number_format($restante, 0, ',', '.'); ?></span>
                            <span>Meta: $<?php echo number_format($objetivo, 0, ',', '.'); ?></span>
                        </div>
                    </div>

                    <div class="meta-card-actions">
                        <button type="button" class="btn-agregar-ahorro"
                                style="background: <?php echo $estilo['color']; ?>;"
                                data-id="<?php echo $meta['ID_META']; ?>"
                                data-nombre="<?php echo htmlspecialchars($meta['NOMBRE_META']); ?>">
                            Agregar ahorro
                        </button>
                        <button type="button" class="btn-sacar-dinero"
                                data-id="<?php echo $meta['ID_META']; ?>"
                                data-nombre="<?php echo htmlspecialchars($meta['NOMBRE_META']); ?>"
                                data-ahorrado="<?php echo $actual; ?>"
                                <?php echo ($actual <= 0) ? 'disabled title="No hay saldo ahorrado en esta meta"' : ''; ?>>
                            Sacar dinero
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>

    <!-- VENTANA EMERGENTE: NUEVA META -->
    <div id="modalNuevaMeta" class="modal-overlay-metas">
        <div class="modal-box-meta">
            <div class="modal-meta-header">
                <div>
                    <h3>Nueva Meta ✨</h3>
                    <p>Define tu objetivo financiero</p>
                </div>
                <button type="button" class="btn-cerrar-x" id="btnCerrarNuevaMeta">
                    <i data-lucide="x" style="width: 18px;"></i>
                </button>
            </div>

            <form id="formNuevaMeta" class="modal-meta-body">
                <div class="form-row-2">
                    <div>
                        <label class="campo-label" for="campo-nombre_meta">Nombre de la meta</label>
                        <input type="text" id="campo-nombre_meta" name="nombre_meta" class="campo-input" placeholder="Ej. Viaje a Europa" required>
                    </div>
                    <div>
                        <label class="campo-label" for="campo-monto_objetivo">Monto objetivo</label>
                        <input type="text" inputmode="decimal" data-dinero id="campo-monto_objetivo" name="monto_objetivo" class="campo-input" placeholder="5.000" required>
                    </div>
                </div>

                <span class="campo-label" id="etiquetaCategoriaMeta">Categoría</span>
                <input type="hidden" name="categoria" id="inputCategoriaMeta" value="Vacaciones">
                <div class="categorias-grid-modal" role="group" aria-labelledby="etiquetaCategoriaMeta">
                    <button type="button" class="cat-opcion-btn seleccionada" data-cat="Vacaciones">
                        <span class="cat-emoji">🏖️</span>
                        <span class="cat-texto">Vacaciones</span>
                    </button>
                    <button type="button" class="cat-opcion-btn" data-cat="Emergencia">
                        <span class="cat-emoji">🛡️</span>
                        <span class="cat-texto">Emergencia</span>
                    </button>
                    <button type="button" class="cat-opcion-btn" data-cat="Tecnología">
                        <span class="cat-emoji">💻</span>
                        <span class="cat-texto">Tecnología</span>
                    </button>
                    <button type="button" class="cat-opcion-btn" data-cat="Hogar">
                        <span class="cat-emoji">🏠</span>
                        <span class="cat-texto">Hogar</span>
                    </button>
                    <button type="button" class="cat-opcion-btn" data-cat="Educación">
                        <span class="cat-emoji">🎓</span>
                        <span class="cat-texto">Educación</span>
                    </button>
                    <button type="button" class="cat-opcion-btn" data-cat="Vehículo">
                        <span class="cat-emoji">🚗</span>
                        <span class="cat-texto">Vehículo</span>
                    </button>
                    <button type="button" class="cat-opcion-btn" data-cat="Evento">
                        <span class="cat-emoji">💍</span>
                        <span class="cat-texto">Evento</span>
                    </button>
                    <button type="button" class="cat-opcion-btn" data-cat="Inversión">
                        <span class="cat-emoji">📈</span>
                        <span class="cat-texto">Inversión</span>
                    </button>
                </div>

                <div class="form-row-2">
                    <div>
                        <label class="campo-label" for="campo-fecha_limite">Fecha límite</label>
                        <input type="date" id="campo-fecha_limite" name="fecha_limite" class="campo-input">
                    </div>
                    <div>
                        <label class="campo-label" for="campo-notas">Notas</label>
                        <input type="text" id="campo-notas" name="notas" class="campo-input" placeholder="Descripción opcional...">
                    </div>
                </div>

                <div class="modal-meta-footer">
                    <button type="button" class="btn-cancelar-meta" id="btnCancelarNuevaMeta">Cancelar</button>
                    <button type="submit" class="btn-crear-meta-submit" id="btnSubmitCrearMeta">Crear meta</button>
                </div>
            </form>
        </div>
    </div>

    <!-- VENTANA EMERGENTE: AGREGAR AHORRO -->
    <div id="modalAgregarAhorro" class="modal-overlay-metas">
        <div class="modal-box-meta" style="max-width: 400px;">
            <div class="modal-meta-header">
                <div>
                    <h3>Agregar Ahorro 💰</h3>
                    <p id="tituloMetaAbono">Meta seleccionada</p>
                </div>
                <button type="button" class="btn-cerrar-x" id="btnCerrarAbono">
                    <i data-lucide="x" style="width: 18px;"></i>
                </button>
            </div>
            <form id="formAgregarAhorro" class="modal-meta-body">
                <input type="hidden" name="id_meta" id="inputIdMetaAbono">

                <div style="background: var(--fondo-verde, #f0fdf4); border: 1px solid #bbf7d0; padding: 10px 14px; border-radius: 10px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--texto-verde, #166534);">Disponible en cuenta:</span>
                    <strong style="font-size: 0.95rem; color: var(--texto-verde, #15803d);">$<?php echo number_format($saldo_disponible, 2, ',', '.'); ?></strong>
                </div>

                <div style="margin-bottom: 16px;">
                    <label class="campo-label" for="campo-monto_abono">Monto a abonar ($)</label>
                    <input type="text" inputmode="decimal" data-dinero data-max="<?php echo $saldo_disponible; ?>" id="campo-monto_abono" name="monto_abono" class="campo-input" placeholder="Ej: 150.000" required>
                </div>
                <div class="modal-meta-footer">
                    <button type="button" class="btn-cancelar-meta" id="btnCancelarAbono">Cancelar</button>
                    <button type="submit" class="btn-crear-meta-submit" id="btnSubmitAbono" <?php echo ($saldo_disponible <= 0) ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : ''; ?>>
                        Confirmar ahorro
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- VENTANA EMERGENTE: SACAR DINERO -->
    <div id="modalSacarDinero" class="modal-overlay-metas">
        <div class="modal-box-meta" style="max-width: 400px;">
            <div class="modal-meta-header header-retiro">
                <div>
                    <h3>Sacar Dinero 💸</h3>
                    <p id="tituloMetaRetiro">Meta seleccionada</p>
                </div>
                <button type="button" class="btn-cerrar-x" id="btnCerrarRetiro">
                    <i data-lucide="x" style="width: 18px;"></i>
                </button>
            </div>
            <form id="formSacarDinero" class="modal-meta-body">
                <input type="hidden" name="id_meta" id="inputIdMetaRetiro">

                <div style="background: var(--fondo-rojo, #fef2f2); border: 1px solid #fecaca; padding: 10px 14px; border-radius: 10px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--texto-rojo, #991b1b);">Ahorrado en esta meta:</span>
                    <strong id="textoDisponibleMeta" style="font-size: 0.95rem; color: var(--texto-rojo, #dc2626);">$0,00</strong>
                </div>

                <div style="margin-bottom: 16px;">
                    <label class="campo-label" for="inputMontoRetiro">Monto a retirar hacia tu cuenta ($)</label>
                    <input type="text" inputmode="decimal" data-dinero name="monto_retiro" id="inputMontoRetiro" class="campo-input" placeholder="Ej: 50.000" required>
                </div>
                <div class="modal-meta-footer">
                    <button type="button" class="btn-cancelar-meta" id="btnCancelarRetiro">Cancelar</button>
                    <button type="submit" class="btn-crear-meta-submit" id="btnSubmitRetiro" style="background: #dc2626;">
                        Confirmar retiro
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/avisos.js?v=1"></script>
    <script src="js/sesion.js?v=3" data-aviso-largo></script>
    <script src="js/metas.js?v=8"></script>
    <script src="js/responsive.js?v=2"></script>
    <script src="js/dinero.js?v=1"></script>
    <script src="js/recarga-local.js?v=1"></script>
</body>
</html>
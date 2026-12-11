<?php
// HU-02 y HU-03. Reúne el resumen financiero y el formulario de registro de movimientos.
// Prepara la identidad del usuario; JavaScript consulta los indicadores y registra movimientos.
require_once __DIR__ . '/config/sesion-pagina.php';
$pagina_activa = 'dashboard';

$nombre_usuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
$email_usuario  = $_SESSION['usuario_email'] ?? 'usuario@email.com';

$partes_nombre = explode(' ', trim($nombre_usuario));
$iniciales = inicialesUsuario($partes_nombre);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <script src="js/tema.js?v=2" data-preferencia="<?= htmlspecialchars($tema_usuario, ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="css/tema.css?v=1">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahorra+ | Dashboard</title>
    <style>
        <?php include __DIR__ . '/css/dashboard.css'; ?>
        <?php include __DIR__ . '/css/metas.css'; ?>
        <?php include __DIR__ . '/css/responsive.css'; ?>

        /* Botones Verde (Ingreso) y Rojo (Gasto) */
        .btn-dash-ingreso {
            background: #15803d;
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 0.88rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s;
        }
        .btn-dash-ingreso:hover { background: #166534; transform: translateY(-1px); }

        .btn-dash-gasto {
            background: #dc2626;
            color: #ffffff;
            border: none;
            padding: 10px 18px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 0.88rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s;
        }
        .btn-dash-gasto:hover { background: #b91c1c; transform: translateY(-1px); }

        /* Estado Rojo del Modal cuando es Movimiento de Gasto */
        .modal-header-gasto {
            background: linear-gradient(135deg, #dc2626, #b91c1c) !important;
        }
        .btn-submit-gasto {
            background: #dc2626 !important;
        }
        .btn-submit-gasto:hover {
            background: #b91c1c !important;
        }
    </style>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/avisos.css?v=1">
    <meta name="csrf-escritura" content="<?= htmlspecialchars($_SESSION['csrf_escritura'], ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>

    <?php require __DIR__ . '/config/barra-lateral.php'; ?>

    <main class="main-content">
        <header class="top-header">
            <div class="top-left">
                <h2>Hola, <?php echo htmlspecialchars($partes_nombre[0]); ?> 👋</h2>
                <p>Resumen general de tus finanzas personales</p>
            </div>
            <div class="top-actions">
                <button type="button" class="btn-dash-ingreso" id="btnAbrirModalIngreso">
                    <i data-lucide="plus" style="width: 17px;"></i> Ingreso
                </button>
                <button type="button" class="btn-dash-gasto" id="btnAbrirModalGasto">
                    <i data-lucide="minus" style="width: 17px;"></i> Gasto
                </button>
                <button type="button" class="icon-btn" onclick="window.location.reload()" title="Actualizar">
                    <i data-lucide="refresh-cw" style="width: 16px;"></i>
                </button>
            </div>
        </header>

        <!-- 4 KPI -->
        <section class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-header">
                    <div class="kpi-icon-circ" style="background: var(--fondo-verde, #dcfce7); color: var(--texto-verde, #16a34a);">
                        <i data-lucide="wallet" style="width: 20px;"></i>
                    </div>
                </div>
                <div>
                    <div class="kpi-value" id="dashSaldoDisponible">$0,00</div>
                    <div class="kpi-label">Saldo disponible</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-header">
                    <div class="kpi-icon-circ" style="background: var(--fondo-verde, #dcfce7); color: var(--texto-verde, #16a34a);">
                        <i data-lucide="trending-up" style="width: 20px;"></i>
                    </div>
                </div>
                <div>
                    <div class="kpi-value" id="dashIngresosMes">$0,00</div>
                    <div class="kpi-label">Ingresos del mes</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-header">
                    <div class="kpi-icon-circ" style="background: var(--fondo-rojo, #fee2e2); color: var(--texto-rojo, #dc2626);">
                        <i data-lucide="trending-down" style="width: 20px;"></i>
                    </div>
                </div>
                <div>
                    <div class="kpi-value" id="dashGastosMes">$0,00</div>
                    <div class="kpi-label">Gastos del mes</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-header">
                    <div class="kpi-icon-circ" style="background: var(--fondo-azul, #e0f2fe); color: var(--texto-azul, #2563eb);">
                        <i data-lucide="piggy-bank" style="width: 20px;"></i>
                    </div>
                </div>
                <div>
                    <div class="kpi-value" id="dashTotalAhorrado">$0,00</div>
                    <div class="kpi-label">Total ahorrado</div>
                </div>
            </div>
        </section>

        <!-- GRÁFICAS -->
        <section class="charts-grid">
            <div class="card-grafica">
                <div class="card-header-flex">
                    <div>
                        <h3>Ingresos vs Gastos</h3>
                        <p>Flujo mensual</p>
                    </div>
                    <div class="time-pill-group">
                        <button type="button" class="btn-periodo-dash" data-periodo="3M">3M</button>
                        <button type="button" class="btn-periodo-dash active" data-periodo="6M">6M</button>
                        <button type="button" class="btn-periodo-dash" data-periodo="1A">1A</button>
                    </div>
                </div>

                <div style="height: 210px; width: 100%;">
                    <canvas id="graficaIngresosGastos"></canvas>
                </div>

                <div class="toggle-chart-container">
                    <button type="button" class="btn-toggle-serie activo-ingresos" id="btnToggleIngresos" aria-pressed="true">
                        <span class="indicador-color" style="background: #15803d;"></span> Ingresos
                    </button>
                    <button type="button" class="btn-toggle-serie activo-gastos desactivado" id="btnToggleGastos" aria-pressed="false">
                        <span class="indicador-color" style="background: #ef4444;"></span> Gastos
                    </button>
                </div>
            </div>

            <!-- GRÁFICA CIRCULAR CON BOTÓN PARA ALTERNAR GASTOS / INGRESOS -->
            <div class="card-grafica">
                <div class="card-header-flex">
                    <div>
                        <h3 id="tituloDonaDash">Distribución de ingresos</h3>
                        <p>Por categoría</p>
                    </div>
                    <div class="time-pill-group">
                        <button type="button" class="btn-tipo-dona active" data-dona="ingreso" aria-pressed="true">Ingresos</button>
                        <button type="button" class="btn-tipo-dona" data-dona="gasto" aria-pressed="false">Gastos</button>
                    </div>
                </div>
                <div class="distribucion-content">
                    <div style="width: 130px; height: 130px; flex-shrink: 0;">
                        <canvas id="graficaDistribucion"></canvas>
                    </div>
                    <div class="leyenda-cats" id="leyendaCategoriasDash"></div>
                </div>
            </div>
        </section>

        <!-- 3 BLOQUES INFERIORES -->
        <section class="bottom-grid">
            <div class="card-box">
                <div class="card-box-header">
                    <h3>Metas de ahorro</h3>
                    <a href="metas.php">Ver todas</a>
                </div>
                <div id="contenedorMetasDash"></div>
            </div>

            <div class="card-box">
                <div class="card-box-header">
                    <h3>Alertas recientes</h3>
                </div>
                <div class="alerta-item alerta-verde">
                    <i data-lucide="check-circle" style="width: 18px; flex-shrink: 0;"></i>
                    <div>
                        <h4>Control activo</h4>
                        <p>Tus movimientos y metas se sincronizan en tiempo real con tu cuenta.</p>
                    </div>
                </div>
                <div class="alerta-item alerta-amarillo">
                    <i data-lucide="bell" style="width: 18px; flex-shrink: 0;"></i>
                    <div>
                        <h4>Recordatorio de ahorro</h4>
                        <p>Revisa tus metas activas para mantener tu ritmo mensual.</p>
                    </div>
                </div>
            </div>

            <div class="card-box">
                <div class="card-box-header">
                    <h3>Últimos movimientos</h3>
                    <a href="movimientos.php">Ver todos</a>
                </div>
                <div id="contenedorMovimientosDash"></div>
            </div>
        </section>
    </main>

    <!-- MODAL DINÁMICO: MOVIMIENTO DE INGRESO (VERDE) O MOVIMIENTO DE GASTO (ROJO) -->
    <div id="modalNuevoMovimientoDash" class="modal-overlay-metas">
        <div class="modal-box-meta" style="max-width: 440px; max-height: calc(100dvh - 32px); overflow-y: auto;">
            <div class="modal-meta-header" id="headerModalMovDash">
                <div>
                    <h3 id="tituloModalMovDash">Movimiento de Ingreso 💵</h3>
                    <p id="subtituloModalMovDash">Registra una entrada de dinero en tu cuenta</p>
                </div>
                <button type="button" class="btn-cerrar-x" id="btnCerrarModalMovDash">
                    <i data-lucide="x" style="width: 18px;"></i>
                </button>
            </div>

            <form id="formNuevoMovimientoDash" class="modal-meta-body">
                <input type="hidden" name="tipo" id="inputTipoMovDash" value="ingreso">

                <div style="margin-bottom: 14px;">
                    <label class="campo-label" for="campo-monto">Monto ($)</label>
                    <input type="text" inputmode="decimal" data-dinero id="campo-monto" name="monto" class="campo-input" placeholder="Ej: 120.000" required>
                </div>

                <div style="margin-bottom: 14px;">
                    <label class="campo-label" for="inputDescMovDash">Descripción</label>
                    <input type="text" name="descripcion" id="inputDescMovDash" class="campo-input" placeholder="Ej: Pago de nómina" required>
                </div>

                <div style="margin-bottom: 16px;">
                    <label class="campo-label" for="selectCategoriaMovDash">Categoría</label>
                    <select name="id_categoria" id="selectCategoriaMovDash" class="campo-input"></select>
                </div>

                <div style="margin-bottom: 16px;">
                    <label class="campo-label" for="inputFechaMovDash">Fecha</label>
                    <input type="date" name="fecha" id="inputFechaMovDash" class="campo-input" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="modal-meta-footer">
                    <button type="button" class="btn-cancelar-meta" id="btnCancelarModalMovDash">Cancelar</button>
                    <button type="submit" class="btn-crear-meta-submit" id="btnSubmitMovDash">Guardar ingreso</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/avisos.js?v=1"></script>
    <script src="js/sesion.js?v=3"></script>
    <script src="js/series-grafico.js?v=1"></script>
    <script src="js/dashboard.js?v=9"></script>
    <script src="js/responsive.js?v=2"></script>
    <script src="js/dinero.js?v=1"></script>
    <script src="js/recarga-local.js?v=1"></script>
</body>
</html>
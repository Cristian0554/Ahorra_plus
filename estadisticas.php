<?php
// HU-05. Presenta series financieras, avance de metas y exportación.
// Prepara el período inicial; JavaScript carga las series y exporta el resumen.
require_once __DIR__ . '/config/sesion-pagina.php';
$pagina_activa = 'estadisticas';

$nombre_usuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
$email_usuario  = $_SESSION['usuario_email'] ?? 'usuario@email.com';

$iniciales = inicialesUsuario(explode(' ', trim($nombre_usuario)));

$meses_es = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$inicio_ts = strtotime("-5 months");
$texto_periodo = "Resumen del período " . $meses_es[(int)date('m', $inicio_ts) - 1] . " – " . $meses_es[(int)date('m') - 1] . " " . date('Y');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <script src="js/tema.js?v=2" data-preferencia="<?= htmlspecialchars($tema_usuario, ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="css/tema.css?v=1">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahorra+ | Estadísticas Financieras</title>
    <style>
        <?php include __DIR__ . '/css/dashboard.css'; ?>
        <?php include __DIR__ . '/css/movimientos.css'; ?>
        <?php include __DIR__ . '/css/estadisticas.css'; ?>
        <?php include __DIR__ . '/css/responsive.css'; ?>
    </style>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/avisos.css?v=1">
</head>
<body>

    <?php require __DIR__ . '/config/barra-lateral.php'; ?>

    <main class="main-content">
        <div class="mov-topbar">
            <div class="mov-topbar-title">
                <h1>Estadísticas Financieras 📊</h1>
                <p><?php echo $texto_periodo; ?></p>
            </div>
            <div class="mov-topbar-actions">
                <button type="button" class="btn-icon-round" onclick="window.location.reload()" title="Actualizar">
                    <i data-lucide="refresh-cw" style="width: 16px;"></i>
                </button>
                <div class="avatar-top-badge"><?php echo $iniciales; ?></div>
            </div>
        </div>

        <section class="est-kpi-grid">
            <div class="est-kpi-card">
                <div class="est-kpi-top">
                    <div class="est-kpi-icon" style="background: var(--fondo-verde, #dcfce7); color: var(--texto-verde, #16a34a);">
                        <i data-lucide="trending-up" style="width: 20px;"></i>
                    </div>
                    <span class="est-badge-var est-badge-pos" id="badgeVarIngresos">0%</span>
                </div>
                <div>
                    <div class="est-kpi-val" id="kpiIngresosTotales">$0</div>
                    <div class="est-kpi-lbl">Ingresos totales</div>
                </div>
            </div>

            <div class="est-kpi-card">
                <div class="est-kpi-top">
                    <div class="est-kpi-icon" style="background: var(--fondo-rojo, #fee2e2); color: var(--texto-rojo, #dc2626);">
                        <i data-lucide="trending-down" style="width: 20px;"></i>
                    </div>
                    <span class="est-badge-var est-badge-pos" id="badgeVarGastos">0%</span>
                </div>
                <div>
                    <div class="est-kpi-val" id="kpiGastosTotales">$0</div>
                    <div class="est-kpi-lbl">Gastos totales</div>
                </div>
            </div>

            <div class="est-kpi-card">
                <div class="est-kpi-top">
                    <div class="est-kpi-icon" style="background: var(--fondo-azul, #e0f2fe); color: var(--texto-azul, #2563eb);">
                        <i data-lucide="piggy-bank" style="width: 20px;"></i>
                    </div>
                    <span class="est-badge-var est-badge-pos">Activo</span>
                </div>
                <div>
                    <div class="est-kpi-val" id="kpiTotalAhorrado">$0</div>
                    <div class="est-kpi-lbl">Total ahorrado</div>
                </div>
            </div>

            <div class="est-kpi-card">
                <div class="est-kpi-top">
                    <div class="est-kpi-icon" style="background: #f3e8ff; color: #9333ea;">
                        <i data-lucide="activity" style="width: 20px;"></i>
                    </div>
                    <span class="est-badge-var est-badge-pos">6M</span>
                </div>
                <div>
                    <div class="est-kpi-val" id="kpiPromedioMensual">$0</div>
                    <div class="est-kpi-lbl">Promedio mensual</div>
                </div>
            </div>
        </section>

        <section class="est-charts-grid">
            <div class="est-card">
                <div class="est-card-header">
                    <div>
                        <h3>Ingresos · Gastos · Ahorros</h3>
                        <p>Comparativo mensual</p>
                    </div>
                    <div class="est-period-pills">
                        <button type="button" class="btn-periodo-est" data-periodo="3M">3M</button>
                        <button type="button" class="btn-periodo-est activo" data-periodo="6M">6M</button>
                        <button type="button" class="btn-periodo-est" data-periodo="1A">1A</button>
                    </div>
                </div>

                <div class="est-bar-canvas-wrap">
                    <canvas id="graficaComparativa"></canvas>
                </div>

                <div class="est-leyenda-series">
                    <button type="button" class="btn-serie-leyenda" aria-pressed="true">
                        <span class="dot-serie" style="background: #2e8b57;"></span> Ingresos
                    </button>
                    <button type="button" class="btn-serie-leyenda oculta" aria-pressed="false">
                        <span class="dot-serie" style="background: #ef4444;"></span> Gastos
                    </button>
                    <button type="button" class="btn-serie-leyenda oculta" aria-pressed="false">
                        <span class="dot-serie" style="background: #1d4ed8;"></span> Ahorros
                    </button>
                </div>
            </div>

            <div class="est-card">
                <div class="est-card-header">
                    <div>
                        <h3>Categorías de gasto</h3>
                        <p>Distribución porcentual</p>
                    </div>
                </div>
                <div id="contenedorCategoriasGasto"></div>
            </div>
        </section>

        <section class="est-card">
            <div class="est-card-header">
                <div>
                    <h3>Progreso de metas de ahorro</h3>
                    <p>Estado actual de cada objetivo</p>
                </div>
                <button type="button" class="btn-exportar-est" id="btnExportarEstadisticas">
                    <i data-lucide="download" style="width: 16px;"></i> Exportar
                </button>
            </div>
            <div id="contenedorMetasEstadisticas"></div>
        </section>
    </main>

    <script src="js/avisos.js?v=1"></script>
    <script src="js/sesion.js?v=3"></script>
    <script src="js/series-grafico.js?v=1"></script>
    <script src="js/estadisticas.js?v=5"></script>
    <script src="js/responsive.js?v=2"></script>
    <script src="js/recarga-local.js?v=1"></script>
</body>
</html>
<?php
require_once __DIR__ . '/../repositorios/DashboardRepositorio.php';

/** HU-02. Calcula los indicadores a partir de los datos del usuario que inició sesión. */
function procesarDashboard(DashboardRepositorio $repositorio, int $id_usuario): array
{
    $meses_es = array('Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic');

    // 1. KPIs del Dashboard
    $saldo    = (float)$repositorio->saldoTotal($id_usuario)->fetchColumn();
    $ing_mes  = (float)$repositorio->ingresosDelMes($id_usuario)->fetchColumn();
    $gas_mes  = (float)$repositorio->gastosDelMes($id_usuario)->fetchColumn();
    $ahorrado = (float)$repositorio->totalEnMetas($id_usuario)->fetchColumn();

    // 2. Serie mensual (3M, 6M, 1A)
    $construirSerie = function ($num_meses) use ($repositorio, $id_usuario, $meses_es) {
        $labels = array();
        $ing = array();
        $gas = array();
        for ($i = $num_meses - 1; $i >= 0; $i--) {
            $ts = strtotime("-$i months");
            $m  = (int)date('m', $ts);
            $y  = (int)date('Y', $ts);
            $labels[] = $meses_es[$m - 1];
            $ing[] = (float)$repositorio->ingresosPorMes($id_usuario, $m, $y)->fetchColumn();
            $gas[] = (float)$repositorio->gastosPorMes($id_usuario, $m, $y)->fetchColumn();
        }
        return array('labels' => $labels, 'ingresos' => $ing, 'gastos' => $gas);
    };

    // Función auxiliar para agrupar categorías de gasto o de ingreso
    $obtenerDistribucion = function ($tabla) use ($repositorio, $id_usuario) {
        $paleta = ($tabla === 'ingreso')
            ? array('#15803d', '#0ea5e9', '#10b981', '#14b8a6', '#84cc16', '#06b6d4')
            : array('#10b981', '#2563eb', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4');

        $stmt = $repositorio->distribucionPorCategoria($tabla);
        $stmt->execute(array('id' => $id_usuario));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $suma = 0.0;
        foreach ($rows as $r) $suma += (float)$r['total'];

        $resultado = array();
        foreach ($rows as $idx => $r) {
            $val = (float)$r['total'];
            $resultado[] = array(
                'nombre' => $r['nombre'],
                'total'  => $val,
                'pct'    => ($suma > 0) ? round(($val / $suma) * 100) : 0,
                'color'  => $paleta[$idx % count($paleta)]
            );
        }
        return $resultado;
    };

    // 4. Metas de ahorro (top 3)
    $stmtMetas = $repositorio->metasRecientes();
    $stmtMetas->execute(array('id' => $id_usuario));
    $metas = array();
    foreach ($stmtMetas->fetchAll(PDO::FETCH_ASSOC) as $m) {
        $act = (float)$m['MONTO_ACTUAL'];
        $obj = (float)$m['MONTO_OBJETIVO'];
        $metas[] = array(
            'nombre'     => $m['NOMBRE_META'],
            'actual'     => $act,
            'objetivo'   => $obj,
            'porcentaje' => ($obj > 0) ? min(100, round(($act / $obj) * 100)) : 0
        );
    }

    // 5. Últimos 5 movimientos
    $stmtMov = $repositorio->movimientosRecientes();
    $stmtMov->execute(array('id1' => $id_usuario, 'id2' => $id_usuario));
    $movs = array();
    foreach ($stmtMov->fetchAll(PDO::FETCH_ASSOC) as $mv) {
        $movs[] = array(
            'tipo'        => $mv['tipo'],
            'descripcion' => $mv['descripcion'] ?: ($mv['tipo'] === 'ingreso' ? 'Ingreso registrado' : 'Gasto registrado'),
            'monto'       => (float)$mv['monto'],
            'fecha'       => !empty($mv['fecha']) ? date('d/m/Y', strtotime($mv['fecha'])) : '--'
        );
    }

    // 6. Catálogo de categorías
    $catsSelect = array();
    $stmtAllCats = $repositorio->catalogoCategorias();
    if ($stmtAllCats) {
        $catsSelect = $stmtAllCats->fetchAll(PDO::FETCH_ASSOC);
    }

    return array(
        "status" => "success",
        "kpis" => array(
            "saldo_disponible" => $saldo,
            "ingresos_mes"     => $ing_mes,
            "gastos_mes"       => $gas_mes,
            "total_ahorrado"   => $ahorrado
        ),
        "series" => array(
            "3M" => $construirSerie(3),
            "6M" => $construirSerie(6),
            "1A" => $construirSerie(12)
        ),
        "categorias_gasto"    => $obtenerDistribucion('gasto'),
        "categorias_ingreso"  => $obtenerDistribucion('ingreso'),
        "metas"               => $metas,
        "ultimos_movimientos" => $movs,
        "catalogo_categorias" => $catsSelect
    );
}

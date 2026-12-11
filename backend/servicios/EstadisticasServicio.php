<?php
require_once __DIR__ . '/../repositorios/EstadisticasRepositorio.php';

/** HU-05. Agrupa movimientos y aportes por fecha y categoría para el reporte. */
function procesarEstadisticas(EstadisticasRepositorio $repositorio, int $id_usuario, string $nombre_usuario): array
{
    $meses_es = array('Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic');

    // 1. KPI últimos 6 meses
    $stmtIng6 = $repositorio->ingresosUltimosSeisMeses();
    $stmtIng6->execute(array('id' => $id_usuario));
    $ingresos_totales = (float)$stmtIng6->fetchColumn();

    $stmtGas6 = $repositorio->gastosUltimosSeisMeses();
    $stmtGas6->execute(array('id' => $id_usuario));
    $gastos_totales = (float)$stmtGas6->fetchColumn();

    $stmtAho = $repositorio->totalEnMetas();
    $stmtAho->execute(array('id' => $id_usuario));
    $total_ahorrado = (float)$stmtAho->fetchColumn();

    $promedio_mensual = ($total_ahorrado > 0) ? ($total_ahorrado / 6) : max(0, ($ingresos_totales - $gastos_totales) / 6);

    // Variaciones mes actual vs mes anterior
    $ing_act = (float)$repositorio->ingresosDelMes($id_usuario)->fetchColumn();
    $ing_ant = (float)$repositorio->ingresosMesAnterior($id_usuario)->fetchColumn();
    $var_ingresos = ($ing_ant > 0) ? round((($ing_act - $ing_ant) / $ing_ant) * 100, 1) : ($ing_act > 0 ? 100.0 : 0.0);

    $gas_act = (float)$repositorio->gastosDelMes($id_usuario)->fetchColumn();
    $gas_ant = (float)$repositorio->gastosMesAnterior($id_usuario)->fetchColumn();
    $var_gastos = ($gas_ant > 0) ? round((($gas_act - $gas_ant) / $gas_ant) * 100, 1) : ($gas_act > 0 ? 100.0 : 0.0);

    // 2. Series mensuales (3M, 6M, 1A)
    $construirSerie = function ($num_meses) use ($repositorio, $id_usuario, $meses_es) {
        $labels = array();
        $ingresos = array();
        $gastos = array();
        $ahorros = array();

        for ($i = $num_meses - 1; $i >= 0; $i--) {
            $ts = strtotime("-$i months");
            $m  = (int)date('m', $ts);
            $y  = (int)date('Y', $ts);
            $labels[] = $meses_es[$m - 1];

            $s1 = $repositorio->ingresosPorMes();
            $s1->execute(array('id' => $id_usuario, 'm' => $m, 'y' => $y));
            $ingresos[] = (float)$s1->fetchColumn();

            $s2 = $repositorio->gastosPorMes();
            $s2->execute(array('id' => $id_usuario, 'm' => $m, 'y' => $y));
            $gastos[] = (float)$s2->fetchColumn();

            $s3 = $repositorio->aportesPorMes();
            $s3->execute(array('id' => $id_usuario, 'm' => $m, 'y' => $y));
            $ahorros[] = (float)$s3->fetchColumn();
        }
        return array('labels' => $labels, 'ingresos' => $ingresos, 'gastos' => $gastos, 'ahorros' => $ahorros);
    };

    // 3. Categorías de gasto
    $paleta = array('#f59e0b', '#2563eb', '#ef4444', '#8b5cf6', '#eab308', '#10b981', '#06b6d4', '#64748b');
    $stmtCats = $repositorio->gastosPorCategoria();
    $stmtCats->execute(array('id' => $id_usuario));
    $rowsCats = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

    $suma_cats = 0.0;
    foreach ($rowsCats as $r) $suma_cats += (float)$r['total'];

    $categorias = array();
    foreach ($rowsCats as $idx => $r) {
        $val = (float)$r['total'];
        $categorias[] = array(
            'nombre' => $r['nombre'],
            'total'  => $val,
            'pct'    => ($suma_cats > 0) ? round(($val / $suma_cats) * 100) : 0,
            'color'  => $paleta[$idx % count($paleta)]
        );
    }

    // 4. Metas de ahorro
    $stmtMetas = $repositorio->listarMetas();
    $stmtMetas->execute(array('id' => $id_usuario));
    $metas = array();
    foreach ($stmtMetas->fetchAll(PDO::FETCH_ASSOC) as $m) {
        $act = (float)$m['MONTO_ACTUAL'];
        $obj = (float)$m['MONTO_OBJETIVO'];
        $vence = 'Sin fecha límite';
        if (!empty($m['FECHA_LIMITE'])) {
            $ts = strtotime($m['FECHA_LIMITE']);
            if ($ts) $vence = 'Vence ' . $meses_es[(int)date('m', $ts) - 1] . ' ' . date('Y', $ts);
        }
        $metas[] = array(
            'nombre'      => $m['NOMBRE_META'],
            'categoria'   => $m['CATEGORIA'] ?? 'Vacaciones',
            'actual'      => $act,
            'objetivo'    => $obj,
            'porcentaje'  => ($obj > 0) ? min(100, round(($act / $obj) * 100)) : 0,
            'vencimiento' => $vence
        );
    }

    return array(
        "status"  => "success",
        "usuario" => $nombre_usuario,
        "kpis"    => array(
            "ingresos_totales" => $ingresos_totales,
            "gastos_totales"   => $gastos_totales,
            "total_ahorrado"   => $total_ahorrado,
            "promedio_mensual" => round($promedio_mensual, 2),
            "var_ingresos"     => $var_ingresos,
            "var_gastos"       => $var_gastos
        ),
        "series" => array(
            "3M" => $construirSerie(3),
            "6M" => $construirSerie(6),
            "1A" => $construirSerie(12)
        ),
        "categorias" => $categorias,
        "metas"      => $metas
    );
}

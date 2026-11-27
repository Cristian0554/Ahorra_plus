<?php
// HU-05. Agrupa movimientos y aportes por fecha y categoría para el reporte.
// Agrupa ingresos, gastos y ahorro por período y categoría.
require_once __DIR__ . '/../config/inicio-api.php';

$id_usuario = iniciarApi();
if ($id_usuario <= 0) {
    http_response_code(401);
    echo json_encode(array("status" => "error", "mensaje" => "Sesión expirada."));
    exit();
}

require_once dirname(__FILE__) . '/../config/conexion.php';

$meses_es = array('Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic');

try {
    // 1. KPI últimos 6 meses
    $stmtIng6 = $pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = :id AND FECHA >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)");
    $stmtIng6->execute(array('id' => $id_usuario));
    $ingresos_totales = (float)$stmtIng6->fetchColumn();

    $stmtGas6 = $pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = :id AND FECHA >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)");
    $stmtGas6->execute(array('id' => $id_usuario));
    $gastos_totales = (float)$stmtGas6->fetchColumn();

    $stmtAho = $pdo->prepare("SELECT COALESCE(SUM(MONTO_ACTUAL), 0) FROM meta WHERE ID_USUARIO = :id");
    $stmtAho->execute(array('id' => $id_usuario));
    $total_ahorrado = (float)$stmtAho->fetchColumn();

    $promedio_mensual = ($total_ahorrado > 0) ? ($total_ahorrado / 6) : max(0, ($ingresos_totales - $gastos_totales) / 6);

    // Variaciones mes actual vs mes anterior
    $ing_act = (float)$pdo->query("SELECT COALESCE(SUM(MONTO),0) FROM ingreso WHERE ID_USUARIO = $id_usuario AND MONTH(FECHA)=MONTH(CURDATE()) AND YEAR(FECHA)=YEAR(CURDATE())")->fetchColumn();
    $ing_ant = (float)$pdo->query("SELECT COALESCE(SUM(MONTO),0) FROM ingreso WHERE ID_USUARIO = $id_usuario AND MONTH(FECHA)=MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(FECHA)=YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))")->fetchColumn();
    $var_ingresos = ($ing_ant > 0) ? round((($ing_act - $ing_ant) / $ing_ant) * 100, 1) : ($ing_act > 0 ? 100.0 : 0.0);

    $gas_act = (float)$pdo->query("SELECT COALESCE(SUM(MONTO),0) FROM gasto WHERE ID_USUARIO = $id_usuario AND MONTH(FECHA)=MONTH(CURDATE()) AND YEAR(FECHA)=YEAR(CURDATE())")->fetchColumn();
    $gas_ant = (float)$pdo->query("SELECT COALESCE(SUM(MONTO),0) FROM gasto WHERE ID_USUARIO = $id_usuario AND MONTH(FECHA)=MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(FECHA)=YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))")->fetchColumn();
    $var_gastos = ($gas_ant > 0) ? round((($gas_act - $gas_ant) / $gas_ant) * 100, 1) : ($gas_act > 0 ? 100.0 : 0.0);

    // 2. Series mensuales (3M, 6M, 1A)
    $construirSerie = function ($num_meses) use ($pdo, $id_usuario, $meses_es) {
        $labels = array();
        $ingresos = array();
        $gastos = array();
        $ahorros = array();

        for ($i = $num_meses - 1; $i >= 0; $i--) {
            $ts = strtotime("-$i months");
            $m  = (int)date('m', $ts);
            $y  = (int)date('Y', $ts);
            $labels[] = $meses_es[$m - 1];

            $s1 = $pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = :id AND MONTH(FECHA) = :m AND YEAR(FECHA) = :y");
            $s1->execute(array('id' => $id_usuario, 'm' => $m, 'y' => $y));
            $ingresos[] = (float)$s1->fetchColumn();

            $s2 = $pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = :id AND MONTH(FECHA) = :m AND YEAR(FECHA) = :y");
            $s2->execute(array('id' => $id_usuario, 'm' => $m, 'y' => $y));
            $gastos[] = (float)$s2->fetchColumn();

            $s3 = $pdo->prepare("SELECT COALESCE(SUM(a.MONTO), 0) FROM ahorro a INNER JOIN meta mt ON a.ID_META = mt.ID_META WHERE mt.ID_USUARIO = :id AND MONTH(a.FECHA) = :m AND YEAR(a.FECHA) = :y AND a.MONTO > 0");
            $s3->execute(array('id' => $id_usuario, 'm' => $m, 'y' => $y));
            $ahorros[] = (float)$s3->fetchColumn();
        }
        return array('labels' => $labels, 'ingresos' => $ingresos, 'gastos' => $gastos, 'ahorros' => $ahorros);
    };

    // 3. Categorías de gasto
    $paleta = array('#f59e0b', '#2563eb', '#ef4444', '#8b5cf6', '#eab308', '#10b981', '#06b6d4', '#64748b');
    $stmtCats = $pdo->prepare("SELECT COALESCE(c.NOMBRE, 'Otros') AS nombre, COALESCE(SUM(g.MONTO), 0) AS total FROM gasto g LEFT JOIN categoria c ON g.ID_CATEGORIA = c.ID_CATEGORIA WHERE g.ID_USUARIO = :id GROUP BY nombre ORDER BY total DESC");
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
    $stmtMetas = $pdo->prepare("SELECT * FROM meta WHERE ID_USUARIO = :id ORDER BY ID_META DESC");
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

    echo json_encode(array(
        "status"  => "success",
        "usuario" => $_SESSION['usuario_nombre'] ?? 'Usuario',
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
    ), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode(array("status" => "error", "mensaje" => $e->getMessage()));
}
<?php
// HU-02. Calcula los indicadores a partir de los datos del usuario que inició sesión.
// Entrega los indicadores, las gráficas y la actividad reciente del panel.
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
    // 1. KPIs del Dashboard
    $saldo    = (float)$pdo->query("SELECT COALESCE(SUM(SALDO), 0) FROM cuenta WHERE ID_USUARIO = $id_usuario")->fetchColumn();
    $ing_mes  = (float)$pdo->query("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = $id_usuario AND MONTH(FECHA) = MONTH(CURDATE()) AND YEAR(FECHA) = YEAR(CURDATE())")->fetchColumn();
    $gas_mes  = (float)$pdo->query("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = $id_usuario AND MONTH(FECHA) = MONTH(CURDATE()) AND YEAR(FECHA) = YEAR(CURDATE())")->fetchColumn();
    $ahorrado = (float)$pdo->query("SELECT COALESCE(SUM(MONTO_ACTUAL), 0) FROM meta WHERE ID_USUARIO = $id_usuario")->fetchColumn();

    // 2. Serie mensual (3M, 6M, 1A)
    $construirSerie = function ($num_meses) use ($pdo, $id_usuario, $meses_es) {
        $labels = array();
        $ing = array();
        $gas = array();
        for ($i = $num_meses - 1; $i >= 0; $i--) {
            $ts = strtotime("-$i months");
            $m  = (int)date('m', $ts);
            $y  = (int)date('Y', $ts);
            $labels[] = $meses_es[$m - 1];
            $ing[] = (float)$pdo->query("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = $id_usuario AND MONTH(FECHA) = $m AND YEAR(FECHA) = $y")->fetchColumn();
            $gas[] = (float)$pdo->query("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = $id_usuario AND MONTH(FECHA) = $m AND YEAR(FECHA) = $y")->fetchColumn();
        }
        return array('labels' => $labels, 'ingresos' => $ing, 'gastos' => $gas);
    };

    // Función auxiliar para agrupar categorías de gasto o de ingreso
    $obtenerDistribucion = function ($tabla) use ($pdo, $id_usuario) {
        $paleta = ($tabla === 'ingreso')
            ? array('#15803d', '#0ea5e9', '#10b981', '#14b8a6', '#84cc16', '#06b6d4')
            : array('#10b981', '#2563eb', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4');

        $stmt = $pdo->prepare("SELECT COALESCE(c.NOMBRE, 'General') AS nombre, COALESCE(SUM(t.MONTO), 0) AS total FROM {$tabla} t LEFT JOIN categoria c ON t.ID_CATEGORIA = c.ID_CATEGORIA WHERE t.ID_USUARIO = :id GROUP BY nombre ORDER BY total DESC LIMIT 6");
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
    $stmtMetas = $pdo->prepare("SELECT NOMBRE_META, MONTO_ACTUAL, MONTO_OBJETIVO FROM meta WHERE ID_USUARIO = :id ORDER BY ID_META DESC LIMIT 3");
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
    $sqlMov = "
        SELECT 'ingreso' AS tipo, DESCRIPCION AS descripcion, MONTO AS monto, FECHA AS fecha FROM ingreso WHERE ID_USUARIO = :id1
        UNION ALL
        SELECT 'gasto' AS tipo, DESCRIPCION AS descripcion, MONTO AS monto, FECHA AS fecha FROM gasto WHERE ID_USUARIO = :id2
        ORDER BY fecha DESC LIMIT 5
    ";
    $stmtMov = $pdo->prepare($sqlMov);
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
    $stmtAllCats = $pdo->query("SELECT ID_CATEGORIA, NOMBRE FROM categoria ORDER BY NOMBRE ASC");
    if ($stmtAllCats) {
        $catsSelect = $stmtAllCats->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(array(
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
    ), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode(array("status" => "error", "mensaje" => $e->getMessage()));
}
<?php

/** Consultas de estadisticas. */
final class EstadisticasRepositorio
{
    public function __construct(private PDO $pdo)
    {
    }

    public function ingresosUltimosSeisMeses(): PDOStatement
    {
        return $this->pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = :id AND FECHA >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)");
    }

    public function gastosUltimosSeisMeses(): PDOStatement
    {
        return $this->pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = :id AND FECHA >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)");
    }

    public function totalEnMetas(): PDOStatement
    {
        return $this->pdo->prepare("SELECT COALESCE(SUM(MONTO_ACTUAL), 0) FROM meta WHERE ID_USUARIO = :id");
    }

    public function ingresosDelMes(int $id_usuario): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(MONTO),0) FROM ingreso WHERE ID_USUARIO = :id_usuario AND MONTH(FECHA)=MONTH(CURDATE()) AND YEAR(FECHA)=YEAR(CURDATE())");
        $consulta->execute(['id_usuario' => $id_usuario]);
        return $consulta;
    }

    public function ingresosMesAnterior(int $id_usuario): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(MONTO),0) FROM ingreso WHERE ID_USUARIO = :id_usuario AND MONTH(FECHA)=MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(FECHA)=YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))");
        $consulta->execute(['id_usuario' => $id_usuario]);
        return $consulta;
    }

    public function gastosDelMes(int $id_usuario): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(MONTO),0) FROM gasto WHERE ID_USUARIO = :id_usuario AND MONTH(FECHA)=MONTH(CURDATE()) AND YEAR(FECHA)=YEAR(CURDATE())");
        $consulta->execute(['id_usuario' => $id_usuario]);
        return $consulta;
    }

    public function gastosMesAnterior(int $id_usuario): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(MONTO),0) FROM gasto WHERE ID_USUARIO = :id_usuario AND MONTH(FECHA)=MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(FECHA)=YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))");
        $consulta->execute(['id_usuario' => $id_usuario]);
        return $consulta;
    }

    public function ingresosPorMes(): PDOStatement
    {
        return $this->pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = :id AND MONTH(FECHA) = :m AND YEAR(FECHA) = :y");
    }

    public function gastosPorMes(): PDOStatement
    {
        return $this->pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = :id AND MONTH(FECHA) = :m AND YEAR(FECHA) = :y");
    }

    public function aportesPorMes(): PDOStatement
    {
        return $this->pdo->prepare("SELECT COALESCE(SUM(a.MONTO), 0) FROM ahorro a INNER JOIN meta mt ON a.ID_META = mt.ID_META WHERE mt.ID_USUARIO = :id AND MONTH(a.FECHA) = :m AND YEAR(a.FECHA) = :y AND a.MONTO > 0");
    }

    public function gastosPorCategoria(): PDOStatement
    {
        return $this->pdo->prepare("SELECT COALESCE(c.NOMBRE, 'Otros') AS nombre, COALESCE(SUM(g.MONTO), 0) AS total FROM gasto g LEFT JOIN categoria c ON g.ID_CATEGORIA = c.ID_CATEGORIA WHERE g.ID_USUARIO = :id GROUP BY nombre ORDER BY total DESC");
    }

    public function listarMetas(): PDOStatement
    {
        return $this->pdo->prepare("SELECT * FROM meta WHERE ID_USUARIO = :id ORDER BY ID_META DESC");
    }
}

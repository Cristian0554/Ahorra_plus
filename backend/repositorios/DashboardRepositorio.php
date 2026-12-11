<?php

/** Consultas de dashboard. */
final class DashboardRepositorio
{
    public function __construct(private PDO $pdo)
    {
    }

    public function saldoTotal(int $id_usuario): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(SALDO), 0) FROM cuenta WHERE ID_USUARIO = :id_usuario");
        $consulta->execute(['id_usuario' => $id_usuario]);
        return $consulta;
    }

    public function ingresosDelMes(int $id_usuario): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = :id_usuario AND MONTH(FECHA) = MONTH(CURDATE()) AND YEAR(FECHA) = YEAR(CURDATE())");
        $consulta->execute(['id_usuario' => $id_usuario]);
        return $consulta;
    }

    public function gastosDelMes(int $id_usuario): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = :id_usuario AND MONTH(FECHA) = MONTH(CURDATE()) AND YEAR(FECHA) = YEAR(CURDATE())");
        $consulta->execute(['id_usuario' => $id_usuario]);
        return $consulta;
    }

    public function totalEnMetas(int $id_usuario): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(MONTO_ACTUAL), 0) FROM meta WHERE ID_USUARIO = :id_usuario");
        $consulta->execute(['id_usuario' => $id_usuario]);
        return $consulta;
    }

    public function ingresosPorMes(int $id_usuario, int $m, int $y): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = :id_usuario AND MONTH(FECHA) = :m AND YEAR(FECHA) = :y");
        $consulta->execute(['id_usuario' => $id_usuario, 'm' => $m, 'y' => $y]);
        return $consulta;
    }

    public function gastosPorMes(int $id_usuario, int $m, int $y): PDOStatement
    {
        $consulta = $this->pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = :id_usuario AND MONTH(FECHA) = :m AND YEAR(FECHA) = :y");
        $consulta->execute(['id_usuario' => $id_usuario, 'm' => $m, 'y' => $y]);
        return $consulta;
    }

    public function distribucionPorCategoria(string $tabla): PDOStatement
    {
        return $this->pdo->prepare("SELECT COALESCE(c.NOMBRE, 'General') AS nombre, COALESCE(SUM(t.MONTO), 0) AS total FROM {$tabla} t LEFT JOIN categoria c ON t.ID_CATEGORIA = c.ID_CATEGORIA WHERE t.ID_USUARIO = :id GROUP BY nombre ORDER BY total DESC LIMIT 6");
    }

    public function metasRecientes(): PDOStatement
    {
        return $this->pdo->prepare("SELECT NOMBRE_META, MONTO_ACTUAL, MONTO_OBJETIVO FROM meta WHERE ID_USUARIO = :id ORDER BY ID_META DESC LIMIT 3");
    }

    public function movimientosRecientes(): PDOStatement
    {
        return $this->pdo->prepare("
            SELECT 'ingreso' AS tipo, DESCRIPCION AS descripcion, MONTO AS monto, FECHA AS fecha FROM ingreso WHERE ID_USUARIO = :id1
            UNION ALL
            SELECT 'gasto' AS tipo, DESCRIPCION AS descripcion, MONTO AS monto, FECHA AS fecha FROM gasto WHERE ID_USUARIO = :id2
            ORDER BY fecha DESC LIMIT 5
            ");
    }

    public function catalogoCategorias(): PDOStatement
    {
        return $this->pdo->query("SELECT ID_CATEGORIA, NOMBRE FROM categoria ORDER BY NOMBRE ASC");
    }
}

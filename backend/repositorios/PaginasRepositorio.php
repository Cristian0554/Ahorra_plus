<?php

/** Consultas de paginas. */
final class PaginasRepositorio
{
    public static function consultarTema(PDO $pdo): PDOStatement
    {
        return $pdo->prepare('SELECT TEMA FROM usuario WHERE ID_USUARIO = :id');
    }

    public static function saldoDisponible(PDO $pdo): PDOStatement
    {
        return $pdo->prepare("SELECT COALESCE(SUM(SALDO), 0) FROM cuenta WHERE ID_USUARIO = :id");
    }

    public static function listarMetas(PDO $pdo): PDOStatement
    {
        return $pdo->prepare("SELECT * FROM meta WHERE ID_USUARIO = :id ORDER BY ID_META DESC");
    }

    public static function ingresosMesEnVista(PDO $pdo): PDOStatement
    {
        return $pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM ingreso WHERE ID_USUARIO = :id AND MONTH(FECHA) = MONTH(CURRENT_DATE()) AND YEAR(FECHA) = YEAR(CURRENT_DATE())");
    }

    public static function gastosMesEnVista(PDO $pdo): PDOStatement
    {
        return $pdo->prepare("SELECT COALESCE(SUM(MONTO), 0) FROM gasto WHERE ID_USUARIO = :id AND MONTH(FECHA) = MONTH(CURRENT_DATE()) AND YEAR(FECHA) = YEAR(CURRENT_DATE())");
    }

    public static function historialDeMovimientos(PDO $pdo): PDOStatement
    {
        return $pdo->prepare("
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
            ");
    }

    public static function datosDePerfil(PDO $pdo): PDOStatement
    {
        return $pdo->prepare("SELECT * FROM usuario WHERE ID_USUARIO = :id LIMIT 1");
    }

    public static function contarMetas(PDO $pdo): PDOStatement
    {
        return $pdo->prepare("SELECT COUNT(*) FROM meta WHERE ID_USUARIO = :id");
    }
}

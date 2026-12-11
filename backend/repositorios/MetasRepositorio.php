<?php

/** Consultas de metas. */
final class MetasRepositorio
{
    public function __construct(private PDO $pdo)
    {
    }

    public function buscarTipo(): PDOStatement
    {
        return $this->pdo->prepare("SELECT ID_TIPO_META FROM tipo_meta WHERE ID_TIPO_META = :id LIMIT 1");
    }

    public function primerTipo(): PDOStatement
    {
        return $this->pdo->query("SELECT ID_TIPO_META FROM tipo_meta LIMIT 1");
    }

    public function insertarMeta(): PDOStatement
    {
        return $this->pdo->prepare("INSERT INTO meta (ID_USUARIO, ID_TIPO_META, NOMBRE_META, MONTO_OBJETIVO, MONTO_ACTUAL, CATEGORIA, FECHA_INICIO, FECHA_LIMITE, NOTAS)
            VALUES (:id, :tipo, :nombre, :objetivo, 0.00, :cat, :inicio, :fecha, :notas)");
    }

    public function cuentaPrincipal(): PDOStatement
    {
        return $this->pdo->prepare("SELECT ID_CUENTA, SALDO FROM cuenta WHERE ID_USUARIO = :user LIMIT 1");
    }

    public function buscarProgreso(): PDOStatement
    {
        return $this->pdo->prepare("SELECT MONTO_ACTUAL, MONTO_OBJETIVO FROM meta WHERE ID_META = :meta AND ID_USUARIO = :user LIMIT 1");
    }

    public function descontarDeCuenta(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :monto WHERE ID_CUENTA = :cuenta");
    }

    public function sumarAMeta(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE meta SET MONTO_ACTUAL = MONTO_ACTUAL + :monto WHERE ID_META = :meta AND ID_USUARIO = :user");
    }

    public function insertarHistorial(): PDOStatement
    {
        return $this->pdo->prepare("INSERT INTO ahorro (ID_META, ID_CUENTA, MONTO, FECHA) VALUES (:meta, :cuenta, :monto, NOW())");
    }

    public function saldoDeMeta(): PDOStatement
    {
        return $this->pdo->prepare("SELECT MONTO_ACTUAL FROM meta WHERE ID_META = :meta AND ID_USUARIO = :user LIMIT 1");
    }

    public function idCuentaPrincipal(): PDOStatement
    {
        return $this->pdo->prepare("SELECT ID_CUENTA FROM cuenta WHERE ID_USUARIO = :user LIMIT 1");
    }

    public function restarDeMeta(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE meta SET MONTO_ACTUAL = MONTO_ACTUAL - :monto WHERE ID_META = :meta AND ID_USUARIO = :user");
    }

    public function abonarACuenta(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :monto WHERE ID_CUENTA = :cuenta");
    }

    public function abonarACuentaPrincipal(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :monto WHERE ID_USUARIO = :user LIMIT 1");
    }

    public function eliminarHistorial(): PDOStatement
    {
        return $this->pdo->prepare("DELETE FROM ahorro WHERE ID_META = :meta");
    }

    public function eliminarMeta(): PDOStatement
    {
        return $this->pdo->prepare("DELETE FROM meta WHERE ID_META = :meta AND ID_USUARIO = :user");
    }
}

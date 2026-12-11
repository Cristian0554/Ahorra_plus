<?php

/** Consultas de movimientos. */
final class MovimientosRepositorio
{
    public function __construct(private PDO $pdo)
    {
    }

    public function bloquearMovimiento(string $tabla, string $col_id): PDOStatement
    {
        return $this->pdo->prepare("SELECT * FROM {$tabla} WHERE {$col_id} = :id AND ID_USUARIO = :user LIMIT 1 FOR UPDATE");
    }

    public function bloquearSaldoDeCuenta(): PDOStatement
    {
        return $this->pdo->prepare('SELECT SALDO FROM cuenta WHERE ID_USUARIO = :user AND ID_CUENTA = :cuenta FOR UPDATE');
    }

    public function bloquearSaldoPrincipal(): PDOStatement
    {
        return $this->pdo->prepare('SELECT SALDO FROM cuenta WHERE ID_USUARIO = :user LIMIT 1 FOR UPDATE');
    }

    public function editarMovimiento(string $tabla, string $col_fecha, string $col_id): PDOStatement
    {
        return $this->pdo->prepare("UPDATE {$tabla} SET MONTO = :monto, DESCRIPCION = :desc, {$col_fecha} = :fecha WHERE {$col_id} = :id AND ID_USUARIO = :user");
    }

    public function abonarDiferenciaACuenta(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :dif WHERE ID_CUENTA = :cuenta");
    }

    public function abonarDiferenciaACuentaPrincipal(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :dif WHERE ID_USUARIO = :user LIMIT 1");
    }

    public function descontarDiferenciaDeCuenta(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :dif WHERE ID_CUENTA = :cuenta");
    }

    public function descontarDiferenciaDeCuentaPrincipal(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :dif WHERE ID_USUARIO = :user LIMIT 1");
    }

    public function descontarDeCuenta(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :monto WHERE ID_CUENTA = :cuenta");
    }

    public function descontarDeCuentaPrincipal(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO - :monto WHERE ID_USUARIO = :user LIMIT 1");
    }

    public function abonarACuenta(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :monto WHERE ID_CUENTA = :cuenta");
    }

    public function abonarACuentaPrincipal(): PDOStatement
    {
        return $this->pdo->prepare("UPDATE cuenta SET SALDO = SALDO + :monto WHERE ID_USUARIO = :user LIMIT 1");
    }

    public function eliminarMovimiento(string $tabla, string $col_id): PDOStatement
    {
        return $this->pdo->prepare("DELETE FROM {$tabla} WHERE {$col_id} = :id AND ID_USUARIO = :user");
    }

    public function cuentaPrincipal(): PDOStatement
    {
        return $this->pdo->prepare("SELECT ID_CUENTA, SALDO FROM cuenta WHERE ID_USUARIO = :user LIMIT 1");
    }

    public function crearCuentaPrincipal(): PDOStatement
    {
        return $this->pdo->prepare("INSERT INTO cuenta (ID_USUARIO, NOMBRE, TIPO, SALDO) VALUES (:user, 'Cuenta Principal', 'EFECTIVO', 0.00)");
    }

    public function primeraCategoria(): PDOStatement
    {
        return $this->pdo->query("SELECT ID_CATEGORIA FROM categoria LIMIT 1");
    }

    public function columnasDeMovimiento(string $tabla): PDOStatement
    {
        return $this->pdo->query("SHOW COLUMNS FROM {$tabla}");
    }

    public function insertarMovimiento(string $tabla, array $campos, array $valores): PDOStatement
    {
        return $this->pdo->prepare("INSERT INTO {$tabla} (" . implode(', ', $campos) . ") VALUES (" . implode(', ', $valores) . ")");
    }
}

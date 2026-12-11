<?php

/** Consulta y crea cuentas para los flujos de acceso. */
final class AccesoRepositorio
{
    public function __construct(private PDO $pdo)
    {
    }

    public function buscarPorCorreo(string $correo): array|false
    {
        $consulta = $this->pdo->prepare(
            'SELECT ID_USUARIO, NOMBRE, CORREO, PASSWORD_HASH, ESTADO FROM usuario WHERE CORREO = :correo'
        );
        $consulta->execute(['correo' => $correo]);
        return $consulta->fetch();
    }

    public function telefonoRegistrado(string $telefono): bool
    {
        $consulta = $this->pdo->prepare('SELECT ID_USUARIO FROM usuario WHERE TELEFONO = :telefono');
        $consulta->execute(['telefono' => $telefono]);
        return $consulta->fetchColumn() !== false;
    }

    public function crearUsuario(string $nombre, string $correo, string $telefono, string $hash, string $fechaNacimiento): void
    {
        $consulta = $this->pdo->prepare(
            "INSERT INTO usuario (NOMBRE, CORREO, TELEFONO, PASSWORD_HASH, FECHA_NACIMIENTO, FECHA_REGISTRO, ESTADO)
             VALUES (:nombre, :correo, :telefono, :hash, :fecha, NOW(), 'ACTIVO')"
        );
        $consulta->execute([
            'nombre' => $nombre,
            'correo' => $correo,
            'telefono' => $telefono,
            'hash' => $hash,
            'fecha' => $fechaNacimiento,
        ]);
    }
}

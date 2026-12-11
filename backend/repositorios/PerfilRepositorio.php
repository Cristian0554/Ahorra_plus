<?php

/** Consultas de perfil. */
final class PerfilRepositorio
{
    public function __construct(private PDO $pdo)
    {
    }

    public function columnasUsuario(): PDOStatement
    {
        return $this->pdo->query("SHOW COLUMNS FROM usuario");
    }

    public function buscarCorreoAjeno(string $col_correo): PDOStatement
    {
        return $this->pdo->prepare("SELECT ID_USUARIO FROM usuario WHERE {$col_correo} = :email AND ID_USUARIO != :id LIMIT 1");
    }

    public function telefonoActual(): PDOStatement
    {
        return $this->pdo->prepare('SELECT TELEFONO FROM usuario WHERE ID_USUARIO = :id');
    }

    public function actualizarPerfil(array $campos_set): PDOStatement
    {
        return $this->pdo->prepare("UPDATE usuario SET " . implode(', ', $campos_set) . " WHERE ID_USUARIO = :id");
    }
}

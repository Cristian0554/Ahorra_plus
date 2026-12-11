<?php

/** Consultas de tema. */
final class TemaRepositorio
{
    public function __construct(private PDO $pdo)
    {
    }

    public function actualizarTema(): PDOStatement
    {
        return $this->pdo->prepare('UPDATE usuario SET TEMA = :tema WHERE ID_USUARIO = :id');
    }
}

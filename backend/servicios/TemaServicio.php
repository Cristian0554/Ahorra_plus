<?php
require_once __DIR__ . '/../repositorios/TemaRepositorio.php';

/** Persiste la preferencia de la cuenta autenticada. */
function guardarTema(TemaRepositorio $repositorio, int $id_usuario, string $tema): void
{
    $stmt = $repositorio->actualizarTema();
    $stmt->execute(['tema' => $tema, 'id' => $id_usuario]);
}

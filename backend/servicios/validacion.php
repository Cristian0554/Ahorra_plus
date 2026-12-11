<?php

/** Datos de entrada que no cumplen las reglas de validación. */
final class DatosInvalidos extends InvalidArgumentException
{
}

function montoApi(?string $valor): float
{
    return $valor !== null && preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D', $valor)
        ? (float) $valor : 0.0;
}

function fechaCalendarioApi(string $valor): bool
{
    if (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $valor)) return false;
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    return $fecha !== false && $fecha->format('Y-m-d') === $valor;
}

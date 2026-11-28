<?php
// Valores iniciales de MySQL. Usa AHORRA_DB_USUARIO y AHORRA_DB_CONTRASENA si tu equipo tiene otros datos.
return [
    'host' => '127.0.0.1',
    'puerto' => 3306,
    'base' => 'ahorra_plus',
    'usuario' => getenv('AHORRA_DB_USUARIO') ?: 'root',
    'contrasena' => (string) getenv('AHORRA_DB_CONTRASENA'),
];

<?php
require_once __DIR__ . '/../repositorios/AccesoRepositorio.php';
require_once __DIR__ . '/validacion.php';

/** HU-01. Valida el estado de la cuenta y su contraseña antes de iniciar la sesión. */
function autenticarUsuario(AccesoRepositorio $repositorio, array $entrada): array
{
    $email = trim(is_string($entrada['email'] ?? null) ? $entrada['email'] : '');
    $password = $entrada['password'] ?? null;
    if ($email === '' || !is_string($password) || $password === '') {
        throw new DatosInvalidos('Por favor ingresa tu correo y contraseña.');
    }

    $usuario = $repositorio->buscarPorCorreo($email);
    if (!$usuario) {
        throw new DatosInvalidos('No existe una cuenta con este correo.');
    }
    if ($usuario['ESTADO'] !== 'ACTIVO') {
        throw new DatosInvalidos('Tu cuenta está inactiva o suspendida.');
    }
    if (!password_verify($password, $usuario['PASSWORD_HASH'])) {
        throw new DatosInvalidos('La contraseña es incorrecta.');
    }
    return $usuario;
}

/** HU-01. Verifica campos, unicidad y fecha antes de almacenar la cuenta. */
function registrarUsuario(AccesoRepositorio $repositorio, array $entrada, string $fechaNacimiento, string $hoy): void
{
    $nombre = is_string($entrada['nombre'] ?? null) ? trim($entrada['nombre']) : '';
    $email = is_string($entrada['email'] ?? null) ? trim($entrada['email']) : '';
    $telefono = is_string($entrada['telefono'] ?? null) ? trim($entrada['telefono']) : '';
    $password = $entrada['password'] ?? null;
    $confirmacion = $entrada['confirm_password'] ?? null;

    if (!$nombre || !$email || !$telefono || !is_string($password) || !$password || !is_string($confirmacion) || !$confirmacion) {
        throw new DatosInvalidos('Todos los campos, incluido el teléfono, son obligatorios.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DatosInvalidos('El correo electrónico no es válido.');
    }
    if (!preg_match('/^[0-9\s\+\-]{7,20}$/', $telefono)) {
        throw new DatosInvalidos('Ingresa un número de teléfono válido (mínimo 7 dígitos).');
    }
    if (!fechaCalendarioApi($fechaNacimiento) || $fechaNacimiento > $hoy) {
        throw new DatosInvalidos('Ingresa una fecha de nacimiento válida que no sea futura.');
    }
    if ($password !== $confirmacion) {
        throw new DatosInvalidos('Las contraseñas no coinciden.');
    }
    if (!isset($entrada['terminos'])) {
        throw new DatosInvalidos('Debes aceptar los términos y condiciones.');
    }
    if ($repositorio->buscarPorCorreo($email)) {
        throw new DatosInvalidos('El correo electrónico ya está registrado.');
    }
    if ($repositorio->telefonoRegistrado($telefono)) {
        throw new DatosInvalidos('El número de teléfono ya está registrado con otra cuenta.');
    }

    $repositorio->crearUsuario($nombre, $email, $telefono, password_hash($password, PASSWORD_BCRYPT), $fechaNacimiento);
}

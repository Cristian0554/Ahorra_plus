<?php
require_once __DIR__ . '/../repositorios/PerfilRepositorio.php';
require_once __DIR__ . '/validacion.php';

/** HU-06. Valida y guarda los datos de perfil del usuario autenticado. */
function procesarPerfil(PerfilRepositorio $repositorio, int $id_usuario, array $entrada): array
{
    $nombre    = isset($entrada['nombre']) ? trim($entrada['nombre']) : '';
    $email     = isset($entrada['email']) ? trim($entrada['email']) : '';
    $telefono  = $entrada['telefono'] ?? null;
    $ciudad    = isset($entrada['ciudad']) ? trim($entrada['ciudad']) : '';
    $fecha_nac = isset($entrada['fecha_nacimiento']) ? trim($entrada['fecha_nacimiento']) : '';
    $moneda    = isset($entrada['moneda']) ? trim($entrada['moneda']) : 'COP — Peso colombiano';

    if (empty($nombre) || empty($email)) {
        throw new DatosInvalidos("El nombre completo y el correo electrónico son obligatorios.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DatosInvalidos("Ingresa un correo electrónico válido.");
    }

    // Detectar nombres reales de columnas en la tabla usuario
    $colsStmt = $repositorio->columnasUsuario();
    $columnas_db = $colsStmt ? $colsStmt->fetchAll(PDO::FETCH_COLUMN) : array();

    $col_nombre = in_array('NOMBRE_COMPLETO', $columnas_db) ? 'NOMBRE_COMPLETO' : 'NOMBRE';
    $col_correo = in_array('EMAIL', $columnas_db) ? 'EMAIL' : (in_array('CORREO_ELECTRONICO', $columnas_db) ? 'CORREO_ELECTRONICO' : 'CORREO');

    // Verificar que el correo no esté usado por otro usuario
    $stmtDup = $repositorio->buscarCorreoAjeno($col_correo);
    $stmtDup->execute(array('email' => $email, 'id' => $id_usuario));
    if ($stmtDup->fetchColumn() !== false) {
        throw new DatosInvalidos("Ese correo electrónico ya está registrado en otra cuenta.");
    }

    $campos_set = array("{$col_nombre} = :nombre", "{$col_correo} = :email");
    $params     = array(
        'nombre' => $nombre,
        'email'  => $email,
        'id'     => $id_usuario
    );

    if (in_array('TELEFONO', $columnas_db) && $telefono !== null) {
        // Conserva los teléfonos antiguos si el usuario solo cambia otro dato.
        if (!is_string($telefono) || !preg_match('/^[0-9]{10}$/D', $telefono)) {
            $stmtTelefono = $repositorio->telefonoActual();
            $stmtTelefono->execute(['id' => $id_usuario]);
            if ($telefono !== $stmtTelefono->fetchColumn()) {
                throw new DatosInvalidos('El teléfono debe contener exactamente 10 dígitos.');
            }
        } else {
            $campos_set[] = 'TELEFONO = :telefono';
            $params['telefono'] = $telefono;
        }
    }
    if (in_array('CIUDAD', $columnas_db)) {
        $campos_set[] = "CIUDAD = :ciudad";
        $params['ciudad'] = $ciudad;
    }
    if (in_array('FECHA_NACIMIENTO', $columnas_db) && $fecha_nac !== '') {
        if (!fechaCalendarioApi($fecha_nac) || $fecha_nac > date('Y-m-d')) {
            throw new DatosInvalidos('Selecciona una fecha de nacimiento válida.');
        }
        $campos_set[] = "FECHA_NACIMIENTO = :fecha_nac";
        $params['fecha_nac'] = $fecha_nac;
    }
    if (in_array('MONEDA', $columnas_db)) {
        $campos_set[] = "MONEDA = :moneda";
        $params['moneda'] = $moneda;
    }

    $repositorio->actualizarPerfil($campos_set)->execute($params);

    return [$nombre, $email];
}

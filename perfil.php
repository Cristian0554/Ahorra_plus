<?php
require_once __DIR__ . '/backend/repositorios/PaginasRepositorio.php';
// HU-06. Presenta los datos guardados y el formulario de edición de perfil.
// Consulta los datos personales y prepara el formulario de edición.
require_once __DIR__ . '/config/sesion-pagina.php';
$pagina_activa = 'perfil';

require_once __DIR__ . '/config/conexion.php';

$id_usuario = (int)$_SESSION['usuario_id'];

// Consultar datos del usuario
$usuario = array(
    'NOMBRE'           => $_SESSION['usuario_nombre'] ?? 'Usuario',
    'EMAIL'            => $_SESSION['usuario_email'] ?? 'usuario@email.com',
    'TELEFONO'         => '',
    'CIUDAD'           => 'Bogotá, Colombia',
    'FECHA_NACIMIENTO' => '',
    'MONEDA'           => 'COP — Peso colombiano',
    'FECHA_REGISTRO'   => date('Y-m-d')
);

try {
    $stmtUser = PaginasRepositorio::datosDePerfil($pdo);
    $stmtUser->execute(array('id' => $id_usuario));
    $rowUser = $stmtUser->fetch(PDO::FETCH_ASSOC);
    if ($rowUser) {
        $usuario = array_merge($usuario, $rowUser);
    }
} catch (Exception $e) {}

$nombre_usuario = $usuario['NOMBRE'] ?? ($usuario['NOMBRE_COMPLETO'] ?? 'Usuario');
$email_usuario  = $usuario['CORREO'] ?? ($usuario['EMAIL'] ?? ($_SESSION['usuario_email'] ?? 'usuario@email.com'));
$telefono_val   = !empty($usuario['TELEFONO']) ? $usuario['TELEFONO'] : '';
$ciudad_val     = !empty($usuario['CIUDAD']) ? $usuario['CIUDAD'] : 'Bogotá, Colombia';
$fecha_nac_raw  = !empty($usuario['FECHA_NACIMIENTO']) ? $usuario['FECHA_NACIMIENTO'] : '';
$moneda_val     = !empty($usuario['MONEDA']) ? $usuario['MONEDA'] : 'COP — Peso colombiano';

// Formatear fecha de nacimiento en español (ej. 12 de marzo de 1992)
$fecha_nac_texto = 'Sin registrar';
if (!empty($fecha_nac_raw) && $fecha_nac_raw !== '0000-00-00') {
    $ts_nac = strtotime($fecha_nac_raw);
    if ($ts_nac) {
        $meses_largos = array('enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre');
        $fecha_nac_texto = (int)date('d', $ts_nac) . ' de ' . $meses_largos[(int)date('m', $ts_nac) - 1] . ' de ' . date('Y', $ts_nac);
    }
}

$iniciales = inicialesUsuario(explode(' ', trim($nombre_usuario)));

// Consultar Balance, Cantidad de Metas y Racha
$balance_total  = 0.0;
$cantidad_metas = 0;
$dias_racha     = 1;

try {
    $stmtBal = PaginasRepositorio::saldoDisponible($pdo);
    $stmtBal->execute(array('id' => $id_usuario));
    $balance_total = (float)$stmtBal->fetchColumn();

    $stmtMet = PaginasRepositorio::contarMetas($pdo);
    $stmtMet->execute(array('id' => $id_usuario));
    $cantidad_metas = (int)$stmtMet->fetchColumn();

    $fecha_reg = $usuario['FECHA_REGISTRO'] ?? ($usuario['CREATED_AT'] ?? date('Y-m-d'));
    $ts_reg = strtotime($fecha_reg);
    if ($ts_reg) {
        $dias_racha = max(1, (int)floor((time() - $ts_reg) / 86400));
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <script src="js/tema.js?v=2" data-preferencia="<?= htmlspecialchars($tema_usuario, ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="css/tema.css?v=1">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahorra+ | Mi Perfil</title>
    <style>
        <?php include __DIR__ . '/css/dashboard.css'; ?>
        <?php include __DIR__ . '/css/metas.css'; ?>
        <?php include __DIR__ . '/css/movimientos.css'; ?>
        <?php include __DIR__ . '/css/perfil.css'; ?>
        <?php include __DIR__ . '/css/responsive.css'; ?>
    </style>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/avisos.css?v=1">
    <meta name="csrf-escritura" content="<?= htmlspecialchars($_SESSION['csrf_escritura'], ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>

    <?php require __DIR__ . '/config/barra-lateral.php'; ?>

    <main class="main-content">
        <!-- HEADER SUPERIOR -->
        <div class="mov-topbar">
            <div class="mov-topbar-title">
                <h1>Mi Perfil</h1>
                <p>Gestiona tu información y preferencias</p>
            </div>
            <div class="mov-topbar-actions">
                <button type="button" class="btn-icon-round" onclick="window.location.reload()" title="Actualizar">
                    <i data-lucide="refresh-cw" style="width: 16px;"></i>
                </button>
                <div class="avatar-top-badge"><?php echo $iniciales; ?></div>
            </div>
        </div>

        <!-- CONTENIDO PRINCIPAL DE PERFIL -->
        <section class="perfil-grid">
            <!-- TARJETA IZQUIERDA -->
            <div class="perfil-card-izq">
                <div class="perfil-avatar-wrapper">
                    <div class="perfil-avatar-box"><?php echo $iniciales; ?></div>
                    <button type="button" class="perfil-cam-badge" id="btnCamEditarPerfil" title="Editar perfil">
                        <i data-lucide="camera" style="width: 15px;"></i>
                    </button>
                </div>

                <h2 class="perfil-nombre-principal"><?php echo htmlspecialchars($nombre_usuario); ?></h2>
                <p class="perfil-correo-sub"><?php echo htmlspecialchars($email_usuario); ?></p>

                <div class="perfil-estado-pill">
                    <span class="perfil-estado-dot"></span>
                    <span>Cuenta activa • Pro</span>
                </div>

                <div class="perfil-mini-stats">
                    <div class="perfil-mini-box">
                        <div class="perfil-mini-val">$<?php echo number_format($balance_total, 0, ',', '.'); ?></div>
                        <div class="perfil-mini-lbl">Balance</div>
                    </div>
                    <div class="perfil-mini-box">
                        <div class="perfil-mini-val"><?php echo $cantidad_metas; ?></div>
                        <div class="perfil-mini-lbl">Metas</div>
                    </div>
                    <div class="perfil-mini-box">
                        <div class="perfil-mini-val"><?php echo $dias_racha; ?>d</div>
                        <div class="perfil-mini-lbl">Racha</div>
                    </div>
                </div>

                <button type="button" class="btn-editar-perfil-main" id="btnAbrirEditarPerfil">
                    Editar perfil
                </button>

                <a href="logout.php" class="btn-cerrar-sesion-perfil">
                    <i data-lucide="log-out" style="width: 16px;"></i> Cerrar sesión
                </a>
            </div>

            <!-- TARJETA DERECHA: SOLO LECTURA SIN BOTÓN GUARDAR -->
            <div class="perfil-card-der">
                <h3>Información personal</h3>

                <div class="perfil-datos-grid">
                    <div class="perfil-dato-grupo">
                        <label>NOMBRE COMPLETO</label>
                        <div class="perfil-dato-pill"><?php echo htmlspecialchars($nombre_usuario); ?></div>
                    </div>

                    <div class="perfil-dato-grupo">
                        <label>CORREO ELECTRÓNICO</label>
                        <div class="perfil-dato-pill"><?php echo htmlspecialchars($email_usuario); ?></div>
                    </div>

                    <div class="perfil-dato-grupo">
                        <label>TELÉFONO</label>
                        <div class="perfil-dato-pill"><?php echo !empty($telefono_val) ? htmlspecialchars($telefono_val) : 'Sin registrar'; ?></div>
                    </div>

                    <div class="perfil-dato-grupo">
                        <label>CIUDAD</label>
                        <div class="perfil-dato-pill"><?php echo htmlspecialchars($ciudad_val); ?></div>
                    </div>

                    <div class="perfil-dato-grupo">
                        <label>FECHA DE NACIMIENTO</label>
                        <div class="perfil-dato-pill"><?php echo htmlspecialchars($fecha_nac_texto); ?></div>
                    </div>

                    <div class="perfil-dato-grupo">
                        <label>MONEDA</label>
                        <div class="perfil-dato-pill"><?php echo htmlspecialchars($moneda_val); ?></div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- MODAL: EDITAR TODO EL PERFIL -->
    <div id="modalEditarPerfil" class="modal-overlay-metas">
        <div class="modal-box-meta" style="max-width: 520px;">
            <div class="modal-meta-header">
                <div>
                    <h3>Editar Perfil ✨</h3>
                    <p>Actualiza tu información personal y preferencias</p>
                </div>
                <button type="button" class="btn-cerrar-x" id="btnCerrarEditarPerfil">
                    <i data-lucide="x" style="width: 18px;"></i>
                </button>
            </div>

            <form id="formEditarPerfil" class="modal-meta-body">
                <div class="form-row-2">
                    <div>
                        <label class="campo-label" for="campo-nombre">Nombre completo</label>
                        <input type="text" id="campo-nombre" name="nombre" class="campo-input" value="<?php echo htmlspecialchars($nombre_usuario); ?>" required>
                    </div>
                    <div>
                        <label class="campo-label" for="campo-email">Correo electrónico</label>
                        <input type="email" id="campo-email" name="email" class="campo-input" value="<?php echo htmlspecialchars($email_usuario); ?>" required>
                    </div>
                </div>

                <div class="form-row-2">
                    <div>
                        <label class="campo-label" for="telefonoPerfil">Teléfono</label>
                        <input type="tel" id="telefonoPerfil" name="telefono" class="campo-input"
                               inputmode="numeric" maxlength="10" autocomplete="tel-national"
                               placeholder="3104567890" value="<?php echo htmlspecialchars($telefono_val); ?>">
                    </div>
                    <div>
                        <label class="campo-label" for="campo-ciudad">Ciudad</label>
                        <input type="text" id="campo-ciudad" name="ciudad" class="campo-input" placeholder="Bogotá, Colombia" value="<?php echo htmlspecialchars($ciudad_val); ?>">
                    </div>
                </div>

                <div class="form-row-2" style="margin-bottom: 18px;">
                    <div>
                        <label class="campo-label" for="campo-fecha_nacimiento">Fecha de nacimiento</label>
                        <input type="date" id="campo-fecha_nacimiento" name="fecha_nacimiento" class="campo-input" value="<?php echo ($fecha_nac_raw && $fecha_nac_raw !== '0000-00-00') ? htmlspecialchars($fecha_nac_raw) : ''; ?>">
                    </div>
                    <div>
                        <label class="campo-label" for="campo-moneda">Moneda</label>
                        <select id="campo-moneda" name="moneda" class="campo-input">
                            <option value="COP — Peso colombiano" <?php echo ($moneda_val === 'COP — Peso colombiano') ? 'selected' : ''; ?>>COP — Peso colombiano</option>
                            <option value="USD — Dólar estadounidense" <?php echo ($moneda_val === 'USD — Dólar estadounidense') ? 'selected' : ''; ?>>USD — Dólar estadounidense</option>
                            <option value="EUR — Euro" <?php echo ($moneda_val === 'EUR — Euro') ? 'selected' : ''; ?>>EUR — Euro</option>
                            <option value="MXN — Peso mexicano" <?php echo ($moneda_val === 'MXN — Peso mexicano') ? 'selected' : ''; ?>>MXN — Peso mexicano</option>
                        </select>
                    </div>
                </div>

                <div class="modal-meta-footer">
                    <button type="button" class="btn-cancelar-meta" id="btnCancelarEditarPerfil">Cancelar</button>
                    <button type="submit" class="btn-crear-meta-submit" id="btnSubmitEditarPerfil">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/avisos.js?v=1"></script>
    <script src="js/sesion.js?v=3"></script>
    <script src="js/perfil.js?v=5"></script>
    <script src="js/responsive.js?v=2"></script>
    <script src="js/recarga-local.js?v=1"></script>
</body>
</html>
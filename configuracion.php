<?php
// HU-07. Presenta la preferencia de apariencia del navegador.
// Presenta las preferencias de apariencia para el usuario autenticado.
require_once __DIR__ . '/config/sesion-pagina.php';
$pagina_activa = 'configuracion';
if (!isset($_SESSION['csrf_tema'])) {
    $_SESSION['csrf_tema'] = bin2hex(random_bytes(32));
}
$nombre_usuario = $_SESSION['usuario_nombre'] ?? 'Usuario';
$email_usuario = $_SESSION['usuario_email'] ?? 'usuario@email.com';
$iniciales = inicialesUsuario(explode(' ', trim($nombre_usuario)));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahorra+ | Configuración</title>
    <script src="js/tema.js?v=2" data-preferencia="<?= htmlspecialchars($tema_usuario, ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="css/tema.css?v=1">
    <style>
        <?php include __DIR__ . '/css/dashboard.css'; ?>
        <?php include __DIR__ . '/css/metas.css'; ?>
        <?php include __DIR__ . '/css/responsive.css'; ?>
        .config-apariencia {
            max-width: 620px;
            margin-top: 24px;
            padding: 24px;
            border: 1px solid var(--borde);
            border-radius: 16px;
            background: var(--superficie, #fff);
        }
        .config-apariencia h3 { margin-bottom: 8px; }
        .config-apariencia p { color: var(--texto-secundario); }
        .config-apariencia label { display: block; margin: 22px 0 8px; font-weight: 600; }
        .config-apariencia .campo-input { max-width: 280px; }
        #estadoTema { margin-top: 12px; }
    </style>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/avisos.css?v=1">
</head>
<body>
    <?php require __DIR__ . '/config/barra-lateral.php'; ?>

    <main class="main-content">
        <h1>Configuración</h1>

        <section class="config-apariencia" aria-labelledby="tituloApariencia">
            <h3 id="tituloApariencia">Apariencia</h3>
            <p>Elige cómo se ve Ahorra+ en tu cuenta.</p>

            <label for="preferenciaTema">Tema</label>
            <select id="preferenciaTema" class="campo-input" data-csrf="<?= htmlspecialchars($_SESSION['csrf_tema'], ENT_QUOTES, 'UTF-8') ?>">
                <option value="claro">Claro</option>
                <option value="oscuro">Modo oscuro</option>
                <option value="sistema">Usar el tema del sistema</option>
            </select>
            <p id="estadoTema" role="status"></p>
        </section>
    </main>

    <script src="js/avisos.js?v=1"></script>
    <script src="js/sesion.js?v=3"></script>
    <script src="js/responsive.js?v=2"></script>
    <script src="js/recarga-local.js?v=1"></script>
</body>
</html>
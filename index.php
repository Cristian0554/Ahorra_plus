<?php
// HU-01. Presenta el acceso y envía a los usuarios autenticados a su panel.
// index.php
session_start();

// Si el usuario ya tiene sesión activa, redirigir directamente al panel
if (isset($_SESSION['usuario_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Mensajes en caso de redirección por error desde el login o dashboard
$mensaje_error = '';
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'no_registrado':
            $mensaje_error = "No existe una cuenta registrada con ese correo.";
            break;
        case 'credenciales_incorrectas':
            $mensaje_error = "Contraseña incorrecta. Intenta nuevamente.";
            break;
        case 'cuenta_inactiva':
            $mensaje_error = "Tu cuenta se encuentra inactiva o suspendida.";
            break;
        case 'campos_vacios':
            $mensaje_error = "Por favor completa todos los campos para ingresar.";
            break;
        default:
            $mensaje_error = "Debes iniciar sesión para acceder al sistema.";
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahorra+ | Bienvenido</title>
    
    <!-- Enlace a la hoja de estilos en la carpeta css/ -->
    <link rel="stylesheet" href="css/estilos.css?v=<?php echo time(); ?>">
    
    <!-- Librería de iconos Lucide -->
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

    <main class="contenedor-principal">
        
        <!-- Columna Izquierda (Verde) -->
        <section class="seccion-hero">
            
            <header class="logo-container">
                <div class="icono-logo">
                    <img src="img/logo-sin-fondo.png" alt="Logo Ahorra Plus" class="imagen-logo">
                </div>
                <span class="nombre-logo">Ahorra+</span>
            </header>

            <div class="contenido-texto">
                <h1>Controla tu futuro <span class="texto-resaltado">financiero.</span></h1>
                <p>La plataforma inteligente para gestionar tus ahorros, controlar gastos y alcanzar tus metas económicas.</p>
            </div>

            <div class="tarjetas-caracteristicas">
                <article class="tarjeta">
                    <div class="icono-tarjeta icono-rosa">
                        <i data-lucide="target"></i>
                    </div>
                    <h3>Metas inteligentes</h3>
                    <p>Define y monitorea tus objetivos</p>
                </article>

                <article class="tarjeta">
                    <div class="icono-tarjeta icono-azul">
                        <i data-lucide="bar-chart-3"></i>
                    </div>
                    <h3>Estadísticas reales</h3>
                    <p>Visualiza tu progreso financiero</p>
                </article>

                <article class="tarjeta">
                    <div class="icono-tarjeta icono-amarillo">
                        <i data-lucide="bell"></i>
                    </div>
                    <h3>Alertas proactivas</h3>
                    <p>Nunca pierdas una oportunidad</p>
                </article>
            </div>
            
            <!-- Decoración de fondo (círculos) -->
            <div class="decoracion-fondo"></div>
        </section>

        <!-- Columna Derecha (Blanca) -->
        <section class="seccion-auth">
            <div class="caja-auth">
                
                <div class="encabezado-auth">
                    <h2>Bienvenido 👋</h2>
                    <p>Elige cómo quieres continuar</p>
                </div>

                <!-- Alerta si fue expulsado o hubo error de autenticación -->
                <?php if (!empty($mensaje_error)): ?>
                    <div class="alerta-error">
                        <?php echo htmlspecialchars($mensaje_error); ?>
                    </div>
                <?php endif; ?>

                <div class="botones-principales">
                    <a href="login.php" class="btn btn-primario">Iniciar sesión</a>
                    <a href="registro.php" class="btn btn-secundario">Crear cuenta gratis</a>
                </div>

                <div class="separador">
                    <span>O continúa con</span>
                </div>

                <div class="botones-sociales">
                    <button type="button" class="btn-social">
                        <i data-lucide="globe" style="color: #3b82f6;"></i> Google
                    </button>
                    <button type="button" class="btn-social">
                        <i data-lucide="apple"></i> Apple
                    </button>
                </div>

                <footer class="pie-auth">
                    <p>Al continuar aceptas nuestros <a href="#">Términos</a> y <a href="#">Privacidad</a></p>
                </footer>
                
            </div>
        </section>

    </main>

    <!-- Inicializar iconos -->
    <script>
        lucide.createIcons();
    </script>
    <script src="js/recarga-local.js?v=1"></script>
</body>
</html>
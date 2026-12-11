<?php
// HU-01. Controlador del registro y renderizado del formulario.
session_start();
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/backend/servicios/AutenticacionServicio.php';

$mensaje_error = '';
$fecha_nacimiento = is_string($_POST['fecha_nacimiento'] ?? null) ? trim($_POST['fecha_nacimiento']) : '';
$hoy = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        registrarUsuario(new AccesoRepositorio($pdo), $_POST, $fecha_nacimiento, $hoy);
        header('Location: login.php?registro=exito');
        exit;
    } catch (DatosInvalidos $error) {
        $mensaje_error = $error->getMessage();
    } catch (PDOException $error) {
        error_log('AhorraPlus registro: ' . $error->getMessage());
        $mensaje_error = 'No se pudo registrar la cuenta. Intenta nuevamente.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahorra+ | Crear Cuenta</title>
    <link rel="stylesheet" href="css/estilos.css?v=<?php echo time(); ?>">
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
                <h1>Tu salud financiera <span class="texto-resaltado">te espera.</span></h1>
                <p>Más de 50,000 personas ya controlan sus finanzas con Ahorra+. Únete y empieza a ahorrar hoy.</p>
            </div>

            <div class="lista-beneficios">
                <p>✅ Metas de ahorro personalizadas</p>
                <p>✅ Estadísticas en tiempo real</p>
                <p>✅ Alertas inteligentes de gastos</p>
            </div>
            
            <div class="decoracion-fondo"></div>
        </section>

        <!-- Columna Derecha (Formulario de Registro) -->
        <section class="seccion-auth">
            <div class="caja-auth">
                
                <div class="encabezado-auth">
                    <h2>Crear cuenta 🚀</h2>
                    <p>Completa tus datos para comenzar</p>
                </div>

                <!-- Mensaje de error si falla la validación -->
                <?php if (!empty($mensaje_error)): ?>
                    <div style="background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px; border-radius: 12px; font-size: 0.85rem; margin-bottom: 1rem; text-align: center; font-weight: 600;">
                        <?php echo $mensaje_error; ?>
                    </div>
                <?php endif; ?>

                <form id="form-registro" action="registro.php" method="POST" novalidate>
                    
                    <!-- Campo: Nombre Completo -->
                    <div class="grupo-input">
                        <label for="nombre">Nombre completo</label>
                        <div class="input-con-icono">
                            <i data-lucide="user" class="icono-izquierdo"></i>
                            <input type="text" id="nombre" name="nombre" placeholder="Nombre">
                        </div>
                        <span class="error-campo" id="error-nombre"></span>
                    </div>

                    <!-- Campo: Correo Electrónico -->
                    <div class="grupo-input">
                        <label for="email">Correo electrónico</label>
                        <div class="input-con-icono">
                            <i data-lucide="mail" class="icono-izquierdo"></i>
                            <input type="email" id="email" name="email" placeholder="example@email.com">
                        </div>
                        <span class="error-campo" id="error-email"></span>
                    </div>

                    <!-- Campo Teléfono -->
<div class="grupo-input">
    <label for="telefono">Número de teléfono</label>
    <div class="input-con-icono">
        <i data-lucide="phone" class="icono-izquierdo"></i>
        <input 
            type="tel" 
            id="telefono" 
            name="telefono" 
            placeholder="3001234567" 
            maxlength="10" 
            inputmode="numeric" 
            pattern="[0-9]*"
        >
    </div>
    <span class="error-campo" id="error-telefono"></span>
</div>

                    <div class="grupo-input">
                        <label for="fecha_nacimiento">Fecha de nacimiento</label>
                        <div class="input-con-icono">
                            <i data-lucide="calendar" class="icono-izquierdo" aria-hidden="true"></i>
                            <input type="date" id="fecha_nacimiento" name="fecha_nacimiento"
                                   min="1000-01-01" max="<?= htmlspecialchars($hoy, ENT_QUOTES, 'UTF-8') ?>"
                                   value="<?= htmlspecialchars($fecha_nacimiento, ENT_QUOTES, 'UTF-8') ?>"
                                   autocomplete="bday" aria-describedby="error-fecha_nacimiento" required>
                        </div>
                        <span class="error-campo" id="error-fecha_nacimiento"></span>
                    </div>

                    <!-- Campo: Contraseña -->
                    <div class="grupo-input">
                        <label for="password">Contraseña</label>
                        <div class="input-con-icono">
                            <i data-lucide="lock" class="icono-izquierdo"></i>
                            <input type="password" id="password" name="password" placeholder="••••••••••••">
                            <button type="button" class="btn-toggle-pass" id="btn-toggle-password" aria-label="Mostrar contraseña">
                                <i data-lucide="eye"></i>
                            </button>
                        </div>
                        <span class="error-campo" id="error-password"></span>
                    </div>

                    <!-- Campo: Confirmar Contraseña -->
                    <div class="grupo-input">
                        <label for="confirm_password">Confirmar contraseña</label>
                        <div class="input-con-icono">
                            <i data-lucide="lock" class="icono-izquierdo"></i>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••••••">
                            <button type="button" class="btn-toggle-pass" id="btn-toggle-confirm" aria-label="Mostrar contraseña">
                                <i data-lucide="eye"></i>
                            </button>
                        </div>
                        <span class="error-campo" id="error-confirm_password"></span>
                    </div>

                    <!-- Términos y Condiciones -->
                    <div class="opcion-checkbox">
                        <input type="checkbox" id="terminos" name="terminos">
                        <label for="terminos">Acepto los <a href="terminos.html" target="_blank" rel="noopener">Términos y Condiciones</a> y la <a href="privacidad.html" target="_blank" rel="noopener">Política de Privacidad</a></label>
                    </div>
                    <span class="error-campo" id="error-terminos"></span>

                    <!-- Botón Enviar -->
                    <button type="submit" class="btn btn-primario margin-top-1">Registrarse</button>
                </form>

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
                    <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a></p>
                </footer>
                
            </div>
        </section>

    </main>

    <script>
        lucide.createIcons();
    </script>
    <script src="js/auth.js?v=2"></script>
    <script src="js/recarga-local.js?v=1"></script>
</body>
</html>
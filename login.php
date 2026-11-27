<?php
// HU-01. Verifica la contraseña antes de iniciar la sesión privada.
// login.php
session_start();

// Carga la conexión a la base de datos
require_once 'config/conexion.php';

$mensaje_error = '';
$mensaje_exito = '';

// Si viene redirigido desde un registro exitoso
if (isset($_GET['registro']) && $_GET['registro'] === 'exito') {
    $mensaje_exito = "¡Cuenta creada con éxito! Por favor inicia sesión.";
}

// Procesar el inicio de sesión
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $mensaje_error = "Por favor ingresa tu correo y contraseña.";
    } else {
        try {
            // Buscar al usuario por correo en la BD
            $stmt = $pdo->prepare("SELECT ID_USUARIO, NOMBRE, CORREO, PASSWORD_HASH, ESTADO FROM usuario WHERE CORREO = :correo");
            $stmt->execute(['correo' => $email]);
            $usuario = $stmt->fetch();

            if ($usuario) {
                if ($usuario['ESTADO'] !== 'ACTIVO') {
                    $mensaje_error = "Tu cuenta está inactiva o suspendida.";
                } elseif (password_verify($password, $usuario['PASSWORD_HASH'])) {
                    
                    // ¡Inicio de sesión correcto! Guardamos los datos en la sesión
                    $_SESSION['usuario_id']     = $usuario['ID_USUARIO'];
                    $_SESSION['usuario_nombre'] = $usuario['NOMBRE'];
                    $_SESSION['usuario_email']  = $usuario['CORREO'];

                    // Redirigir al archivo temporal dentro de la carpeta 'prueba'
                    header("Location: dashboard.php");
                    exit();

                } else {
                    $mensaje_error = "La contraseña es incorrecta.";
                }
            } else {
                $mensaje_error = "No existe una cuenta con este correo.";
            }

        } catch (PDOException $e) {
            header("Location: error_conexion.html");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahorra+ | Iniciar Sesión</title>
    
    <link rel="stylesheet" href="css/estilos.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .alerta-exito {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 12px;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-bottom: 1.2rem;
            text-align: center;
            font-weight: 600;
        }
        .alerta-error {
            background-color: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 12px;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-bottom: 1.2rem;
            text-align: center;
            font-weight: 600;
        }
    </style>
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

        <!-- Columna Derecha (Formulario de Login) -->
        <section class="seccion-auth">
            <div class="caja-auth">
                
                <div class="encabezado-auth">
                    <h2>Iniciar sesión 🔐</h2>
                    <p>Bienvenido de vuelta</p>
                </div>

                <!-- Alerta de Registro Exitoso -->
                <?php if (!empty($mensaje_exito)): ?>
                    <div class="alerta-exito">
                        <?php echo $mensaje_exito; ?>
                    </div>
                <?php endif; ?>

                <!-- Alerta de Error en Login -->
                <?php if (!empty($mensaje_error)): ?>
                    <div class="alerta-error">
                        <?php echo $mensaje_error; ?>
                    </div>
                <?php endif; ?>

                <form id="form-login" action="login.php" method="POST" novalidate>
                    
                    <!-- Campo: Correo Electrónico -->
                    <div class="grupo-input">
                        <label for="email">Correo electrónico</label>
                        <div class="input-con-icono">
                            <i data-lucide="mail" class="icono-izquierdo"></i>
                            <input type="email" id="email" name="email" placeholder="example@email.com">
                        </div>
                        <span class="error-campo" id="error-email"></span>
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

                    <!-- Recordarme y Olvidé Contraseña -->
                    <div class="opciones-login">
                        <div class="opcion-checkbox">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Recordarme</label>
                        </div>
                        <a href="recuperar.php" class="link-olvido">¿Olvidaste tu contraseña?</a>
                    </div>

                    <!-- Botón Iniciar Sesión -->
                    <button type="submit" class="btn btn-primario margin-top-1">Iniciar sesión</button>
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
                    <p>¿No tienes cuenta? <a href="registro.php">Regístrate gratis</a></p>
                </footer>
                
            </div>
        </section>

    </main>

    <script>
        lucide.createIcons();
    </script>
    <script src="js/auth.js"></script>
    <script src="js/recarga-local.js?v=1"></script>
</body>
</html>
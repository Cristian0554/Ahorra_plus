<?php
// HU-02 a HU-07. Reutiliza el menú y resalta la pantalla activa.
// Vista compartida. La pantalla le entrega el nombre, correo, iniciales y enlace activo.
if (!isset($pagina_activa)) { return; }
?>
<aside class="sidebar">
        <div class="logo-box">
            <div class="logo-icon">
                <img src="img/logo-sin-fondo.png" alt="Logo Ahorra+" style="width: 190%; height: 190%; object-fit: contain;">
            </div>
            <div>
                <div class="logo-title">Ahorra+</div>
                <div class="logo-sub">Pro Plan</div>
            </div>
        </div>

        <div class="usuario-card">
            <div class="avatar-sm"><?php echo $iniciales; ?></div>
            <div class="usuario-info">
                <h4><?php echo htmlspecialchars($nombre_usuario); ?></h4>
                <p><?php echo htmlspecialchars($email_usuario); ?></p>
            </div>
        </div>

        <div class="menu-seccion-titulo">MENÚ</div>
        <ul class="nav-links">
            <li><a href="dashboard.php"<?= $pagina_activa === "dashboard" ? ' class="active"' : '' ?>><i data-lucide="home"></i> Dashboard</a></li>
            <li><a href="metas.php"<?= $pagina_activa === "metas" ? ' class="active"' : '' ?>><i data-lucide="target"></i> Mis Metas</a></li>
            <li><a href="movimientos.php"<?= $pagina_activa === "movimientos" ? ' class="active"' : '' ?>><i data-lucide="credit-card"></i> Movimientos</a></li>
            <li><a href="estadisticas.php"<?= $pagina_activa === "estadisticas" ? ' class="active"' : '' ?>><i data-lucide="bar-chart-2"></i> Estadísticas</a></li>
            <li><a href="alertas.php"><i data-lucide="bell"></i> Alertas</a></li>
            <li><a href="perfil.php"<?= $pagina_activa === "perfil" ? ' class="active"' : '' ?>><i data-lucide="user"></i> Perfil</a></li>
        </ul>

        <div class="sidebar-footer">
            <ul class="nav-links">
                <li><a href="configuracion.php"<?= $pagina_activa === "configuracion" ? ' class="active"' : '' ?>><i data-lucide="settings"></i> Configuración</a></li>
                <li><a href="#"><i data-lucide="help-circle"></i> Soporte</a></li>
                <li><a href="logout.php" style="color: #ef4444;"><i data-lucide="log-out"></i> Cerrar sesión</a></li>
            </ul>
        </div>
    </aside>

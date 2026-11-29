<?php
// HU-01. Envía a cada visitante a la portada o a su panel según su sesión.
session_start();
header('Cache-Control: no-store, private');
header('Location: ' . (isset($_SESSION['usuario_id']) ? 'dashboard.php' : 'index.html'));
exit;

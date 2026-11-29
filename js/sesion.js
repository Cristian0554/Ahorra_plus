// Revalida la sesión al volver mediante el historial del navegador.
window.addEventListener('pageshow', evento => {
    if (evento.persisted) window.location.reload();
});

// HU-01. Avisa y cierra la sesión tras inactividad en una pantalla privada.
// Inicializa los iconos y cierra la sesion tras 30 minutos sin actividad en la pantalla.
const usaAvisoLargoDeSesion = document.currentScript.hasAttribute('data-aviso-largo');

document.addEventListener('DOMContentLoaded', function () {
    if (typeof lucide !== 'undefined') lucide.createIcons();

    const limiteInactividadMs = 30 * 60 * 1000;
    const aviso = usaAvisoLargoDeSesion
        ? 'Tu sesión ha expirado por inactividad (30 minutos sin movimiento).'
        : 'Tu sesión ha expirado por inactividad (30 minutos).';
    let temporizador;

    function reiniciarTemporizador() {
        clearTimeout(temporizador);
        temporizador = setTimeout(async () => {
            await avisos.mostrar(aviso, 'Sesión expirada');
            window.location.href = 'logout.php';
        }, limiteInactividadMs);
    }

    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach(evento => {
        window.addEventListener(evento, reiniciarTemporizador, { passive: true });
    });

    reiniciarTemporizador();
});

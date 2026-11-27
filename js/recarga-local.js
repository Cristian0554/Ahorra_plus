// Herramienta de desarrollo. Recarga la página al detectar cambios en localhost.
// En localhost, recarga la pestaña al detectar cambios en el código de Ahorra+.
(() => {
    if (!['localhost', '127.0.0.1', '[::1]'].includes(window.location.hostname)) return;

    const endpoint = new URL('../api/version-local.php', document.currentScript.src);
    let versionActual;
    let formularioEnEdicion = false;

    document.addEventListener('input', evento => {
        if (evento.target.form) formularioEnEdicion = true;
    });
    document.addEventListener('reset', () => { formularioEnEdicion = false; });
    document.addEventListener('submit', () => { formularioEnEdicion = false; });

    async function comprobarVersion() {
        try {
            const respuesta = await fetch(endpoint, { cache: 'no-store', signal: AbortSignal.timeout(5000) });
            if (!respuesta.ok) return;

            const { version } = await respuesta.json();
            if (typeof version !== 'string') return;
            if (versionActual === undefined) versionActual = version;
            if (version !== versionActual && !formularioEnEdicion) {
                window.location.reload();
                return;
            }
        } catch (error) {
            // Apache puede detenerse temporalmente durante un cambio local.
        } finally {
            window.setTimeout(comprobarVersion, 2000);
        }
    }

    comprobarVersion();
})();
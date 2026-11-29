// HU-07. Aplica la apariencia de la cuenta y envía cambios a su configuración.
(() => {
    const sistema = window.matchMedia('(prefers-color-scheme: dark)');
    let preferencia = document.currentScript.dataset.preferencia;

    function aplicarTema() {
        const oscuro = preferencia === 'oscuro' || (preferencia === 'sistema' && sistema.matches);
        document.documentElement.dataset.tema = oscuro ? 'oscuro' : 'claro';
    }

    aplicarTema();
    sistema.addEventListener('change', aplicarTema);

    document.addEventListener('DOMContentLoaded', () => {
        const selector = document.getElementById('preferenciaTema');
        if (!selector) return;
        const estado = document.getElementById('estadoTema');
        selector.value = preferencia;
        selector.addEventListener('change', async () => {
            selector.disabled = true;
            estado.textContent = 'Guardando preferencia…';
            const tema = selector.value;
            try {
                const respuesta = await fetch('api/tema.php', {
                    method: 'POST',
                    body: new URLSearchParams({ tema, csrf: selector.dataset.csrf })
                });
                const datos = await respuesta.json();
                if (!respuesta.ok || datos.status !== 'success') {
                    throw new Error(datos.mensaje || 'No se pudo guardar tu preferencia.');
                }
                preferencia = tema;
                aplicarTema();
                estado.textContent = 'Preferencia guardada en tu cuenta.';
            } catch (error) {
                selector.value = preferencia;
                estado.textContent = error.message || 'No se pudo guardar tu preferencia.';
            } finally {
                selector.disabled = false;
            }
        });
    });
})();
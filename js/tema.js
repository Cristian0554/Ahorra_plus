// HU-07. Aplica el tema guardado antes de mostrar cada pantalla privada.
// Aplica la preferencia antes de mostrar la pantalla y la guarda en este navegador.
(() => {
    const clave = 'ahorra-plus-tema';
    const sistema = window.matchMedia('(prefers-color-scheme: dark)');
    let preferencia = 'claro';

    try {
        const guardada = localStorage.getItem(clave);
        if (['claro', 'oscuro', 'sistema'].includes(guardada)) preferencia = guardada;
    } catch (error) {
        // La aplicación funciona aunque el navegador bloquee el almacenamiento.
    }

    /**
     * Resuelve la preferencia actual para reflejar también los cambios del tema del sistema.
     * @returns {void}
     */
    function aplicarTema() {
        const oscuro = preferencia === 'oscuro' || (preferencia === 'sistema' && sistema.matches);
        document.documentElement.dataset.tema = oscuro ? 'oscuro' : 'claro';
    }

    aplicarTema();
    sistema.addEventListener('change', aplicarTema);

    document.addEventListener('DOMContentLoaded', () => {
        const selector = document.getElementById('preferenciaTema');
        if (!selector) return;
        selector.value = preferencia;
        selector.addEventListener('change', () => {
            preferencia = selector.value;
            aplicarTema();
            const estado = document.getElementById('estadoTema');
            try {
                localStorage.setItem(clave, preferencia);
                estado.textContent = 'Preferencia guardada en este navegador.';
            } catch (error) {
                estado.textContent = 'Tema aplicado para esta página.';
            }
        });
    });
})();
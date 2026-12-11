// HU-04. Coordina los formularios de creación, aporte, retiro y eliminación de metas.
// js/metas.js
document.addEventListener("DOMContentLoaded", function () {
    // Función centralizada para procesar respuestas sin ocultar errores
    /**
     * Centraliza los envíos de metas para que los formularios lean la misma respuesta de la API.
     * @param {FormData} formData Acción y campos del formulario de la meta.
     * @returns {Promise<Object|null>} Respuesta JSON, o null si la pantalla se recarga.
     */
    async function enviarAccionMeta(formData) {
        const res = await fetch('api/metas.php', {
            method: 'POST',
                    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-escritura"]').content },
            credentials: 'same-origin',
            body: formData
        });

        const texto = await res.text();

        // Si el hosting devuelve el reto aes.js, recargar la página para renovar la cookie
        if (texto.includes('/aes.js') || texto.includes('toNumbers(')) {
            await avisos.mostrar("Se renovó la seguridad del servidor. La página se actualizará; vuelve a intentar.");
            window.location.reload();
            return null;
        }

        try {
            return JSON.parse(texto);
        } catch (e) {
            throw new Error("Respuesta del servidor (HTTP " + res.status + "): " + texto.substring(0, 250));
        }
    }

    // ==========================================
    // MODAL 1: CREAR NUEVA META
    // ==========================================
    const modalNuevaMeta = document.getElementById('modalNuevaMeta');
    const btnAbrirNuevaMeta = document.getElementById('btnAbrirNuevaMeta');
    const btnCerrarNuevaMeta = document.getElementById('btnCerrarNuevaMeta');
    const btnCancelarNuevaMeta = document.getElementById('btnCancelarNuevaMeta');
    const formNuevaMeta = document.getElementById('formNuevaMeta');
    const inputCategoria = document.getElementById('inputCategoriaMeta');
    const botonesCategoria = document.querySelectorAll('.cat-opcion-btn');

    if (btnAbrirNuevaMeta && modalNuevaMeta) {
        btnAbrirNuevaMeta.addEventListener('click', () => {
            modalNuevaMeta.style.display = 'flex';
        });
    }

    function cerrarModalNueva() {
        if (modalNuevaMeta) modalNuevaMeta.style.display = 'none';
    }
    if (btnCerrarNuevaMeta) btnCerrarNuevaMeta.addEventListener('click', cerrarModalNueva);
    if (btnCancelarNuevaMeta) btnCancelarNuevaMeta.addEventListener('click', cerrarModalNueva);

    botonesCategoria.forEach(btn => {
        btn.addEventListener('click', function () {
            botonesCategoria.forEach(b => b.classList.remove('seleccionada'));
            this.classList.add('seleccionada');
            inputCategoria.value = this.getAttribute('data-cat');
        });
    });

    if (formNuevaMeta) {
        formNuevaMeta.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btnSubmit = document.getElementById('btnSubmitCrearMeta');
            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Creando...';

            try {
                const formData = new FormData(formNuevaMeta);
                formData.append('accion', 'crear');

                const data = await enviarAccionMeta(formData);
                if (!data) return;

                if (data.status === 'success') {
                    cerrarModalNueva();
                    formNuevaMeta.reset();
                    window.location.reload();
                } else {
                    await avisos.mostrar(data.mensaje, 'No se pudo completar la acción');
                    btnSubmit.disabled = false;
                    btnSubmit.textContent = 'Crear meta';
                }
            } catch (err) {
                await avisos.mostrar(err.message, 'No se pudo completar la acción');
                btnSubmit.disabled = false;
                btnSubmit.textContent = 'Crear meta';
            }
        });
    }

    // ==========================================
    // MODAL 2: AGREGAR AHORRO A UNA META
    // ==========================================
    const modalAbono = document.getElementById('modalAgregarAhorro');
    const btnCerrarAbono = document.getElementById('btnCerrarAbono');
    const btnCancelarAbono = document.getElementById('btnCancelarAbono');
    const formAbono = document.getElementById('formAgregarAhorro');
    const inputIdMetaAbono = document.getElementById('inputIdMetaAbono');
    const tituloMetaAbono = document.getElementById('tituloMetaAbono');

    document.querySelectorAll('.btn-agregar-ahorro').forEach(btn => {
        btn.addEventListener('click', function () {
            inputIdMetaAbono.value = this.getAttribute('data-id');
            tituloMetaAbono.textContent = this.getAttribute('data-nombre');
            modalAbono.style.display = 'flex';
        });
    });

    function cerrarModalAbono() {
        if (modalAbono) modalAbono.style.display = 'none';
    }
    if (btnCerrarAbono) btnCerrarAbono.addEventListener('click', cerrarModalAbono);
    if (btnCancelarAbono) btnCancelarAbono.addEventListener('click', cerrarModalAbono);

    if (formAbono) {
        formAbono.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btnSubmitAbono = document.getElementById('btnSubmitAbono');
            btnSubmitAbono.disabled = true;
            btnSubmitAbono.textContent = 'Guardando...';

            try {
                const formData = new FormData(formAbono);
                formData.append('accion', 'abonar');

                const data = await enviarAccionMeta(formData);
                if (!data) return;

                if (data.status === 'success') {
                    cerrarModalAbono();
                    window.location.reload();
                } else {
                    await avisos.mostrar(data.mensaje, 'No se pudo completar la acción');
                    btnSubmitAbono.disabled = false;
                    btnSubmitAbono.textContent = 'Confirmar ahorro';
                }
            } catch (err) {
                await avisos.mostrar(err.message, 'No se pudo completar la acción');
                btnSubmitAbono.disabled = false;
                btnSubmitAbono.textContent = 'Confirmar ahorro';
            }
        });
    }

    // ==========================================
    // MODAL 3: SACAR DINERO DE UNA META
    // ==========================================
    const modalRetiro = document.getElementById('modalSacarDinero');
    const btnCerrarRetiro = document.getElementById('btnCerrarRetiro');
    const btnCancelarRetiro = document.getElementById('btnCancelarRetiro');
    const formRetiro = document.getElementById('formSacarDinero');
    const inputIdMetaRetiro = document.getElementById('inputIdMetaRetiro');
    const tituloMetaRetiro = document.getElementById('tituloMetaRetiro');
    const textoDisponibleMeta = document.getElementById('textoDisponibleMeta');
    const inputMontoRetiro = document.getElementById('inputMontoRetiro');

    document.querySelectorAll('.btn-sacar-dinero').forEach(btn => {
        btn.addEventListener('click', function () {
            const idMeta = this.getAttribute('data-id');
            const nombreMeta = this.getAttribute('data-nombre');
            const ahorrado = parseFloat(this.getAttribute('data-ahorrado')) || 0;

            inputIdMetaRetiro.value = idMeta;
            tituloMetaRetiro.textContent = nombreMeta;
            textoDisponibleMeta.textContent = '$' + ahorrado.toLocaleString('es-CO', { minimumFractionDigits: 2 });
            inputMontoRetiro.dataset.max = ahorrado;
            inputMontoRetiro.value = '';
            inputMontoRetiro.setCustomValidity('');
            modalRetiro.style.display = 'flex';
        });
    });

    function cerrarModalRetiro() {
        if (modalRetiro) modalRetiro.style.display = 'none';
    }
    if (btnCerrarRetiro) btnCerrarRetiro.addEventListener('click', cerrarModalRetiro);
    if (btnCancelarRetiro) btnCancelarRetiro.addEventListener('click', cerrarModalRetiro);

    if (formRetiro) {
        formRetiro.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btnSubmitRetiro = document.getElementById('btnSubmitRetiro');
            btnSubmitRetiro.disabled = true;
            btnSubmitRetiro.textContent = 'Procesando...';

            try {
                const formData = new FormData(formRetiro);
                formData.append('accion', 'retirar');

                const data = await enviarAccionMeta(formData);
                if (!data) return;

                if (data.status === 'success') {
                    cerrarModalRetiro();
                    window.location.reload();
                } else {
                    await avisos.mostrar(data.mensaje, 'No se pudo completar la acción');
                    btnSubmitRetiro.disabled = false;
                    btnSubmitRetiro.textContent = 'Confirmar retiro';
                }
            } catch (err) {
                await avisos.mostrar(err.message, 'No se pudo completar la acción');
                btnSubmitRetiro.disabled = false;
                btnSubmitRetiro.textContent = 'Confirmar retiro';
            }
        });
    }

    // ==========================================
    // ELIMINAR META
    // ==========================================
    document.querySelectorAll('.btn-meta-menu').forEach(btn => {
        btn.addEventListener('click', async function () {
            const idMeta = this.getAttribute('data-id');
            const nombreMeta = this.getAttribute('data-nombre');
            if (await avisos.confirmar(`¿Deseas eliminar la meta "${nombreMeta}"? Si tiene saldo ahorrado, regresará a tu cuenta disponible.`, 'Eliminar')) {
                try {
                    const formData = new FormData();
                    formData.append('accion', 'eliminar');
                    formData.append('id_meta', idMeta);

                    const data = await enviarAccionMeta(formData);
                    if (!data) return;

                    if (data.status === 'success') {
                        window.location.reload();
                    } else {
                        await avisos.mostrar(data.mensaje, 'No se pudo completar la acción');
                    }
                } catch (err) {
                    await avisos.mostrar(err.message, 'No se pudo completar la acción');
                }
            }
        });
    });
});
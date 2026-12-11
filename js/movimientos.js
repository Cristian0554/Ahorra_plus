// HU-03. Aplica los filtros del historial y envía las ediciones al servidor.
// js/movimientos.js
document.addEventListener("DOMContentLoaded", function () {
    // Filtrado en tiempo real (Todos / Ingresos / Gastos y buscador)
    const pills = document.querySelectorAll('.pill-filtro-mov');
    const inputBuscar = document.getElementById('inputBuscarMovimiento');
    const filas = document.querySelectorAll('.fila-movimiento');
    const sinCoincidencias = document.getElementById('sinCoincidenciasMov');
    let filtroTipoActual = document.querySelector('.pill-filtro-mov.activo').dataset.filtro;

    function aplicarFiltros() {
        let visibles = 0;
        const texto = (inputBuscar?.value || '').toLowerCase().trim();
        filas.forEach(fila => {
            const tipo = fila.getAttribute('data-tipo');
            const contenido = fila.getAttribute('data-busqueda');
            const coincideTipo = (filtroTipoActual === 'todos') || (tipo === filtroTipoActual);
            const coincideTexto = !texto || contenido.includes(texto);
            const visible = coincideTipo && coincideTexto;
            fila.style.display = visible ? '' : 'none';
            if (visible) visibles++;
        });
        if (sinCoincidencias) sinCoincidencias.hidden = visibles > 0;
    }

    pills.forEach(pill => {
        pill.addEventListener('click', function () {
            pills.forEach(boton => {
                const activo = boton === this;
                boton.classList.toggle('activo', activo);
                boton.setAttribute('aria-pressed', String(activo));
            });
            filtroTipoActual = this.getAttribute('data-filtro');
            aplicarFiltros();
        });
    });

    if (inputBuscar) {
        inputBuscar.addEventListener('input', aplicarFiltros);
    }

    aplicarFiltros();

    // Enviar peticiones a api/movimientos.php
    /**
     * Envía una operación del historial y lee la respuesta usada para actualizar la pantalla.
     * @param {FormData} formData Acción y valores enviados al servidor.
     * @returns {Promise<Object|null>} Respuesta JSON, o null si la pantalla se recarga.
     */
    async function enviarAccionMov(formData) {
        const res = await fetch('api/movimientos.php', {
            method: 'POST',
                    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-escritura"]').content },
            credentials: 'same-origin',
            body: formData
        });
        const texto = await res.text();
        if (texto.includes('/aes.js') || texto.includes('toNumbers(')) {
            await avisos.mostrar("Se renovó la seguridad del servidor. La página se recargará; vuelve a intentarlo.");
            window.location.reload();
            return null;
        }
        try {
            return JSON.parse(texto);
        } catch (e) {
            throw new Error("Respuesta inesperada del servidor: " + texto.substring(0, 200));
        }
    }

    // Modal Editar Movimiento (Descripción, Fecha y Monto)
    const modalEditar = document.getElementById('modalEditarMontoMov');
    const formEditar = document.getElementById('formEditarMontoMov');
    const inputIdMov = document.getElementById('editIdMovimiento');
    const inputTipoMov = document.getElementById('editTipoMovimiento');
    const inputNuevaDesc = document.getElementById('editNuevaDescripcion');
    const inputNuevaFecha = document.getElementById('editNuevaFecha');
    const inputNuevoMonto = document.getElementById('editNuevoMonto');
    const labelSubtituloMov = document.getElementById('editDescMovimiento');

    document.querySelectorAll('.btn-mov-edit').forEach(btn => {
        btn.addEventListener('click', function () {
            const desc = this.getAttribute('data-desc');
            const fechaIso = this.getAttribute('data-fecha');
            const monto = this.getAttribute('data-monto');
            const tipo = this.getAttribute('data-tipo');

            inputIdMov.value = this.getAttribute('data-id');
            inputTipoMov.value = tipo;
            inputNuevaDesc.value = desc;
            inputNuevaFecha.value = fechaIso;
            inputNuevoMonto.value = monto.replace('.', ',');
            inputNuevoMonto.dispatchEvent(new Event('input'));
            labelSubtituloMov.textContent = (tipo === 'ingreso' ? 'Ingreso' : 'Gasto') + ' • ' + desc;
            modalEditar.style.display = 'flex';
        });
    });

    document.getElementById('btnCerrarEditarMov')?.addEventListener('click', () => modalEditar.style.display = 'none');
    document.getElementById('btnCancelarEditarMov')?.addEventListener('click', () => modalEditar.style.display = 'none');

    if (formEditar) {
        formEditar.addEventListener('submit', async function (e) {
            e.preventDefault();

            // Confirmación solicitada antes de guardar los cambios
            if (!await avisos.confirmar("¿Estás seguro de que deseas guardar los cambios realizados en este movimiento?")) {
                return;
            }

            const btnSave = document.getElementById('btnSubmitEditarMov');
            btnSave.disabled = true;
            btnSave.textContent = 'Guardando...';

            try {
                const formData = new FormData(formEditar);
                formData.append('accion', 'editar_movimiento');
                const data = await enviarAccionMov(formData);
                if (!data) return;

                if (data.status === 'success') {
                    window.location.reload();
                } else {
                    await avisos.mostrar(data.mensaje, 'No se pudo completar la acción');
                    btnSave.disabled = false;
                    btnSave.textContent = 'Guardar cambios';
                }
            } catch (err) {
                await avisos.mostrar(err.message, 'No se pudo completar la acción');
                btnSave.disabled = false;
                btnSave.textContent = 'Guardar cambios';
            }
        });
    }

    // Eliminar Movimiento
    document.querySelectorAll('.btn-mov-del').forEach(btn => {
        btn.addEventListener('click', async function () {
            const id = this.getAttribute('data-id');
            const tipo = this.getAttribute('data-tipo');
            const desc = this.getAttribute('data-desc');

            if (await avisos.confirmar(`¿Estás seguro de eliminar definitivamente el movimiento "${desc}"? Se borrará de la base de datos y se ajustará tu saldo.`, 'Eliminar')) {
                try {
                    const formData = new FormData();
                    formData.append('accion', 'eliminar');
                    formData.append('id_movimiento', id);
                    formData.append('tipo', tipo);

                    const data = await enviarAccionMov(formData);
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
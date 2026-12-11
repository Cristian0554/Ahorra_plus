// HU-06. Abre el editor y envía los datos para guardarlos.
// js/perfil.js
document.addEventListener("DOMContentLoaded", function () {
    // Control del modal Editar Perfil
    const modalEditarPerfil = document.getElementById('modalEditarPerfil');
    const btnAbrirEditar = document.getElementById('btnAbrirEditarPerfil');
    const btnCamEditar = document.getElementById('btnCamEditarPerfil');
    const btnCerrarEditar = document.getElementById('btnCerrarEditarPerfil');
    const btnCancelarEditar = document.getElementById('btnCancelarEditarPerfil');
    const formEditarPerfil = document.getElementById('formEditarPerfil');
    const telefono = document.getElementById('telefonoPerfil');
    telefono.addEventListener('input', () => {
        const valor = telefono.value.replace(/[^0-9]/g, '').slice(0, 10);
        if (telefono.value !== valor) telefono.value = valor;
    });

    /**
     * Muestra el formulario sin salir de la ficha de perfil.
     * @returns {void}
     */
    function abrirModal() {
        if (modalEditarPerfil) modalEditarPerfil.style.display = 'flex';
    }

    function cerrarModal() {
        if (modalEditarPerfil) modalEditarPerfil.style.display = 'none';
    }

    if (btnAbrirEditar) btnAbrirEditar.addEventListener('click', abrirModal);
    if (btnCamEditar) btnCamEditar.addEventListener('click', abrirModal);
    if (btnCerrarEditar) btnCerrarEditar.addEventListener('click', cerrarModal);
    if (btnCancelarEditar) btnCancelarEditar.addEventListener('click', cerrarModal);

    if (formEditarPerfil) {
        formEditarPerfil.addEventListener('submit', async function (e) {
            e.preventDefault();

            if (telefono.value !== telefono.defaultValue && !/^[0-9]{10}$/.test(telefono.value)) {
                await avisos.mostrar('El teléfono debe contener exactamente 10 dígitos.', 'Revisa el teléfono');
                telefono.focus();
                return;
            }

            if (!await avisos.confirmar("¿Estás seguro de que deseas actualizar tu información personal?")) {
                return;
            }

            const btnGuardar = document.getElementById('btnSubmitEditarPerfil');
            btnGuardar.disabled = true;
            btnGuardar.textContent = 'Guardando...';

            try {
                const formData = new FormData(formEditarPerfil);
                const res = await fetch('api/perfil.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-escritura"]').content },
                    credentials: 'same-origin',
                    body: formData
                });

                const texto = await res.text();
                if (texto.includes('/aes.js') || texto.includes('toNumbers(')) {
                    await avisos.mostrar("Se renovó la seguridad del servidor. La página se recargará; vuelve a intentarlo.");
                    window.location.reload();
                    return;
                }

                const data = JSON.parse(texto);
                if (data.status === 'success') {
                    cerrarModal();
                    window.location.reload();
                } else {
                    await avisos.mostrar(data.mensaje, 'No se pudo completar la acción');
                    btnGuardar.disabled = false;
                    btnGuardar.textContent = 'Guardar cambios';
                }
            } catch (err) {
                await avisos.mostrar('Error de conexión al actualizar el perfil. Intenta nuevamente.');
                btnGuardar.disabled = false;
                btnGuardar.textContent = 'Guardar cambios';
            }
        });
    }
});
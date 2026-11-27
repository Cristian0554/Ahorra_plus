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

            if (!confirm("¿Estás seguro de que deseas actualizar tu información personal?")) {
                return;
            }

            const btnGuardar = document.getElementById('btnSubmitEditarPerfil');
            btnGuardar.disabled = true;
            btnGuardar.textContent = 'Guardando...';

            try {
                const formData = new FormData(formEditarPerfil);
                const res = await fetch('api/perfil.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                });

                const texto = await res.text();
                if (texto.includes('/aes.js') || texto.includes('toNumbers(')) {
                    alert("Se renovó la seguridad del servidor. La página se recargará; vuelve a intentarlo.");
                    window.location.reload();
                    return;
                }

                const data = JSON.parse(texto);
                if (data.status === 'success') {
                    cerrarModal();
                    window.location.reload();
                } else {
                    alert('Error: ' + data.mensaje);
                    btnGuardar.disabled = false;
                    btnGuardar.textContent = 'Guardar cambios';
                }
            } catch (err) {
                alert('Error de conexión al actualizar el perfil. Intenta nuevamente.');
                btnGuardar.disabled = false;
                btnGuardar.textContent = 'Guardar cambios';
            }
        });
    }
});
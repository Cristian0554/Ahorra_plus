// HU-01. Da retroalimentación inmediata en los formularios de acceso y registro.
document.addEventListener("DOMContentLoaded", function () {

    // 1. MOSTRAR / OCULTAR CONTRASEÑA (OJO)
    /**
     * Permite revisar lo escrito antes de enviar la contraseña.
     * @param {string} idBoton ID del control de visibilidad.
     * @param {string} idInput ID del campo de contraseña.
     * @returns {void}
     */
    function activarOjoPassword(idBoton, idInput) {
        const boton = document.getElementById(idBoton);
        const input = document.getElementById(idInput);

        if (!boton || !input) return;

        boton.addEventListener("click", function (e) {
            e.preventDefault();
            const esPassword = input.type === "password";

            input.type = esPassword ? "text" : "password";

            this.innerHTML = esPassword 
                ? '<i data-lucide="eye-off"></i>' 
                : '<i data-lucide="eye"></i>';

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }

    activarOjoPassword("btn-toggle-password", "password");
    activarOjoPassword("btn-toggle-confirm", "confirm_password");

// RESTRICCIÓN EN TIEMPO REAL DEL TELÉFONO (MÁXIMO 10 NÚMEROS)
const inputTelefono = document.getElementById("telefono");
if (inputTelefono) {

    // 1. Bloquea las teclas si ya hay 10 dígitos (excepto Borrar, Tab, Enter o Flechas)
    inputTelefono.addEventListener("keydown", function (e) {
        const teclasPermitidas = ["Backspace", "Delete", "ArrowLeft", "ArrowRight", "Tab", "Enter"];
        
        // Si no es una tecla de control y ya alcanzó 10 caracteres, cancela el evento
        if (!teclasPermitidas.includes(e.key) && this.value.length >= 10 && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
        }
    });

    // 2. Limpia si pegan texto o se usan teclados táctiles de celular
    inputTelefono.addEventListener("input", function () {
        // Remueve letras y símbolos
        this.value = this.value.replace(/[^0-9]/g, '');

        // Recorta estrictamente a 10
        if (this.value.length > 10) {
            this.value = this.value.slice(0, 10);
        }
    });
}

    // 3. VALIDACIÓN AL ENVIAR REGISTRO
    const formRegistro = document.getElementById("form-registro");
    if (formRegistro) {
        formRegistro.addEventListener("submit", function (e) {
            let esValido = true;
            limpiarErrores();

            const inputNombre   = document.getElementById("nombre");
            const inputEmail    = document.getElementById("email");
            const inputTel      = document.getElementById("telefono");
            const inputFecha    = document.getElementById("fecha_nacimiento");
            const inputPassword = document.getElementById("password");
            const inputConfirm  = document.getElementById("confirm_password");
            const checkboxTerminos = document.getElementById("terminos");

            // Validar Nombre
            if (inputNombre && inputNombre.value.trim().length < 3) {
                mostrarError(inputNombre, "error-nombre", "Ingresa tu nombre completo.");
                esValido = false;
            }

            // Validar Correo
            const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (inputEmail && !regexEmail.test(inputEmail.value.trim())) {
                mostrarError(inputEmail, "error-email", "Ingresa un correo electrónico válido.");
                esValido = false;
            }

            // Validar Teléfono (Debe tener entre 7 y 10 dígitos exactos)
            if (inputTel && (inputTel.value.length < 7 || inputTel.value.length > 10)) {
                mostrarError(inputTel, "error-telefono", "El teléfono debe contener entre 7 y 10 dígitos.");
                esValido = false;
            }

            // El formulario usa sus propios mensajes de validación, incluido el calendario.
            if (inputFecha && (!inputFecha.value || !inputFecha.validity.valid)) {
                mostrarError(inputFecha, "error-fecha_nacimiento", "Ingresa una fecha de nacimiento válida que no sea futura.");
                esValido = false;
            }

            // Validar Contraseña
            if (inputPassword && inputPassword.value.length < 6) {
                mostrarError(inputPassword, "error-password", "La contraseña debe tener al menos 6 caracteres.");
                esValido = false;
            }

            // Validar Confirmación
            if (inputConfirm && (inputPassword.value !== inputConfirm.value || inputConfirm.value === "")) {
                mostrarError(inputConfirm, "error-confirm_password", "Las contraseñas no coinciden.");
                esValido = false;
            }

            // Validar Términos
            if (checkboxTerminos && !checkboxTerminos.checked) {
                const spanTerminos = document.getElementById("error-terminos");
                if (spanTerminos) spanTerminos.textContent = "Debes aceptar los términos y condiciones.";
                esValido = false;
            }

            if (!esValido) {
                e.preventDefault();
            }
        });
    }

    // 4. VALIDACIÓN AL ENVIAR LOGIN
    const formLogin = document.getElementById("form-login");
    if (formLogin) {
        formLogin.addEventListener("submit", function (e) {
            let esValido = true;
            limpiarErrores();

            const inputEmail = document.getElementById("email");
            const inputPassword = document.getElementById("password");

            const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (inputEmail && !regexEmail.test(inputEmail.value.trim())) {
                mostrarError(inputEmail, "error-email", "Ingresa un correo electrónico válido.");
                esValido = false;
            }

            if (inputPassword && inputPassword.value.trim() === "") {
                mostrarError(inputPassword, "error-password", "Ingresa tu contraseña.");
                esValido = false;
            }

            if (!esValido) {
                e.preventDefault();
            }
        });
    }

    // 5. FUNCIONES AUXILIARES DE ERROR
    function mostrarError(inputElement, idErrorSpan, mensaje) {
        inputElement.classList.add("input-error");
        const spanError = document.getElementById(idErrorSpan);
        if (spanError) spanError.textContent = mensaje;
    }

    function limpiarErrores() {
        const errores = document.querySelectorAll(".error-campo");
        errores.forEach(el => el.textContent = "");

        const inputs = document.querySelectorAll("input");
        inputs.forEach(el => el.classList.remove("input-error"));
    }
});
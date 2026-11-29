// Abre avisos dentro de Ahorra+ y procesa uno a la vez.
const avisos = (() => {
    let pendiente = Promise.resolve();

    function abrir(mensaje, opciones) {
        return new Promise(resolve => {
            const dialogo = document.createElement('dialog');
            dialogo.className = 'aviso-dialogo';
            dialogo.setAttribute('aria-labelledby', 'aviso-titulo');
            dialogo.setAttribute('aria-describedby', 'aviso-mensaje');

            const titulo = document.createElement('h2');
            titulo.id = 'aviso-titulo';
            titulo.textContent = opciones.titulo;

            const texto = document.createElement('p');
            texto.id = 'aviso-mensaje';
            texto.textContent = String(mensaje);

            const acciones = document.createElement('div');
            acciones.className = 'aviso-acciones';
            const aceptar = document.createElement('button');
            aceptar.type = 'button';
            aceptar.className = 'aviso-aceptar';
            aceptar.textContent = opciones.aceptar;
            aceptar.addEventListener('click', () => dialogo.close('aceptar'));

            if (opciones.confirmacion) {
                const cancelar = document.createElement('button');
                cancelar.type = 'button';
                cancelar.className = 'aviso-cancelar';
                cancelar.textContent = 'Cancelar';
                cancelar.autofocus = true;
                cancelar.addEventListener('click', () => dialogo.close('cancelar'));
                acciones.append(cancelar);
            } else {
                aceptar.autofocus = true;
            }
            acciones.append(aceptar);
            dialogo.append(titulo, texto, acciones);

            const anterior = document.activeElement;
            dialogo.addEventListener('close', () => {
                const confirmado = dialogo.returnValue === 'aceptar';
                dialogo.remove();
                if (anterior && anterior.isConnected) anterior.focus();
                resolve(confirmado);
            }, { once: true });

            document.body.append(dialogo);
            dialogo.showModal();
        });
    }

    function encolar(mensaje, opciones) {
        const siguiente = pendiente.then(() => abrir(mensaje, opciones));
        pendiente = siguiente.catch(() => {});
        return siguiente;
    }

    return {
        mostrar(mensaje, titulo = 'Aviso de Ahorra+') {
            return encolar(mensaje, { titulo, aceptar: 'Entendido', confirmacion: false });
        },
        confirmar(mensaje, aceptar = 'Confirmar') {
            return encolar(mensaje, { titulo: 'Confirma la acción', aceptar, confirmacion: true });
        }
    };
})();
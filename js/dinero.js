// HU-03 y HU-04. Separa el formato visual en pesos del número que recibe PHP.
// Presenta importes en formato colombiano y envía a PHP un decimal sin agrupadores.
(() => {
    /**
     * Quita los separadores visuales para que PHP reciba el importe original.
     * @param {string} valor Importe formateado en la pantalla.
     * @returns {string} Importe sin separadores de miles, con punto decimal si lo hay.
     */
    function canonico(valor) {
        return valor.replace(/\./g, '').replace(',', '.');
    }

    function formatear(valor) {
        const limpio = valor.replace(/[^\d,]/g, '');
        const coma = limpio.indexOf(',');
        const entero = coma < 0 ? limpio : limpio.slice(0, coma);
        const centavos = coma < 0 ? '' : limpio.slice(coma + 1).replace(/,/g, '').slice(0, 2);
        const agrupado = entero.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return coma < 0 ? agrupado : (agrupado || '0') + ',' + centavos;
    }

    function validar(campo) {
        const monto = Number(canonico(campo.value));
        const maximo = campo.dataset.max;
        let mensaje = '';
        if (campo.value && (!Number.isFinite(monto) || monto < 0.01)) {
            mensaje = 'Ingresa un monto mayor que cero.';
        } else if (maximo !== undefined && monto > Number(maximo)) {
            mensaje = 'El monto supera el dinero disponible.';
        }
        campo.setCustomValidity(mensaje);
    }

    document.querySelectorAll('input[data-dinero]').forEach(campo => {
        campo.addEventListener('input', () => {
            const antesDelCursor = campo.value.slice(0, campo.selectionStart).replace(/[^\d,]/g, '').length;
            campo.value = formatear(campo.value);
            let cursor = 0;
            let caracteres = 0;
            while (cursor < campo.value.length && caracteres < antesDelCursor) {
                if (campo.value[cursor] !== '.') caracteres++;
                cursor++;
            }
            campo.setSelectionRange(cursor, cursor);
            validar(campo);
        });

        campo.addEventListener('blur', () => {
            campo.value = campo.value.replace(/,$/, '');
            validar(campo);
        });

        campo.form.addEventListener('reset', () => campo.setCustomValidity(''));
        campo.form.addEventListener('formdata', evento => {
            evento.formData.set(campo.name, canonico(campo.value));
        });
    });
})();
// HU-02 y HU-05. Mantiene al menos una serie visible en las gráficas.
// Mantiene la selección de series al cambiar de período o volver a cargar un gráfico.
function configurarSeriesGrafico(selector, obtenerGrafico, claseOculta) {
    const botones = Array.from(document.querySelectorAll(selector));
    const activas = botones.map(boton => boton.getAttribute('aria-pressed') === 'true');

    botones.forEach((boton, indice) => {
        boton.addEventListener('click', () => {
            if (activas[indice] && activas.filter(Boolean).length === 1) return;

            activas[indice] = !activas[indice];
            boton.setAttribute('aria-pressed', String(activas[indice]));
            boton.classList.toggle(claseOculta, !activas[indice]);

            const grafico = obtenerGrafico();
            if (!grafico) return;
            if (activas[indice]) grafico.show(indice);
            else grafico.hide(indice);
        });
    });

    return indice => activas[indice];
}
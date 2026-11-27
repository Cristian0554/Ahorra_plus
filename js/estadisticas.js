// HU-05. Renderiza las series del período elegido y genera el archivo CSV.
// js/estadisticas.js
document.addEventListener("DOMContentLoaded", function () {
    let datosGlobales = null;
    let periodoActual = '6M';
    let chartBarras = null;
    let chartDona = null;
    const serieActiva = configurarSeriesGrafico('.btn-serie-leyenda', () => chartBarras, 'oculta');

    const estilosCategoria = {
        'Vacaciones': { emoji: '🏖️', bg: '#e0f2fe', color: '#2563eb' },
        'Emergencia': { emoji: '🛡️', bg: '#dcfce7', color: '#16a34a' },
        'Tecnología': { emoji: '💻', bg: '#f3e8ff', color: '#9333ea' },
        'Hogar':      { emoji: '🏠', bg: '#ffedd5', color: '#ea580c' },
        'Educación':  { emoji: '🎓', bg: '#e0e7ff', color: '#4338ca' },
        'Vehículo':   { emoji: '🚗', bg: '#fee2e2', color: '#dc2626' },
        'Evento':     { emoji: '💍', bg: '#fef3c7', color: '#f59e0b' },
        'Inversión':  { emoji: '📈', bg: '#ccfbf1', color: '#0d9488' }
    };

    // Chart.js necesita el valor del color calculado para pintar en canvas.
    function colorTema(nombre, respaldo) {
        return getComputedStyle(document.documentElement).getPropertyValue(nombre).trim() || respaldo;
    }

    function escaparHTML(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    async function cargarEstadisticas() {
        try {
            const res = await fetch('api/estadisticas.php', { credentials: 'same-origin' });
            const texto = await res.text();

            if (texto.includes('/aes.js') || texto.includes('toNumbers(')) {
                window.location.reload();
                return;
            }

            const datos = JSON.parse(texto);
            if (datos.status !== 'success') {
                console.error("Error API Estadísticas:", datos.mensaje);
                return;
            }

            datosGlobales = datos;
            renderizarKPIs(datos.kpis);
            renderizarGraficaBarras(datos.series[periodoActual]);
            renderizarCategorias(datos.categorias);
            renderizarMetas(datos.metas);
        } catch (err) {
            console.error("Error cargando estadísticas:", err);
        }
    }

    function renderizarKPIs(kpis) {
        document.getElementById('kpiIngresosTotales').textContent = '$' + Number(kpis.ingresos_totales).toLocaleString('es-CO', { maximumFractionDigits: 0 });
        document.getElementById('kpiGastosTotales').textContent   = '$' + Number(kpis.gastos_totales).toLocaleString('es-CO', { maximumFractionDigits: 0 });
        document.getElementById('kpiTotalAhorrado').textContent   = '$' + Number(kpis.total_ahorrado).toLocaleString('es-CO', { maximumFractionDigits: 0 });
        document.getElementById('kpiPromedioMensual').textContent = '$' + Number(kpis.promedio_mensual).toLocaleString('es-CO', { maximumFractionDigits: 0 });

        const badgeIng = document.getElementById('badgeVarIngresos');
        badgeIng.textContent = (kpis.var_ingresos >= 0 ? '+' : '') + kpis.var_ingresos + '%';
        badgeIng.className = 'est-badge-var ' + (kpis.var_ingresos >= 0 ? 'est-badge-pos' : 'est-badge-neg');

        const badgeGas = document.getElementById('badgeVarGastos');
        badgeGas.textContent = (kpis.var_gastos > 0 ? '+' : '') + kpis.var_gastos + '%';
        badgeGas.className = 'est-badge-var ' + (kpis.var_gastos <= 0 ? 'est-badge-pos' : 'est-badge-neg');
    }

    /**
     * Dibuja las series disponibles respetando los filtros visibles del usuario.
     * @param {Object} serie Etiquetas y montos mensuales de ingresos, gastos y ahorros.
     * @returns {void}
     */
    function renderizarGraficaBarras(serie) {
        const ctx = document.getElementById('graficaComparativa');
        if (!ctx || typeof Chart === 'undefined') return;

        if (chartBarras) chartBarras.destroy();

        chartBarras = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: serie.labels,
                datasets: [
                    {
                        label: 'Ingresos',
                        data: serie.ingresos,
                        hidden: !serieActiva(0),
                        backgroundColor: '#2e8b57',
                        borderRadius: 6,
                        barPercentage: 0.65,
                        categoryPercentage: 0.65
                    },
                    {
                        label: 'Gastos',
                        data: serie.gastos,
                        hidden: !serieActiva(1),
                        backgroundColor: '#ef4444',
                        borderRadius: 6,
                        barPercentage: 0.65,
                        categoryPercentage: 0.65
                    },
                    {
                        label: 'Ahorros',
                        data: serie.ahorros,
                        hidden: !serieActiva(2),
                        backgroundColor: '#1d4ed8',
                        borderRadius: 6,
                        barPercentage: 0.65,
                        categoryPercentage: 0.65
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (c) {
                                return c.dataset.label + ': $' + Number(c.raw || 0).toLocaleString('es-CO');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: colorTema('--texto-secundario', '#64748b'), font: { weight: '600', size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false, dash: [4, 4] },
                        grid: { color: colorTema('--fondo-tenue', '#f1f5f9') },
                        ticks: {
                            color: colorTema('--texto-secundario', '#64748b'),
                            font: { size: 11 },
                            callback: function (val) {
                                if (val >= 1000000) return '$' + (val / 1000000).toFixed(1) + 'M';
                                if (val >= 1000) return '$' + (val / 1000).toFixed(1) + 'k';
                                return '$' + val;
                            }
                        }
                    }
                }
            }
        });
    }

    function renderizarCategorias(categorias) {
        const contenedor = document.getElementById('contenedorCategoriasGasto');
        if (!contenedor) return;

        if (!categorias || categorias.length === 0) {
            contenedor.innerHTML = `<div style="text-align: center; padding: 50px 10px; color: #94a3b8; font-weight: 700;">Sin gastos registrados para analizar</div>`;
            return;
        }

        let filasHTML = '';
        categorias.forEach(cat => {
            filasHTML += `
                <div class="est-cat-fila">
                    <div class="est-cat-nombre">
                        <span class="dot-serie" style="background: ${cat.color};"></span>
                        <span>${escaparHTML(cat.nombre)}</span>
                    </div>
                    <div class="est-cat-track">
                        <div class="est-cat-fill" style="width: ${cat.pct}%; background: ${cat.color};"></div>
                    </div>
                    <div class="est-cat-pct">${cat.pct}%</div>
                </div>
            `;
        });

        contenedor.innerHTML = `
            <div class="est-donut-wrap">
                <canvas id="graficaCategorias"></canvas>
            </div>
            <div class="est-cat-lista">${filasHTML}</div>
        `;

        const ctxDona = document.getElementById('graficaCategorias');
        if (ctxDona && typeof Chart !== 'undefined') {
            if (chartDona) chartDona.destroy();
            chartDona = new Chart(ctxDona, {
                type: 'doughnut',
                data: {
                    labels: categorias.map(c => c.nombre),
                    datasets: [{
                        data: categorias.map(c => c.total),
                        backgroundColor: categorias.map(c => c.color),
                        borderWidth: 3,
                        borderColor: colorTema('--superficie', '#ffffff'),
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (c) {
                                    return c.label + ': $' + Number(c.raw || 0).toLocaleString('es-CO');
                                }
                            }
                        }
                    }
                }
            });
        }
    }

    function renderizarMetas(metas) {
        const contenedor = document.getElementById('contenedorMetasEstadisticas');
        if (!contenedor) return;

        if (!metas || metas.length === 0) {
            contenedor.innerHTML = `<div style="text-align: center; padding: 30px; color: #94a3b8; font-weight: 700;">Aún no tienes metas de ahorro registradas.</div>`;
            return;
        }

        let html = '<div class="est-metas-grid">';
        metas.forEach(m => {
            const est = estilosCategoria[m.categoria] || estilosCategoria['Vacaciones'];
            html += `
                <div class="est-meta-item">
                    <div class="est-meta-emoji" style="background: ${est.bg};">${est.emoji}</div>
                    <div class="est-meta-body">
                        <div class="est-meta-top">
                            <span style="color: var(--texto-principal, #0f172a);">${escaparHTML(m.nombre)}</span>
                            <span style="color: ${est.color};">${m.porcentaje}%</span>
                        </div>
                        <div class="est-meta-track">
                            <div class="est-meta-fill" style="width: ${m.porcentaje}%; background: ${est.color};"></div>
                        </div>
                        <div class="est-meta-sub">
                            <span>$${Number(m.actual).toLocaleString('es-CO')} / $${Number(m.objetivo).toLocaleString('es-CO')}</span>
                            <span>${escaparHTML(m.vencimiento)}</span>
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        contenedor.innerHTML = html;
    }

    // Cambiar período (3M / 6M / 1A)
    document.querySelectorAll('.btn-periodo-est').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!datosGlobales) return;
            document.querySelectorAll('.btn-periodo-est').forEach(b => b.classList.remove('activo'));
            this.classList.add('activo');
            periodoActual = this.getAttribute('data-periodo');
            const serie = datosGlobales.series[periodoActual];

            if (chartBarras && serie) {
                chartBarras.data.labels = serie.labels;
                chartBarras.data.datasets[0].data = serie.ingresos;
                chartBarras.data.datasets[1].data = serie.gastos;
                chartBarras.data.datasets[2].data = serie.ahorros;
                chartBarras.update();
            }
        });
    });

    // Exportar CSV
    const btnExportar = document.getElementById('btnExportarEstadisticas');
    if (btnExportar) {
        btnExportar.addEventListener('click', function () {
            if (!datosGlobales) return;
            const filasCSV = [];
            filasCSV.push(['REPORTE ESTADISTICAS FINANCIERAS - AHORRA+']);
            filasCSV.push(['Usuario', datosGlobales.usuario || 'Usuario']);
            filasCSV.push(['Fecha de exportacion', new Date().toLocaleDateString('es-CO')]);
            filasCSV.push([]);

            filasCSV.push(['RESUMEN GENERAL']);
            filasCSV.push(['Indicador', 'Valor']);
            filasCSV.push(['Ingresos totales (6M)', datosGlobales.kpis.ingresos_totales]);
            filasCSV.push(['Gastos totales (6M)', datosGlobales.kpis.gastos_totales]);
            filasCSV.push(['Total ahorrado', datosGlobales.kpis.total_ahorrado]);
            filasCSV.push(['Promedio mensual', datosGlobales.kpis.promedio_mensual]);
            filasCSV.push([]);

            filasCSV.push(['COMPARATIVO MENSUAL (' + periodoActual + ')']);
            filasCSV.push(['Mes', 'Ingresos', 'Gastos', 'Ahorros']);
            const serie = datosGlobales.series[periodoActual];
            serie.labels.forEach((mes, i) => {
                filasCSV.push([mes, serie.ingresos[i] || 0, serie.gastos[i] || 0, serie.ahorros[i] || 0]);
            });
            filasCSV.push([]);

            filasCSV.push(['PROGRESO DE METAS DE AHORRO']);
            filasCSV.push(['Meta', 'Categoria', 'Ahorrado', 'Objetivo', 'Avance (%)', 'Vencimiento']);
            datosGlobales.metas.forEach(m => {
                filasCSV.push([m.nombre, m.categoria, m.actual, m.objetivo, m.porcentaje + '%', m.vencimiento]);
            });

            const contenido = '\uFEFF' + filasCSV.map(fila =>
                fila.map(celda => `"${String(celda).replace(/"/g, '""')}"`).join(';')
            ).join('\n');

            const blob = new Blob([contenido], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const enlace = document.createElement('a');
            enlace.href = url;
            enlace.download = 'Estadisticas_AhorraPlus_' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(enlace);
            enlace.click();
            enlace.remove();
            URL.revokeObjectURL(url);
        });
    }

    cargarEstadisticas();
});
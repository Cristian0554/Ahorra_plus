// HU-02 y HU-03. Actualiza las gráficas y guarda ingresos o gastos desde el panel.
// js/dashboard.js
document.addEventListener("DOMContentLoaded", function () {
    let datosDashboard = null;
    let periodoActual = '6M';
    let tipoDonaActual = 'ingreso';
    let chartBarras = null;
    let chartDona = null;
    const serieActiva = configurarSeriesGrafico('.btn-toggle-serie', () => chartBarras, 'desactivado');

    // Chart.js necesita el valor del color calculado para pintar en canvas.
    function colorTema(nombre, respaldo) {
        return getComputedStyle(document.documentElement).getPropertyValue(nombre).trim() || respaldo;
    }

    function escaparHTML(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    /**
     * Lee el resumen del servidor para actualizar las tarjetas después de guardar un movimiento.
     * @returns {Promise<void>}
     */
    async function cargarDashboard() {
        try {
            const res = await fetch('api/dashboard.php', { credentials: 'same-origin' });
            const texto = await res.text();
            if (texto.includes('/aes.js') || texto.includes('toNumbers(')) {
                window.location.reload();
                return;
            }
            const data = JSON.parse(texto);
            if (data.status !== 'success') return;

            datosDashboard = data;

            // 1. Actualizar los 4 KPI
            document.getElementById('dashSaldoDisponible').textContent = '$' + Number(data.kpis.saldo_disponible).toLocaleString('es-CO', { minimumFractionDigits: 2 });
            document.getElementById('dashIngresosMes').textContent     = '$' + Number(data.kpis.ingresos_mes).toLocaleString('es-CO', { minimumFractionDigits: 2 });
            document.getElementById('dashGastosMes').textContent       = '$' + Number(data.kpis.gastos_mes).toLocaleString('es-CO', { minimumFractionDigits: 2 });
            document.getElementById('dashTotalAhorrado').textContent   = '$' + Number(data.kpis.total_ahorrado).toLocaleString('es-CO', { minimumFractionDigits: 2 });

            // 2. Gráfica de barras
            renderizarBarras(data.series[periodoActual]);

            // 3. Gráfica de dona (según pestaña activa: gastos o ingresos)
            actualizarVistaDona();

            // 4. Bloque Metas de ahorro
            renderizarMetasDash(data.metas);

            // 5. Bloque Últimos movimientos
            renderizarMovimientosDash(data.ultimos_movimientos);

            // 6. Poblar select de categorías
            const selectCat = document.getElementById('selectCategoriaMovDash');
            if (selectCat && data.catalogo_categorias && data.catalogo_categorias.length > 0) {
                selectCat.innerHTML = data.catalogo_categorias.map(c =>
                    `<option value="${c.ID_CATEGORIA}">${escaparHTML(c.NOMBRE)}</option>`
                ).join('');
            }
        } catch (err) {
            console.error("Error cargando dashboard:", err);
        }
    }

    function actualizarVistaDona() {
        if (!datosDashboard) return;
        const tituloDona = document.getElementById('tituloDonaDash');
        if (tipoDonaActual === 'ingreso') {
            if (tituloDona) tituloDona.textContent = 'Distribución de ingresos';
            renderizarDonaCategorias(datosDashboard.categorias_ingreso, 'Sin ingresos registrados');
        } else {
            if (tituloDona) tituloDona.textContent = 'Distribución de gastos';
            renderizarDonaCategorias(datosDashboard.categorias_gasto, 'Sin gastos registrados');
        }
    }

    function renderizarBarras(serie) {
        const ctx = document.getElementById('graficaIngresosGastos');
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
                        backgroundColor: '#15803d',
                        borderRadius: 6,
                        barPercentage: 0.6
                    },
                    {
                        label: 'Gastos',
                        data: serie.gastos,
                        hidden: !serieActiva(1),
                        backgroundColor: '#ef4444',
                        borderRadius: 6,
                        barPercentage: 0.6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: colorTema('--texto-secundario', '#666') } },
                    y: { beginAtZero: true, ticks: { color: colorTema('--texto-secundario', '#666') }, grid: { color: colorTema('--fondo-tenue', '#f1f5f9') } }
                }
            }
        });
    }

    function renderizarDonaCategorias(cats, mensajeVacio) {
        const leyenda = document.getElementById('leyendaCategoriasDash');
        const ctx = document.getElementById('graficaDistribucion');
        if (!leyenda || !ctx) return;

        if (!cats || cats.length === 0) {
            leyenda.innerHTML = `<span style="color:#94a3b8; font-weight:700;">${mensajeVacio}</span>`;
            if (chartDona) {
                chartDona.destroy();
                chartDona = null;
            }
            return;
        }

        leyenda.innerHTML = cats.map(c => `
            <div class="leyenda-item">
                <span><span class="punto-color" style="background:${c.color};"></span>${escaparHTML(c.nombre)}</span>
                <strong>${c.pct}%</strong>
            </div>
        `).join('');

        if (chartDona) chartDona.destroy();
        chartDona = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: cats.map(c => c.nombre),
                datasets: [{
                    data: cats.map(c => c.total),
                    backgroundColor: cats.map(c => c.color),
                    borderWidth: 2,
                    borderColor: colorTema('--superficie', '#ffffff')
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { display: false } }
            }
        });
    }

    function renderizarMetasDash(metas) {
        const box = document.getElementById('contenedorMetasDash');
        if (!box) return;
        if (!metas || metas.length === 0) {
            box.innerHTML = `<div class="mensaje-vacio-box"><span class="texto-sin-registro">Sin metas registradas</span></div>`;
            return;
        }

        box.innerHTML = metas.map(m => `
            <div class="meta-item">
                <div class="meta-info-line">
                    <span>${escaparHTML(m.nombre)}</span>
                    <span style="color:var(--texto-verde, #15803d);">${m.porcentaje}%</span>
                </div>
                <div class="progress-bar-bg">
                    <div class="progress-bar-fill" style="width:${m.porcentaje}%; background:#15803d;"></div>
                </div>
                <div class="meta-values">
                    <span>$${Number(m.actual).toLocaleString('es-CO')} ahorrados</span>
                    <span>Meta: $${Number(m.objetivo).toLocaleString('es-CO')}</span>
                </div>
            </div>
        `).join('');
    }

    function renderizarMovimientosDash(movs) {
        const box = document.getElementById('contenedorMovimientosDash');
        if (!box) return;
        if (!movs || movs.length === 0) {
            box.innerHTML = `<div class="mensaje-vacio-box"><span class="texto-sin-registro">Sin movimientos</span></div>`;
            return;
        }

        box.innerHTML = movs.map(mv => {
            const esIng = mv.tipo === 'ingreso';
            return `
                <div class="movimiento-item">
                    <div class="mov-left">
                        <div class="mov-icon" style="background:${esIng ? 'var(--fondo-verde, #dcfce7)' : 'var(--fondo-rojo, #fee2e2)'}; color:${esIng ? 'var(--texto-verde, #16a34a)' : 'var(--texto-rojo, #dc2626)'};">
                            <i data-lucide="${esIng ? 'arrow-up-right' : 'arrow-down-left'}" style="width:18px;"></i>
                        </div>
                        <div class="mov-desc">
                            <h5>${escaparHTML(mv.descripcion)}</h5>
                            <span>${escaparHTML(mv.fecha)}</span>
                        </div>
                    </div>
                    <div class="mov-monto ${esIng ? 'monto-ingreso' : 'monto-gasto'}">
                        ${esIng ? '+$' : '-$'}${Number(mv.monto).toLocaleString('es-CO')}
                    </div>
                </div>
            `;
        }).join('');
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    // Cambiar período 3M / 6M / 1A
    document.querySelectorAll('.btn-periodo-dash').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!datosDashboard) return;
            document.querySelectorAll('.btn-periodo-dash').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            periodoActual = this.getAttribute('data-periodo');
            renderizarBarras(datosDashboard.series[periodoActual]);
        });
    });

    // Cambiar dona entre Gastos e Ingresos
    document.querySelectorAll('.btn-tipo-dona').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.btn-tipo-dona').forEach(boton => {
                const activo = boton === this;
                boton.classList.toggle('active', activo);
                boton.setAttribute('aria-pressed', String(activo));
            });
            tipoDonaActual = this.getAttribute('data-dona');
            actualizarVistaDona();
        });
    });

    // ==========================================
    // ABRIR MODAL DINÁMICO: INGRESO (VERDE) O GASTO (ROJO)
    // ==========================================
    const modalMov       = document.getElementById('modalNuevoMovimientoDash');
    const headerModal    = document.getElementById('headerModalMovDash');
    const tituloModal    = document.getElementById('tituloModalMovDash');
    const subtituloModal = document.getElementById('subtituloModalMovDash');
    const inputTipo      = document.getElementById('inputTipoMovDash');
    const inputDesc      = document.getElementById('inputDescMovDash');
    const inputFecha     = document.getElementById('inputFechaMovDash');
    const btnSubmit      = document.getElementById('btnSubmitMovDash');

    function abrirModalMovimiento(tipo) {
        inputTipo.value = tipo;

        // Usa el día local del navegador para inicializar el calendario.
        const hoy = new Date();
        const fechaLocal = new Date(hoy.getTime() - hoy.getTimezoneOffset() * 60000);
        inputFecha.value = fechaLocal.toISOString().slice(0, 10);
        if (tipo === 'gasto') {
            headerModal.classList.add('modal-header-gasto');
            btnSubmit.classList.add('btn-submit-gasto');
            tituloModal.textContent    = 'Movimiento de Gasto 💸';
            subtituloModal.textContent = 'Registra una salida de dinero de tu cuenta';
            inputDesc.placeholder      = 'Ej: Mercado / Transporte';
            btnSubmit.textContent      = 'Guardar gasto';
        } else {
            headerModal.classList.remove('modal-header-gasto');
            btnSubmit.classList.remove('btn-submit-gasto');
            tituloModal.textContent    = 'Movimiento de Ingreso 💵';
            subtituloModal.textContent = 'Registra una entrada de dinero en tu cuenta';
            inputDesc.placeholder      = 'Ej: Pago de nómina / Venta';
            btnSubmit.textContent      = 'Guardar ingreso';
        }
        modalMov.style.display = 'flex';
    }

    document.getElementById('btnAbrirModalIngreso')?.addEventListener('click', () => abrirModalMovimiento('ingreso'));
    document.getElementById('btnAbrirModalGasto')?.addEventListener('click', () => abrirModalMovimiento('gasto'));

    document.getElementById('btnCerrarModalMovDash')?.addEventListener('click', () => {
        modalMov.style.display = 'none';
    });
    document.getElementById('btnCancelarModalMovDash')?.addEventListener('click', () => {
        modalMov.style.display = 'none';
    });

    const formMov = document.getElementById('formNuevoMovimientoDash');
    if (formMov) {
        formMov.addEventListener('submit', async function (e) {
            e.preventDefault();
            const tipoActual = inputTipo.value;
            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Guardando...';

            try {
                const formData = new FormData(formMov);
                const res = await fetch('api/movimientos.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-escritura"]').content },
                    credentials: 'same-origin',
                    body: formData
                });
                const texto = await res.text();
                if (texto.includes('/aes.js') || texto.includes('toNumbers(')) {
                    window.location.reload();
                    return;
                }

                let data;
                try {
                    data = JSON.parse(texto);
                } catch (parseErr) {
                    await avisos.mostrar('El servidor devolvió una respuesta inesperada (HTTP ' + res.status + ').', 'No se pudo guardar');
                    return;
                }

                if (data.status === 'success') {
                    modalMov.style.display = 'none';
                    formMov.reset();
                    await cargarDashboard();
                } else {
                    await avisos.mostrar(data.mensaje, 'No se pudo completar la acción');
                }
            } catch (err) {
                await avisos.mostrar('Fallo de red: ' + err.message);
            } finally {
                btnSubmit.disabled = false;
                btnSubmit.textContent = (tipoActual === 'gasto') ? 'Guardar gasto' : 'Guardar ingreso';
            }
        });
    }

    cargarDashboard();
});
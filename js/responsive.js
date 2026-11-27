// HU-02 a HU-07. Mantiene disponible la navegación en pantallas pequeñas.
// js/responsive.js — Botón de 3 rayas para desplegar/ocultar barra lateral en móvil
document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.querySelector(".sidebar");
    if (!sidebar) return;

    // 1. Crear el botón flotante de 3 rayas (☰)
    const btnMenu = document.createElement("button");
    btnMenu.type = "button";
    btnMenu.className = "btn-hamburguesa-movil";
    btnMenu.setAttribute("aria-label", "Abrir menú");
    const iconoAbrir = `
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
    `;
    const iconoCerrar = `
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
    `;
    btnMenu.innerHTML = iconoAbrir;

    // 2. Crear fondo oscuro al abrir el menú
    const overlay = document.createElement("div");
    overlay.className = "overlay-sidebar-movil";

    document.body.appendChild(btnMenu);
    document.body.appendChild(overlay);

    function alternarMenu() {
        const abierto = sidebar.classList.toggle("abierta");
        overlay.classList.toggle("activo", abierto);

        btnMenu.innerHTML = abierto ? iconoCerrar : iconoAbrir;
    }

    btnMenu.addEventListener("click", alternarMenu);
    overlay.addEventListener("click", alternarMenu);
});
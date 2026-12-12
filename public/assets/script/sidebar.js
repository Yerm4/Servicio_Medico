// Menú móvil
document.addEventListener("DOMContentLoaded", () => {
    const toggle = document.querySelector("[data-menu-toggle]");
    const menu = document.getElementById("side-menu-principal");
    if (!toggle || !menu) return;

    const cerrarMenu = () => {
        menu.classList.remove("side-menu--open");
        toggle.setAttribute("aria-expanded", "false");
        toggle.setAttribute("aria-label", "Abrir menú");
    };

    toggle.addEventListener("click", () => {
        const abierto = menu.classList.toggle("side-menu--open");
        toggle.setAttribute("aria-expanded", String(abierto));
        toggle.setAttribute("aria-label", abierto ? "Cerrar menú" : "Abrir menú");
    });

    document.addEventListener("click", (evento) => {
        if (menu.classList.contains("side-menu--open") && !menu.contains(evento.target) && !toggle.contains(evento.target)) {
            cerrarMenu();
        }
    });

    document.addEventListener("keydown", (evento) => {
        if (evento.key === "Escape") cerrarMenu();
    });

    menu.addEventListener("click", (evento) => {
        if (evento.target.closest("a")) cerrarMenu();
    });
});

document.addEventListener("DOMContentLoaded", () => {
    const configRoot = document.getElementById("seccion-configuracion");
    if (!configRoot) return;

    const pageTitle = document.getElementById("configuracion-titulo");
    const pageIntro = document.getElementById("configuracion-descripcion");

    const sections = [
        ["general", "sub-tab-general", "sub-content-general"],
        ["roles", "sub-tab-roles", "sub-content-roles"],
        ["condiciones", "sub-tab-condiciones", "sub-content-condiciones"],
        ["nucleos", "sub-tab-nucleos", "sub-content-nucleos"],
        ["pnf", "sub-tab-pnf", "sub-content-pnf"],
        ["ofertas", "sub-tab-ofertas", "sub-content-oferta"]
    ].map(([name, tabId, contentId]) => ({
        name,
        tab: document.getElementById(tabId),
        content: document.getElementById(contentId)
    })).filter(section => section.tab && section.content);

    const activateSection = (activeSection, updateUrl = true) => {
        sections.forEach(section => {
            const active = section === activeSection;
            section.content.hidden = !active;
            section.tab.classList.toggle("side-menu__link--active", active);
            if (active) {
                section.tab.setAttribute("aria-current", "location");
                const heading = section.content.querySelector(".section-heading-src");
                const description = section.content.querySelector(".section-description-src");
                if (pageTitle && heading) pageTitle.textContent = heading.textContent.trim();
                if (pageIntro && description) {
                    pageIntro.textContent = description.textContent.trim();
                    const cabecera = section.content.querySelector(".cabecera-tabla-global");
                    if (cabecera) {
                        cabecera.prepend(pageIntro);
                    } else {
                        const pageHead = document.querySelector(".page-head");
                        if (pageHead) {
                            pageHead.appendChild(pageIntro);
                        } else if (configRoot.parentNode) {
                            configRoot.parentNode.insertBefore(pageIntro, configRoot);
                        }
                    }
                }
            } else {
                section.tab.removeAttribute("aria-current");
            }
        });

        if (updateUrl) {
            window.history.replaceState(null, "", `#${activeSection.name}`);
        }
    };

    sections.forEach(section => {
        section.tab.addEventListener("click", event => {
            event.preventDefault();
            activateSection(section);
        });
    });

    const requestedSection = window.location.hash.slice(1);
    const initialSection = sections.find(section => section.name === requestedSection) || sections[0];
    if (initialSection) activateSection(initialSection, false);
});

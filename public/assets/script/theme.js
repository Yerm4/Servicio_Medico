const themeToggle = document.querySelector("[data-theme-toggle]");

themeToggle?.addEventListener("click", () => {
    const root = document.documentElement;
    const theme = root.dataset.theme === "dark" ? "light" : "dark";
    const secure = window.location.protocol === "https:" ? "; Secure" : "";

    root.dataset.theme = theme;
    themeToggle.setAttribute("aria-pressed", String(theme === "dark"));
    themeToggle.setAttribute(
        "aria-label",
        theme === "dark" ? "Activar modo claro" : "Activar modo oscuro"
    );
    document.cookie = `app_theme=${theme}; Max-Age=31536000; Path=/; SameSite=Lax${secure}`;
});

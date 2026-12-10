// JavaScript umum KuroneStore. Semua elemen dicek terlebih dahulu karena tiap halaman berbeda.
document.addEventListener("DOMContentLoaded", () => {
    const menuToggle = document.querySelector(".menu-toggle");
    const navLinks = document.querySelector(".nav-links");
    const menuOverlay = document.querySelector(".menu-overlay");

    const closeMenu = () => {
        navLinks?.classList.remove("active");
        menuOverlay?.classList.remove("active");
        if (menuToggle) {
            menuToggle.textContent = "☰";
            menuToggle.setAttribute("aria-expanded", "false");
            menuToggle.setAttribute("aria-label", "Buka menu");
        }
    };

    menuToggle?.addEventListener("click", () => {
        const isOpen = navLinks?.classList.toggle("active") ?? false;
        menuOverlay?.classList.toggle("active", isOpen);
        menuToggle.textContent = isOpen ? "✕" : "☰";
        menuToggle.setAttribute("aria-expanded", String(isOpen));
        menuToggle.setAttribute("aria-label", isOpen ? "Tutup menu" : "Buka menu");
    });

    menuOverlay?.addEventListener("click", closeMenu);
    navLinks?.querySelectorAll("a").forEach(link => link.addEventListener("click", closeMenu));

    window.addEventListener("resize", () => {
        if (window.innerWidth > 768 && navLinks?.classList.contains("active")) {
            closeMenu();
        }
    });

    // ===== Pop up Masuk / Daftar =====
    const authModal = document.querySelector("#authModal");
    if (authModal) {
        const tabs = authModal.querySelectorAll("[data-auth-tab]");
        const panels = authModal.querySelectorAll("[data-auth-panel]");

        const showTab = (name) => {
            tabs.forEach(t => {
                if (t.classList.contains("auth-tab")) t.classList.toggle("active", t.dataset.authTab === name);
            });
            panels.forEach(p => p.classList.toggle("active", p.dataset.authPanel === name));
        };

        const openAuth = (name = "login", redirect = "") => {
            authModal.querySelectorAll("input[name=redirect_to]").forEach(input => {
                input.value = redirect || input.dataset.default || input.value;
            });
            showTab(name);
            authModal.classList.add("open");
            authModal.setAttribute("aria-hidden", "false");
            document.body.classList.add("auth-open");
            authModal.querySelector(`[data-auth-panel="${name}"] input:not([type=hidden])`)?.focus();
        };

        const closeAuth = () => {
            authModal.classList.remove("open");
            authModal.setAttribute("aria-hidden", "true");
            document.body.classList.remove("auth-open");
            const url = new URL(window.location.href);
            if (url.searchParams.has("auth")) {
                url.searchParams.delete("auth");
                window.history.replaceState({}, "", url.pathname + url.search + url.hash);
            }
        };

        document.querySelectorAll("[data-auth-open]").forEach(btn => {
            btn.addEventListener("click", (e) => {
                e.preventDefault();
                closeMenu();
                openAuth(btn.dataset.authOpen, btn.dataset.redirect || "");
            });
        });
        authModal.querySelectorAll("[data-auth-close]").forEach(el => el.addEventListener("click", closeAuth));
        authModal.querySelectorAll("a[data-auth-tab], button.auth-tab").forEach(el => {
            el.addEventListener("click", (e) => { e.preventDefault(); showTab(el.dataset.authTab); });
        });

        authModal.querySelectorAll(".auth-eye").forEach(icon => {
            const toggle = () => {
                const input = icon.parentElement.querySelector("input");
                const hidden = input.type === "password";
                input.type = hidden ? "text" : "password";
                icon.classList.toggle("fa-eye", !hidden);
                icon.classList.toggle("fa-eye-slash", hidden);
            };
            icon.addEventListener("click", toggle);
            icon.addEventListener("keydown", (e) => { if (e.key === "Enter" || e.key === " ") { e.preventDefault(); toggle(); } });
        });

        const autoOpen = authModal.dataset.autoOpen;
        if (autoOpen) openAuth(autoOpen);

        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape") {
                if (authModal.classList.contains("open")) closeAuth();
                if (navLinks?.classList.contains("active")) closeMenu();
            }
        });
    } else {
        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && navLinks?.classList.contains("active")) closeMenu();
        });
    }

    // ===== Notifikasi (toast): hilang otomatis dan bisa ditutup =====
    const toast = document.querySelector(".flash-toast");
    if (toast) {
        const hideToast = () => toast.classList.add("hide");
        toast.querySelector(".flash-close")?.addEventListener("click", hideToast);
        window.setTimeout(hideToast, 6000);
    }
});

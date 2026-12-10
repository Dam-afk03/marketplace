document.addEventListener("DOMContentLoaded", () => {
    // Pencarian cepat di halaman beranda.
    const searchButton = document.getElementById("searchButton");
    const searchInput = document.getElementById("searchGame");

    const runHomeSearch = () => {
        if (!searchInput) return;
        const raw = searchInput.value.trim();
        const keyword = raw.toLowerCase();

        if (!keyword) {
            window.location.href = "/accounts";
        } else if (keyword === "ff" || keyword.includes("free")) {
            window.location.href = "/ff";
        } else if (keyword === "ml" || keyword.includes("mobile") || keyword.includes("legend")) {
            window.location.href = "/ml";
        } else {
            window.location.href = "/accounts?q=" + encodeURIComponent(raw);
        }
    };

    if (searchButton && searchInput) {
        searchButton.addEventListener("click", runHomeSearch);
        searchInput.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                runHomeSearch();
            }
        });
    }

    // Inisialisasi Swiper hanya jika library dan slider tersedia.
    const sliderElement = document.querySelector(".heroSwiper");
    if (sliderElement && typeof Swiper !== "undefined") {
        new Swiper(sliderElement, {
            loop: true,
            autoplay: {
                delay: 3000,
                disableOnInteraction: false,
            },
            grabCursor: true,
        });
    }
});

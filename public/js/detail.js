// Galeri detail akun: klik thumbnail untuk mengganti foto utama.
document.addEventListener("DOMContentLoaded", () => {
    const mainImage = document.getElementById("detailImage");
    const thumbs = document.querySelectorAll(".thumbnail-list .thumb");
    if (!mainImage || !thumbs.length) return;

    thumbs.forEach(thumb => {
        thumb.addEventListener("click", () => {
            mainImage.src = thumb.dataset.full || thumb.src;
            thumbs.forEach(t => t.classList.remove("active"));
            thumb.classList.add("active");
        });
    });
});

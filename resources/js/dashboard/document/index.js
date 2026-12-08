(function () {
    if (!document.querySelector(".history-row, #searchInput")) return;
    if (window.__KOBIK_DOC_FLASH_SUCCESS__) {
        Swal.fire({
            icon: "success",
            title: "Berhasil Disimpan",
            text: window.__KOBIK_DOC_FLASH_SUCCESS__,
            confirmButtonColor: "#2563eb",
            confirmButtonText: "Oke",
            timer: 4000,
            timerProgressBar: true,
        });
    }
    if (window.__KOBIK_DOC_FLASH_DELETE__) {
        Swal.fire({
            icon: "success",
            title: "Berhasil Dihapus",
            text: window.__KOBIK_DOC_FLASH_DELETE__,
            confirmButtonColor: "#2563eb",
            confirmButtonText: "Oke",
            timer: 3000,
            timerProgressBar: true,
        });
    }

    function animateRows() {
        var rows = document.querySelectorAll(".history-row");
        rows.forEach(function (row, i) {
            row.style.animationDelay = i * 0.06 + "s";
            row.classList.add("row-animate");
        });
    }

    if (
        window.__KOBIK_DOC_FLASH_SUCCESS__ ||
        window.__KOBIK_DOC_FLASH_DELETE__
    ) {
        setTimeout(animateRows, 400);
    } else {
        animateRows();
    }
    var searchInput = document.getElementById("searchInput");
    if (searchInput) {
        searchInput.addEventListener("input", function () {
            var q = this.value.toLowerCase();
            document.querySelectorAll(".history-row").forEach(function (row) {
                var text = row.textContent.toLowerCase();
                row.style.display = text.includes(q) ? "" : "none";
            });
        });
    }
})();

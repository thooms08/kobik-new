(function () {
    if (!document.getElementById("searchInput")) return;

    // --- Flash messages ---
    if (window.__RECAP_FLASH_SUCCESS__) {
        Swal.fire({
            icon: "success",
            title: "Berhasil Disimpan",
            text: window.__RECAP_FLASH_SUCCESS__,
            confirmButtonColor: "#2563eb",
            confirmButtonText: "Oke",
            timer: 4000,
            timerProgressBar: true,
        });
    }
    if (window.__RECAP_FLASH_DELETE__) {
        Swal.fire({
            icon: "success",
            title: "Berhasil Dihapus",
            text: window.__RECAP_FLASH_DELETE__,
            confirmButtonColor: "#2563eb",
            confirmButtonText: "Oke",
            timer: 3000,
            timerProgressBar: true,
        });
    }

    // --- Row animation ---
    function animateRows() {
        var rows = document.querySelectorAll(".history-row");
        rows.forEach(function (row, i) {
            row.style.animationDelay = i * 0.05 + "s";
            row.classList.add("row-animate");
        });
    }

    if (window.__RECAP_FLASH_SUCCESS__ || window.__RECAP_FLASH_DELETE__) {
        setTimeout(animateRows, 400);
    } else {
        animateRows();
    }

    // --- Lihat semua ---
    var btnLihatSemua = document.getElementById("btnLihatSemua");
    if (btnLihatSemua) {
        btnLihatSemua.addEventListener("click", function () {
            document.querySelectorAll(".history-row-hidden").forEach(function (row) {
                row.classList.remove("history-row-hidden");
                row.style.display = "";
            });
            btnLihatSemua.style.display = "none";
            animateRows();
        });
    }

    // --- AJAX Search ---
    var searchInput  = document.getElementById("searchInput");
    var searchIcon   = document.getElementById("searchIcon");
    var searchSpinner = document.getElementById("searchSpinner");
    var tableWrapper = document.getElementById("reportTableWrapper");
    var searchUrl    = window.__RECAP_SEARCH_URL__;
    var debounceTimer = null;
    var lastQuery    = "";

    function showSpinner() {
        if (searchIcon)   searchIcon.classList.add("d-none");
        if (searchSpinner) searchSpinner.classList.remove("d-none");
    }

    function hideSpinner() {
        if (searchSpinner) searchSpinner.classList.add("d-none");
        if (searchIcon)   searchIcon.classList.remove("d-none");
    }

    searchInput.addEventListener("input", function () {
        var query = this.value.trim();

        // Debounce 350ms
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            if (query === lastQuery) return;
            lastQuery = query;

            // Jika kosong, kembalikan semua baris yang ada tanpa request
            if (query === "") {
                document.querySelectorAll(".history-row").forEach(function (row) {
                    row.style.display = "";
                });
                var noResult = document.getElementById("searchNoResult");
                if (noResult) noResult.remove();
                if (btnLihatSemua) btnLihatSemua.style.display = "";
                hideSpinner();
                return;
            }

            showSpinner();

            var params = new URLSearchParams({ q: query });
            fetch(searchUrl + "?" + params.toString(), {
                headers: {
                    "X-Requested-With": "XMLHttpRequest",
                    "Accept": "text/html",
                },
            })
                .then(function (res) {
                    if (!res.ok) throw new Error("Response not OK");
                    return res.text();
                })
                .then(function (html) {
                    hideSpinner();
                    tableWrapper.innerHTML = html;
                    // Re-animate baris hasil pencarian
                    document.querySelectorAll(".history-row").forEach(function (row, i) {
                        row.style.animationDelay = i * 0.05 + "s";
                        row.classList.add("row-animate");
                    });
                    // Re-bind hapus setelah HTML diganti
                    bindHapusButtons();
                    // Sembunyikan btnLihatSemua saat pencarian aktif
                    var newBtn = document.getElementById("btnLihatSemua");
                    if (newBtn) newBtn.style.display = "none";
                })
                .catch(function () {
                    hideSpinner();
                });
        }, 350);
    });

    // --- Konfirmasi Hapus (bisa di-rebind setelah AJAX) ---
    function bindHapusButtons() {
        document.querySelectorAll(".btn-konfirmasi-hapus").forEach(function (btn) {
            // Hindari double binding
            btn.replaceWith(btn.cloneNode(true));
        });
        document.querySelectorAll(".btn-konfirmasi-hapus").forEach(function (btn) {
            btn.addEventListener("click", function () {
                var formId = this.dataset.formId;
                var label  = this.dataset.label || "laporan ini";
                Swal.fire({
                    title: "Hapus Laporan?",
                    html: 'Laporan <strong>"' + label + '"</strong> akan dihapus permanen.',
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#dc2626",
                    cancelButtonColor: "#6b7280",
                    confirmButtonText: "Ya, Hapus",
                    cancelButtonText: "Batal",
                    reverseButtons: true,
                }).then(function (result) {
                    if (result.isConfirmed) {
                        var form = document.getElementById(formId);
                        if (form) form.submit();
                    }
                });
            });
        });
    }

    bindHapusButtons();
})();

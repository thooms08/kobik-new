(function () {
    "use strict";
    if (!document.getElementById("listContainer")) return;
    const urlList = window.__KOBIK_TRACK_LIST_URL__ || "/";
    function buildParams() {
        const from = document.getElementById("filterFrom").value;
        const to = document.getElementById("filterTo").value;
        const type = document.getElementById("filterType").value;
        const action = document.getElementById("filterAction").value;
        const p = new URLSearchParams();
        if (from) p.set("from", from);
        if (to) p.set("to", to);
        if (type !== "all") p.set("type", type);
        if (action !== "all") p.set("action", action);
        return p;
    }

    function updateInfoLabel() {
        const from = document.getElementById("filterFrom").value;
        const to = document.getElementById("filterTo").value;
        const info = document.getElementById("infoFilter");
        if (from || to) {
            const f = from
                ? new Date(from).toLocaleDateString("id-ID", {
                    day: "2-digit",
                    month: "short",
                    year: "numeric",
                })
                : "—";
            const t = to
                ? new Date(to).toLocaleDateString("id-ID", {
                    day: "2-digit",
                    month: "short",
                    year: "numeric",
                })
                : "—";
            info.textContent = f + " s/d " + t;
        } else {
            info.textContent = "Semua waktu";
        }
    }

    function loadList(page) {
        const container = document.getElementById("listContainer");
        container.innerHTML =
            '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Memuat...</span></div></div>';

        const params = buildParams();
        if (page && page > 1) params.set("page", page);

        fetch(`${urlList}?${params}`, {
            headers: { "X-Requested-With": "XMLHttpRequest" },
        })
            .then((r) => r.text())
            .then((html) => {
                container.innerHTML = html;
                updateInfoLabel();
                bindPagination();
            })
            .catch(() => {
                container.innerHTML =
                    '<div class="alert alert-danger m-3">Gagal memuat data. Coba muat ulang halaman.</div>';
            });
    }

    function bindPagination() {
        container.querySelectorAll("[data-page]").forEach(function (link) {
            link.addEventListener("click", function (e) {
                e.preventDefault();
                loadList(this.dataset.page);
            });
        });
    }
    const container = document.getElementById("listContainer");

    document.getElementById("btnApply").addEventListener("click", function () {
        loadList(1);
    });

    document.getElementById("btnReset").addEventListener("click", function () {
        document.getElementById("filterFrom").value = "";
        document.getElementById("filterTo").value = "";
        document.getElementById("filterType").value = "all";
        document.getElementById("filterAction").value = "all";
        loadList(1);
    });
    ["filterFrom", "filterTo"].forEach(function (id) {
        document.getElementById(id).addEventListener("keydown", function (e) {
            if (e.key === "Enter") loadList(1);
        });
    });
    loadList(1);
})();

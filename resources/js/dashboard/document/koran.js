(function () {
    "use strict";
    if (!document.getElementById("formKoran")) return;
    var SHEET_H = 791;
    var PAD_TOP = 13;
    var PAD_BOT = 56;
    var CONTENT_H = SHEET_H - PAD_TOP - PAD_BOT;

    function esc(s) {
        return String(s)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;");
    }

    function updateMeasure() {
        var tbody = document.getElementById("prevKoranTable");
        if (!tbody) return;
        tbody.innerHTML = "";
        document.querySelectorAll(".baris-item").forEach(function (card, i) {
            var media = (
                card.querySelector(".baris-media")?.value || ""
            ).trim();
            var news = (card.querySelector(".baris-news")?.value || "").trim();
            var allPreviews = Array.from(
                card.querySelectorAll(".img-preview-wrap.show img"),
            )
                .map(function (img) {
                    return img.src;
                })
                .filter(function (src) {
                    return src && !src.endsWith("/");
                });
            var imgHtml = allPreviews.length
                ? allPreviews
                    .map(function (src) {
                        return (
                            '<img src="' +
                            src +
                            '" style="max-width:82px;width:100%;height:auto;display:block;margin:0 auto 4px;border-radius:2px;">'
                        );
                    })
                    .join("")
                : '<span class="ph">-</span>';
            var tr = document.createElement("tr");
            tr.innerHTML =
                '<td class="col-no">' +
                (i + 1) +
                "</td>" +
                '<td class="col-media">' +
                (media ? esc(media) : '<span class="ph">-</span>') +
                "</td>" +
                '<td class="col-img">' +
                imgHtml +
                "</td>" +
                '<td class="col-news">' +
                (news ? esc(news) : '<span class="ph">-</span>') +
                "</td>";
            tbody.appendChild(tr);
        });
    }

    function getPageOffsets() {
        var measure = document.getElementById("paperMeasure");
        if (!measure) return [0];
        var totalH = measure.scrollHeight;
        if (totalH <= CONTENT_H) return [0];
        var selectors = "tr, p, .tbl-title, .tbl-subtitle";
        var breakElems = measure.querySelectorAll(selectors);
        var measureRect = measure.getBoundingClientRect();
        var offsets = [0],
            currentY = 0;
        while (currentY + CONTENT_H < totalH - 5) {
            var targetY = currentY + CONTENT_H,
                breakY = targetY;
            for (var i = 0; i < breakElems.length; i++) {
                var el = breakElems[i];
                var rect = el.getBoundingClientRect();
                var elTop = rect.top - measureRect.top;
                var elBot = rect.bottom - measureRect.top;
                if (
                    elTop > currentY + 10 &&
                    elTop < targetY &&
                    elBot > targetY
                ) {
                    breakY = elTop;
                    break;
                }
            }
            if (breakY <= currentY) breakY = targetY;
            offsets.push(breakY);
            currentY = breakY;
        }
        return offsets;
    }

    function renderPages() {
        updateMeasure();
        var measure = document.getElementById("paperMeasure");
        var container = document.getElementById("previewPages");
        if (!measure || !container) return;
        void measure.offsetHeight;
        var offsets = getPageOffsets();
        var numPages = offsets.length;
        container.innerHTML = "";
        for (var p = 0; p < numPages; p++) {
            var label = document.createElement("div");
            label.className = "preview-page-label";
            label.textContent = "Halaman " + (p + 1) + " dari " + numPages;
            container.appendChild(label);
            var sheet = document.createElement("div");
            sheet.className = "preview-sheet";
            sheet.style.height = SHEET_H + "px";
            var viewport = document.createElement("div");
            viewport.className = "preview-sheet-viewport";
            var pageH =
                p < numPages - 1 ? offsets[p + 1] - offsets[p] : CONTENT_H;
            viewport.style.height = pageH + "px";
            var inner = measure.cloneNode(true);
            inner.removeAttribute("id");
            inner.querySelectorAll("[id]").forEach(function (e) {
                e.removeAttribute("id");
            });
            inner.className = "preview-sheet-content";
            inner.style.cssText =
                "position:absolute;top:" +
                -offsets[p] +
                "px;left:0;width:100%;pointer-events:none;";
            viewport.appendChild(inner);
            sheet.appendChild(viewport);
            container.appendChild(sheet);
        }
    }
    var renderTimer;
    function scheduleRender() {
        clearTimeout(renderTimer);
        renderTimer = setTimeout(renderPages, 150);
    }

    function renumberBaris() {
        var items = document.querySelectorAll(".baris-item");
        items.forEach(function (card, i) {
            card.querySelector(".fw-bold.text-dark").textContent =
                "Baris ke-" + (i + 1);
            card.querySelector(".btn-remove-baris").classList.toggle(
                "d-none",
                items.length <= 1,
            );
            card.querySelector(".baris-media").name =
                "rows[" + i + "][media_name]";
            card.querySelectorAll(".baris-image").forEach(function (inp) {
                inp.name = "rows[" + i + "][images][]";
            });
            card.querySelector(".baris-news").name = "rows[" + i + "][news]";
        });
    }

    function bindImageItem(imageItem, card) {
        var imgInput = imageItem.querySelector(".baris-image");
        var previewWrap = imageItem.querySelector(".img-preview-wrap");
        var previewImg = imageItem.querySelector(".img-preview-wrap img");
        var btnRemove = imageItem.querySelector(".btn-remove-preview");
        if (imgInput) {
            imgInput.addEventListener("change", function () {
                var file = imgInput.files[0];
                if (!file) {
                    previewWrap.classList.remove("show");
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    Swal.fire({
                        icon: "warning",
                        title: "File terlalu besar",
                        text: "Ukuran gambar maksimal 2 MB.",
                    });
                    imgInput.value = "";
                    previewWrap.classList.remove("show");
                    return;
                }
                var reader = new FileReader();
                reader.onload = function (e) {
                    previewImg.src = e.target.result;
                    previewWrap.classList.add("show");
                    scheduleRender();
                };
                reader.readAsDataURL(file);
            });
        }
        if (btnRemove) {
            btnRemove.addEventListener("click", function () {
                var cont = card.querySelector(".images-container");
                var allItems = cont.querySelectorAll(".image-item");
                if (allItems.length > 1) {
                    imageItem.remove();
                } else {
                    if (imgInput) imgInput.value = "";
                    if (previewImg) previewImg.src = "";
                    previewWrap.classList.remove("show");
                    var hiddenInput =
                        imageItem.querySelector("input[type=hidden]");
                    if (hiddenInput) hiddenInput.remove();
                }
                renumberBaris();
                scheduleRender();
            });
        }
    }

    function bindBarisEvents(card) {
        card.querySelector(".btn-remove-baris").addEventListener(
            "click",
            function () {
                card.remove();
                renumberBaris();
                scheduleRender();
            },
        );
        card.querySelectorAll(".image-item").forEach(function (item) {
            bindImageItem(item, card);
        });
        var btnTambahGambar = card.querySelector(".btn-tambah-gambar");
        if (btnTambahGambar) {
            btnTambahGambar.addEventListener("click", function () {
                var cont = card.querySelector(".images-container");
                var rowIdx = Array.from(
                    document.querySelectorAll(".baris-item"),
                ).indexOf(card);
                var newItem = document.createElement("div");
                newItem.className = "image-item";
                newItem.innerHTML =
                    '<div class="border rounded p-1 bg-light">' +
                    '<input type="file" class="form-control baris-image border-0 shadow-none bg-transparent"' +
                    ' name="rows[' +
                    rowIdx +
                    '][images][]" accept="image/jpeg,image/png,image/webp">' +
                    "</div>" +
                    '<div class="img-preview-wrap">' +
                    '<button type="button" class="btn btn-danger btn-sm btn-remove-preview shadow"><i class="fa-solid fa-xmark"></i></button>' +
                    '<img src="" alt="Preview">' +
                    "</div>";
                cont.appendChild(newItem);
                bindImageItem(newItem, card);
                renumberBaris();
            });
        }
        card.querySelectorAll(".baris-media,.baris-news").forEach(
            function (el) {
                el.addEventListener("input", scheduleRender);
            },
        );
    }

    document.querySelectorAll(".baris-item").forEach(bindBarisEvents);

    document
        .getElementById("btnTambahBaris")
        .addEventListener("click", function () {
            var c = document.getElementById("barisContainer");
            var idx = c.querySelectorAll(".baris-item").length;
            var div = document.createElement("div");
            div.className = "item-card baris-item";
            div.innerHTML =
                '<div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">' +
                '<span class="fw-bold text-dark" style="font-size:.95rem;">Baris ke-' +
                (idx + 1) +
                "</span>" +
                '<button type="button" class="btn btn-sm btn-outline-danger border-0 btn-remove-baris"><i class="fa-solid fa-xmark fs-6"></i></button>' +
                "</div>" +
                '<div class="mb-3">' +
                '<label class="form-label fw-semibold text-dark" style="font-size:.85rem;">Nama Media <span class="text-danger">*</span></label>' +
                '<input type="text" class="form-control baris-media" name="rows[' +
                idx +
                '][media_name]" placeholder="Contoh: Radar Karawang">' +
                "</div>" +
                '<div class="mb-3">' +
                '<label class="form-label fw-semibold text-dark" style="font-size:.85rem;">Gambar <span class="text-secondary fw-normal">(maks. 2 MB per file, JPG/PNG/WEBP)</span></label>' +
                '<div class="images-container">' +
                '<div class="image-item">' +
                '<div class="border rounded p-1 bg-light">' +
                '<input type="file" class="form-control baris-image border-0 shadow-none bg-transparent" name="rows[' +
                idx +
                '][images][]" accept="image/jpeg,image/png,image/webp">' +
                "</div>" +
                '<div class="img-preview-wrap">' +
                '<button type="button" class="btn btn-danger btn-sm btn-remove-preview shadow"><i class="fa-solid fa-xmark"></i></button>' +
                '<img src="" alt="Preview">' +
                "</div>" +
                "</div>" +
                "</div>" +
                '<button type="button" class="btn-tambah-gambar mt-2"><i class="fa-solid fa-plus me-1"></i> Tambah Gambar</button>' +
                "</div>" +
                '<div class="mb-0">' +
                '<label class="form-label fw-semibold text-dark" style="font-size:.85rem;">Inti Berita <span class="text-danger">*</span></label>' +
                '<textarea class="form-control baris-news" name="rows[' +
                idx +
                '][news]" rows="4" placeholder="Tulis inti/ringkasan berita dari koran..."></textarea>' +
                "</div>";
            c.appendChild(div);
            bindBarisEvents(div);
            renumberBaris();
            scheduleRender();
        });

    var modalEl = document.getElementById("modalSimpan");
    var bsModal = new bootstrap.Modal(modalEl);
    var form = document.getElementById("formKoran");
    var indexUrl = window.__KOBIK_INDEX_URL__ || "/";

    document
        .getElementById("btnOpenModal")
        .addEventListener("click", function () {
            bsModal.show();
        });

    function submitViaAjax(action) {
        document.getElementById("formAction").value = action;
        bsModal.hide();
        var formData = new FormData(form);
        var btnSimpan = document.getElementById("btnSimpanSaja");
        var btnCetak = document.getElementById("btnCetakSurat");
        var btnOpen = document.getElementById("btnOpenModal");
        btnSimpan.disabled = true;
        btnCetak.disabled = true;
        btnOpen.disabled = true;
        fetch(form.action, {
            method: "POST",
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
            body: formData,
        })
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                if (!data.success) {
                    var msg = data.message || "Terjadi kesalahan.";
                    if (data.errors)
                        msg = Object.values(data.errors).flat().join("\n");
                    Swal.fire({ icon: "error", title: "Gagal", text: msg });
                    btnSimpan.disabled = false;
                    btnCetak.disabled = false;
                    btnOpen.disabled = false;
                    return;
                }
                window.__formSubmitting = true;
                Swal.fire({
                    icon: "success",
                    title: "Berhasil!",
                    text: data.message,
                    timer: 1800,
                    timerProgressBar: true,
                    showConfirmButton: false,
                }).then(function () {
                    if (action === "print" && data.download_url)
                        window.open(data.download_url, "_blank");
                    window.location.href = data.edit_url || indexUrl;
                });
            })
            .catch(function () {
                Swal.fire({
                    icon: "error",
                    title: "Gagal",
                    text: "Terjadi kesalahan jaringan.",
                });
                btnSimpan.disabled = false;
                btnCetak.disabled = false;
                btnOpen.disabled = false;
            });
    }

    document
        .getElementById("btnSimpanSaja")
        .addEventListener("click", function () {
            submitViaAjax("save");
        });
    document
        .getElementById("btnCetakSurat")
        .addEventListener("click", function () {
            submitViaAjax("print");
        });
    if (document.readyState === "complete") {
        renderPages();
    } else {
        window.addEventListener("load", renderPages);
    }
    window.addEventListener("resize", function () {
        clearTimeout(renderTimer);
        renderTimer = setTimeout(renderPages, 300);
    });

    (function () {
        var formSubmitting = false;
        function getFormSnapshot() {
            var data = [];
            form.querySelectorAll(
                "input:not([type=file]), textarea, select",
            ).forEach(function (el) {
                if (el.type === "hidden") return;
                data.push(el.value);
            });
            return data.join("||");
        }
        var snapshotAwal = getFormSnapshot();
        setTimeout(function () {
            if (!snapshotAwal) {
                snapshotAwal = getFormSnapshot();
            }
        }, 300);

        function formDirty() {
            return snapshotAwal !== "" && getFormSnapshot() !== snapshotAwal;
        }

        form.addEventListener("submit", function () {
            formSubmitting = true;
        });

        window.addEventListener("beforeunload", function (e) {
            if (formDirty() && !formSubmitting && !window.__formSubmitting) {
                e.preventDefault();
                e.returnValue = "";
            }
        });

        var backLink = document.querySelector(".back-link");
        if (backLink) {
            function syncBackLinkLoader() {
                if (formDirty()) {
                    backLink.setAttribute("data-no-loader", "");
                } else {
                    backLink.removeAttribute("data-no-loader");
                }
            }

            syncBackLinkLoader();

            document.addEventListener("input", syncBackLinkLoader);
            document.addEventListener("change", syncBackLinkLoader);

            backLink.addEventListener("click", function (e) {
                if (!formDirty()) return;
                e.preventDefault();
                var tujuan = backLink.getAttribute("href");
                if (typeof Swal !== "undefined") {
                    Swal.fire({
                        title: "Tinggalkan halaman?",
                        html: "Data yang sudah diubah <strong>akan hilang</strong> karena belum disimpan.",
                        icon: "warning",
                        showCancelButton: true,
                        confirmButtonColor: "#dc2626",
                        cancelButtonColor: "#64748b",
                        confirmButtonText: "Ya, Tinggalkan",
                        cancelButtonText: "Tetap di Sini",
                        reverseButtons: true,
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            window.__formSubmitting = true;
                            backLink.removeAttribute("data-no-loader");
                            window.location.href = tujuan;
                        }
                    });
                } else {
                    if (
                        confirm(
                            "Data belum disimpan. Yakin meninggalkan halaman?",
                        )
                    ) {
                        window.__formSubmitting = true;
                        backLink.removeAttribute("data-no-loader");
                        window.location.href = tujuan;
                    }
                }
            });
        }
    })();
})();

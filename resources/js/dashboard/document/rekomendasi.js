(function () {
    "use strict";
    if (!document.getElementById("formRekomendasi")) return;

    var SHEET_H = 669;
    var PAD_TOP = 11;
    var PAD_BOT = 47;
    var CONTENT_H = SHEET_H - PAD_TOP - PAD_BOT;

    function esc(s) {
        return String(s)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;");
    }

    // Port dari insertSoftBreaks PHP: sisip zero-width space setiap maxLength karakter pada token panjang tanpa spasi
    function insertSoftBreaks(text, maxLength) {
        maxLength = maxLength || 22;
        if (!text) return text;
        return text.split(/(\s+)/).map(function (token) {
            if (token.length > maxLength && !/\s/.test(token)) {
                var chunks = [];
                while (token.length > maxLength) {
                    chunks.push(token.slice(0, maxLength));
                    token = token.slice(maxLength);
                }
                chunks.push(token);
                return chunks.join("\u200B");
            }
            return token;
        }).join("");
    }

    // nl2br: ubah baris baru ke <br>
    function nlToBr(html) {
        return html.replace(/\r?\n/g, "<br>");
    }

    var BULAN_ID = ["Januari", "Februari", "Maret", "April", "Mei", "Juni",
        "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
    var HARI_ID = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];

    function formatTanggalSurat(val) {
        if (!val) return "Belum diisi";
        var p = val.split("-");
        if (p.length !== 3) return "Belum diisi";
        return parseInt(p[2], 10) + " " + BULAN_ID[parseInt(p[1], 10) - 1] + " " + p[0];
    }

    function formatPeriodeSurat(val) {
        if (!val) return "...";
        var p = val.split("-");
        if (p.length !== 3) return "...";
        var d = parseInt(p[2], 10), m = parseInt(p[1], 10) - 1, y = parseInt(p[0], 10);
        var dt = new Date(y, m, d);
        return HARI_ID[dt.getDay()] + ", " + d + " " + BULAN_ID[m] + " " + y;
    }

    function formatTanggalBerita(val) {
        if (!val) return "";
        var p = val.split("-");
        if (p.length !== 3) return val;
        return parseInt(p[2], 10) + "/" + parseInt(p[1], 10) + "/" + p[0];
    }

    function updateMeasure() {
        var elNomor = document.getElementById("prevNomor");
        if (elNomor) {
            var v = (document.getElementById("reference_number") || {}).value || "";
            v = v.trim();
            elNomor.textContent = v || "Belum diisi";
            elNomor.className = v ? "" : "ph";
        }

        var dateEl = document.getElementById("letter_date");
        var elTgl = document.getElementById("prevTanggal");
        var elPer = document.getElementById("prevPeriode");
        if (dateEl) {
            var dv = dateEl.value.trim();
            if (elTgl) elTgl.textContent = formatTanggalSurat(dv);
            if (elPer) elPer.textContent = formatPeriodeSurat(dv);
        }

        var prevDears = document.getElementById("prevDears");
        if (prevDears) {
            var rows = Array.from(document.querySelectorAll(".dear-input")).map(function (el, i) {
                var n = el.value.trim();
                return "<tr>" +
                    '<td class="td-yth">' + (i === 0 ? "Yth." : "") + "</td>" +
                    '<td class="td-no">' + (i + 1) + ".</td>" +
                    "<td>" + (n ? esc(n) : '<span class="ph">-</span>') + "</td>" +
                    "</tr>";
            });
            prevDears.innerHTML = rows.join("");
        }

        var prevDom = document.getElementById("prevDominasi");
        if (prevDom) {
            var dv2 = ((document.getElementById("domination") || {}).value || "").trim();
            // Sama dengan PHP: preg_replace('/^\s*oleh\s+/iu', '', trim(...))
            var dv2Display = dv2.replace(/^\s*oleh\s+/i, "");
            prevDom.textContent = dv2Display || "...";
            prevDom.className = dv2Display ? "" : "ph";
        }

        var tbody = document.getElementById("prevIsuTable");
        if (tbody) {
            // Hapus hanya baris data; baris header (.b-row-header) tetap
            Array.from(tbody.querySelectorAll(".b-row-data")).forEach(function (r) { r.remove(); });
            document.querySelectorAll(".isu-item").forEach(function (card, i) {
                var cat    = (card.querySelector(".isu-category")   || { value: "" }).value.trim();
                var compl  = (card.querySelector(".isu-complaints") || { value: "" }).value.trim();

                // T6: number_format (pemisah ribuan, tanpa desimal; kosong → "0")
                var complFormatted = compl
                    ? parseInt(compl, 10).toLocaleString("id-ID") || "0"
                    : "0";

                var instansiItems = Array.from(card.querySelectorAll(".instansi-input"))
                    .map(function (e) { return e.value.trim(); }).filter(Boolean);

                // T6: Instansi selalu bernomor (ol), isi insertSoftBreaks per 8 karakter
                var instHtml = instansiItems.length
                    ? '<ol class="b-inst-list">' +
                      instansiItems.map(function (a) {
                          return "<li>" + esc(insertSoftBreaks(a, 8)) + "</li>";
                      }).join("") +
                      "</ol>"
                    : "-";

                var rekkomInputs = Array.from(card.querySelectorAll(".rekkom-input"))
                    .map(function (ri) { return ri.value.trim(); }).filter(Boolean);

                // T6: rekkom tunggal → teks biasa (nl2br), jamak → ol bernomor
                function buildRekkomHtml(inputs) {
                    if (!inputs.length) return "-";
                    if (inputs.length === 1) {
                        return nlToBr(esc(insertSoftBreaks(inputs[0], 22)));
                    }
                    return '<ol class="b-rekkom-list">' +
                        inputs.map(function (rv) {
                            return "<li>" + nlToBr(esc(insertSoftBreaks(rv, 22))) + "</li>";
                        }).join("") +
                        "</ol>";
                }

                // T6: penyaringan judul — hanya tampilkan tittle yang punya judul, URL, atau platform
                var tittleItems = Array.from(card.querySelectorAll(".tittle-item")).filter(function (ti) {
                    var judul    = (ti.querySelector(".tittle-judul")    || { value: "" }).value.trim();
                    var src      = (ti.querySelector(".tittle-source")   || { value: "" }).value.trim();
                    var platform = (ti.querySelector(".tittle-platform") || { value: "" }).value.trim();
                    return judul || src || platform;
                });

                function buildJudulCell(ti, isFirst) {
                    if (!ti) return isFirst ? "-" : "";
                    var judul = (ti.querySelector(".tittle-judul")  || { value: "" }).value.trim();
                    var src   = (ti.querySelector(".tittle-source") || { value: "" }).value.trim();
                    if (!judul && !src) return isFirst ? "-" : "";
                    var html = "";
                    if (judul) html += '<span class="b-judul-text">' + esc(insertSoftBreaks(judul, 12)) + "</span>";
                    if (src) {
                        if (judul) html += '<div class="b-sumber-spacer"></div>';
                        html += '<span class="b-sumber-label">Sumber:</span>';
                        html += '<a href="' + esc(src) + '" class="b-sumber-link">' + esc(insertSoftBreaks(src, 8)) + "</a>";
                    }
                    return html;
                }

                function buildPlatformCell(ti) {
                    if (!ti) return "-";
                    var platform  = (ti.querySelector(".tittle-platform")   || { value: "" }).value.trim();
                    var otherName = (ti.querySelector(".tittle-other-name") || { value: "" }).value.trim();
                    if (!platform) return "-";
                    var label = "";
                    if (platform === "other") {
                        label = otherName || "Lainnya";
                    } else {
                        var pIdx = sources.indexOf(platform);
                        label = pIdx >= 0 ? slabels[pIdx] : platform;
                    }
                    return label ? esc(label) : "-";
                }

                // T7: estimasi tinggi untuk menentukan mode (port dari bEstimateLines PHP)
                function estimateLines(text, perLine) {
                    var total = 0;
                    (text || "").trim().split(/\r?\n/).forEach(function (line) {
                        total += Math.max(1, Math.ceil(line.length / perLine));
                    });
                    return total;
                }

                // T7: port bChunkText dari PHP
                function chunkText(text, max) {
                    max = max || 180;
                    var chunks = [];
                    (text || "").trim().split(/\r?\n/).forEach(function (line) {
                        var buf = "";
                        line.trim().split(/(?<=[.!?;])\s+/).forEach(function (sentence) {
                            if (buf !== "" && (buf + " " + sentence).length > max) {
                                chunks.push(buf);
                                buf = sentence;
                            } else {
                                buf = buf === "" ? sentence : buf + " " + sentence;
                            }
                        });
                        chunks.push(buf);
                    });
                    return chunks;
                }

                var rekLines  = rekkomInputs.reduce(function (s, k) { return s + estimateLines(k, 45); }, 0);
                var instLines = instansiItems.reduce(function (s, inst) { return s + estimateLines(inst, 13); }, 0);
                var judLines  = tittleItems.reduce(function (s, ti) {
                    var judul = (ti.querySelector(".tittle-judul")  || { value: "" }).value.trim();
                    var src   = (ti.querySelector(".tittle-source") || { value: "" }).value.trim();
                    return s + estimateLines(judul, 22) + (src ? estimateLines(src, 32) + 1 : 0);
                }, 0);
                var isLong = Math.max(rekLines, instLines, judLines) > 20;

                if (!isLong) {
                    // ===== RECORD PENDEK: rowspan =====
                    var numRows = Math.max(tittleItems.length, 1);
                    var rekHtml = buildRekkomHtml(rekkomInputs);

                    if (tittleItems.length > 0) {
                        tittleItems.forEach(function (ti, tIdx) {
                            var tr = document.createElement("tr");
                            tr.className = "b-row-data";
                            var inner = "";
                            if (tIdx === 0) {
                                inner +=
                                    '<td class="b-td b-td-no" rowspan="' + numRows + '">' + (i + 1) + "</td>" +
                                    '<td class="b-td b-td-kategori" rowspan="' + numRows + '">' +
                                        esc(insertSoftBreaks(cat, 8)) + "</td>";
                            }
                            inner += '<td class="b-td b-td-berita">' + buildJudulCell(ti, tIdx === 0) + "</td>";
                            if (tIdx === 0) {
                                inner += '<td class="b-td b-td-aduan" rowspan="' + numRows + '">' + complFormatted + "</td>";
                            }
                            inner += '<td class="b-td b-td-sumber">' + buildPlatformCell(ti) + "</td>";
                            if (tIdx === 0) {
                                inner +=
                                    '<td class="b-td b-td-instansi" rowspan="' + numRows + '">' + instHtml + "</td>" +
                                    '<td class="b-td b-td-rekkom"   rowspan="' + numRows + '">' + rekHtml  + "</td>";
                            }
                            tr.innerHTML = inner;
                            tbody.appendChild(tr);
                        });
                    } else {
                        var tr = document.createElement("tr");
                        tr.className = "b-row-data";
                        tr.innerHTML =
                            '<td class="b-td b-td-no">'       + (i + 1) + "</td>" +
                            '<td class="b-td b-td-kategori">' + esc(insertSoftBreaks(cat, 8)) + "</td>" +
                            '<td class="b-td b-td-berita">-</td>' +
                            '<td class="b-td b-td-aduan">'    + complFormatted + "</td>" +
                            '<td class="b-td b-td-sumber">-</td>' +
                            '<td class="b-td b-td-instansi">' + instHtml + "</td>" +
                            '<td class="b-td b-td-rekkom">'   + buildRekkomHtml(rekkomInputs) + "</td>";
                        tbody.appendChild(tr);
                    }

                } else {
                    // ===== RECORD PANJANG: tanpa rowspan, pecah per potongan rekkom (T7) =====
                    var parts = [];
                    rekkomInputs.forEach(function (content, n) {
                        chunkText(content).forEach(function (text, c) {
                            parts.push({ no: n + 1, first: c === 0, text: text });
                        });
                    });
                    var numRows = Math.max(parts.length, tittleItems.length, 1);

                    for (var r = 0; r < numRows; r++) {
                        var ti      = tittleItems[r] || null;
                        var part    = parts[r] || null;
                        var topAll  = r === 0 ? " b-top" : "";
                        var topJud  = (r > 0 && ti) ? " b-top" : topAll;

                        var tr = document.createElement("tr");
                        tr.className = "b-row-data b-split";

                        var judHtml = "";
                        if (ti) {
                            judHtml = buildJudulCell(ti, r === 0);
                        } else if (r === 0) {
                            judHtml = "-";
                        }

                        var platHtml = ti ? buildPlatformCell(ti) : (r === 0 ? "-" : "");

                        var rekHtml2 = "";
                        if (part) {
                            if (rekkomInputs.length > 1) {
                                var liStyle = part.first ? "" : ' style="list-style-type:none"';
                                rekHtml2 = '<ol class="b-rekkom-list" start="' + part.no + '">' +
                                    '<li' + liStyle + '>' + nlToBr(esc(insertSoftBreaks(part.text, 22))) + '</li>' +
                                    '</ol>';
                            } else {
                                rekHtml2 = nlToBr(esc(insertSoftBreaks(part.text, 22)));
                            }
                        } else if (r === 0) {
                            rekHtml2 = "-";
                        }

                        tr.innerHTML =
                            '<td class="b-td b-td-no'       + topAll + '">' + (r === 0 ? (i + 1) : "") + "</td>" +
                            '<td class="b-td b-td-kategori' + topAll + '">' + (r === 0 ? esc(insertSoftBreaks(cat, 8)) : "") + "</td>" +
                            '<td class="b-td b-td-berita'   + topJud + '">' + judHtml    + "</td>" +
                            '<td class="b-td b-td-aduan'    + topAll + '">' + (r === 0 ? complFormatted : "") + "</td>" +
                            '<td class="b-td b-td-sumber'   + topJud + '">' + platHtml   + "</td>" +
                            '<td class="b-td b-td-instansi' + topAll + '">' + (r === 0 ? instHtml : "") + "</td>" +
                            '<td class="b-td b-td-rekkom'   + topAll + '">' + rekHtml2   + "</td>";
                        tbody.appendChild(tr);
                    }
                }
            });
        }

        var concEl = document.getElementById("conclusion");
        var prevConc = document.getElementById("prevConclusion");
        if (prevConc) {
            var cv = concEl ? concEl.value.trim() : "";
            prevConc.textContent = cv || "Belum diisi...";
            prevConc.className = cv ? "text-conclusion" : "ph text-conclusion";
        }
    }

    var SHEET_H_P = 669;
    var SHEET_H_L = 473;
    var CONTENT_H_P = SHEET_H_P - PAD_TOP - PAD_BOT;      // 669 - 11 - 47 = 611  (halaman A)
    var CONTENT_H_L = SHEET_H_L - 56 - 34;                // 473 - 56 - 34 = 383  (halaman B landscape)
    var CONTENT_H_C = SHEET_H_P - 45 - PAD_BOT;           // 669 - 45 - 47 = 577  (halaman C, margin atas 20mm)
    var SHEET_W_P = 473;
    var SHEET_W_L = 669;

    function paginateBlock(measureEl, contentH) {
        void measureEl.offsetHeight;
        var totalH = measureEl.scrollHeight;
        if (totalH <= contentH) return [0];
        var breakElems = measureEl.querySelectorAll("tr, p, li, .surat-title");
        var measureRect = measureEl.getBoundingClientRect();
        var offsets = [0], currentY = 0;
        while (currentY + contentH < totalH - 5) {
            var targetY = currentY + contentH, breakY = targetY;
            for (var i = 0; i < breakElems.length; i++) {
                var el = breakElems[i];
                var rect = el.getBoundingClientRect();
                var elTop = rect.top - measureRect.top;
                var elBot = rect.bottom - measureRect.top;
                if (elTop > currentY + 10 && elTop < targetY && elBot > targetY) {
                    if (el.tagName === "TR") {
                        var isFirst = el.parentElement &&
                            el.parentElement.tagName === "TBODY" &&
                            !el.previousElementSibling;
                        if (isFirst) {
                            var tbl = el.closest("table");
                            if (tbl) elTop = tbl.getBoundingClientRect().top - measureRect.top;
                        }
                    }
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
        var container = document.getElementById("previewPages");
        if (!container) return;

        var paperWrap = container.closest(".paper-wrap");
        var savedPaperScroll = paperWrap ? paperWrap.scrollTop : 0;

        var savedScrollX = window.scrollX || window.pageXOffset || 0;
        var savedScrollY = window.scrollY || window.pageYOffset || 0;

        var htmlEl = document.documentElement;
        var prevOverflow = htmlEl.style.overflow;
        var prevScrollBehavior = htmlEl.style.scrollBehavior;
        htmlEl.style.overflow = "hidden";
        htmlEl.style.scrollBehavior = "auto";

        container.innerHTML = "";

        var measureA = document.getElementById("paperMeasure");
        var measureB = document.getElementById("paperMeasureB");
        var measureC = document.getElementById("paperMeasureC");

        var totalPages = 0;

        function renderBlock(measure, sheetH, sheetW, contentH, isLandscape) {
            if (!measure) return;
            var offsets = paginateBlock(measure, contentH);
            var numPages = offsets.length;
            for (var p = 0; p < numPages; p++) {
                totalPages++;
                var label = document.createElement("div");
                label.className = "preview-page-label";
                label.textContent = "Halaman " + totalPages;
                container.appendChild(label);

                var sheet = document.createElement("div");
                sheet.className = "preview-sheet";
                sheet.style.height = sheetH + "px";
                sheet.style.width = sheetW + "px";
                sheet.style.margin = "0 auto 16px auto";
                sheet.style.position = "relative";
                sheet.style.background = "#fff";
                sheet.style.boxShadow = "0 2px 8px rgba(0,0,0,.12)";
                sheet.style.overflow = "hidden";

                var viewport = document.createElement("div");
                viewport.className = "preview-sheet-viewport";
                if (isLandscape) viewport.classList.add("landscape");
                var pageH = p < numPages - 1 ? offsets[p + 1] - offsets[p] : contentH;
                viewport.style.height = pageH + "px";

                var inner = measure.cloneNode(true);
                inner.removeAttribute("id");
                inner.querySelectorAll("[id]").forEach(function (e) { e.removeAttribute("id"); });
                inner.className = "preview-sheet-content";
                inner.style.cssText = "position:absolute;top:" + (-offsets[p]) + "px;left:0;width:100%;pointer-events:none;";

                viewport.appendChild(inner);
                sheet.appendChild(viewport);
                container.appendChild(sheet);
            }
        }

        renderBlock(measureA, SHEET_H_P, SHEET_W_P, CONTENT_H_P, false);
        renderBlock(measureB, SHEET_H_L, SHEET_W_L, CONTENT_H_L, true);
        renderBlock(measureC, SHEET_H_P, SHEET_W_P, CONTENT_H_C, false);

        htmlEl.style.overflow = prevOverflow;
        htmlEl.style.scrollBehavior = prevScrollBehavior;
        window.scrollTo(savedScrollX, savedScrollY);
        if (paperWrap && !_pendingScrollSection) {
            paperWrap.scrollTop = savedPaperScroll;
        }
    }

    var renderTimer;
    function scheduleRender() {
        clearTimeout(renderTimer);
        renderTimer = setTimeout(renderPages, 150);
    }

    function scrollPreviewToSection(section) {
        var container = document.getElementById("previewPages");
        if (!container) return;
        var previewScrollArea = container.closest(".paper-wrap");
        if (!previewScrollArea) return;

        var labels = Array.from(container.querySelectorAll(".preview-page-label"));
        var sheets = Array.from(container.querySelectorAll(".preview-sheet"));
        if (!labels.length) return;

        var targetIdx = 0;
        if (section === 'B') {
            for (var i = 0; i < sheets.length; i++) {
                var sw = parseFloat(sheets[i].style.width) || 0;
                var sh = parseFloat(sheets[i].style.height) || 0;
                if (sw > sh) { targetIdx = i; break; }
            }
        } else if (section === 'C') {
            targetIdx = labels.length - 1;
        }

        var label = labels[targetIdx];
        if (!label) return;
        previewScrollArea.scrollTo({ top: Math.max(0, label.offsetTop - 8), behavior: 'smooth' });
    }

    var _pendingScrollSection = null;

    function applyPendingPreviewScroll() {
        if (!_pendingScrollSection) return;
        var section = _pendingScrollSection;
        _pendingScrollSection = null;
        scrollPreviewToSection(section);
    }

    function scheduleRenderAndScroll(section) {
        _pendingScrollSection = section;
        clearTimeout(renderTimer);
        renderTimer = setTimeout(function () {
            renderPages();
            requestAnimationFrame(function () {
                requestAnimationFrame(applyPendingPreviewScroll);
            });
        }, 150);
    }

    function renumberDears() {
        document.querySelectorAll(".dear-item").forEach(function (card, i) {
            card.querySelector(".form-label").textContent = "Penerima ke-" + (i + 1);
            var btn = card.querySelector(".btn-remove-item");
            if (btn) btn.classList.toggle("d-none", document.querySelectorAll(".dear-item").length <= 1);
        });
    }

    document.querySelectorAll(".dear-input").forEach(function (el) {
        el.addEventListener("input", scheduleRender);
        el.addEventListener("focus", function () { scrollPreviewToSection('A'); });
    });

    document.getElementById("btnTambahDear").addEventListener("click", function () {
        var c = document.getElementById("dearContainer");
        var div = document.createElement("div");
        div.className = "item-card dear-item";
        div.innerHTML =
            '<label class="form-label fw-semibold text-dark" style="font-size:.88rem;">Penerima ke-' +
            (c.querySelectorAll(".dear-item").length + 1) + '</label>' +
            '<input type="text" class="form-control dear-input" name="dears[]" placeholder="Contoh: Kepala Dinas Kominfo Karawang">' +
            '<button type="button" class="btn btn-sm btn-outline-danger border-0 btn-remove-item"><i class="fa-solid fa-xmark fs-6"></i></button>';
        c.appendChild(div);
        div.querySelector(".dear-input").addEventListener("input", scheduleRender);
        div.querySelector(".dear-input").addEventListener("focus", function () { scrollPreviewToSection('A'); });
        div.querySelector(".btn-remove-item").addEventListener("click", function () {
            div.remove(); renumberDears(); scheduleRenderAndScroll('A');
        });
        renumberDears(); scheduleRenderAndScroll('A');
    });

    document.querySelectorAll(".dear-item .btn-remove-item").forEach(function (btn) {
        btn.addEventListener("click", function () {
            btn.closest(".dear-item").remove(); renumberDears(); scheduleRenderAndScroll('A');
        });
    });

    var sources = ["instagram", "tiktok", "facebook", "x", "youtube", "threads", "other"];
    var slabels = ["Instagram", "TikTok", "Facebook", "X (Twitter)", "YouTube", "Threads", "Lainnya"];

    function renumberIsus() {
        document.querySelectorAll(".isu-item").forEach(function (card, i) {
            card.querySelector(".fw-bold.text-dark").textContent = "Isu ke-" + (i + 1);
            var btnRem = card.querySelector(".btn-remove-isu");
            if (btnRem) btnRem.classList.toggle("d-none", document.querySelectorAll(".isu-item").length <= 1);

            card.querySelector(".isu-category").name = "issues[" + i + "][category]";
            card.querySelector(".isu-complaints").name = "issues[" + i + "][number_of_complaints]";

            card.querySelectorAll(".instansi-input").forEach(function (inp) {
                inp.name = "issues[" + i + "][r_instations][]";
            });

            card.querySelectorAll(".tittle-item").forEach(function (ti, tj) {
                var tTgl = ti.querySelector(".tittle-tanggal");
                var tJudul = ti.querySelector(".tittle-judul");
                var tSrc = ti.querySelector(".tittle-source");
                var tPlatform = ti.querySelector(".tittle-platform");
                var tOtherName = ti.querySelector(".tittle-other-name");
                if (tTgl) tTgl.name = "issues[" + i + "][r_tittles][" + tj + "][tanggal]";
                if (tJudul) tJudul.name = "issues[" + i + "][r_tittles][" + tj + "][long_tittle]";
                if (tSrc) tSrc.name = "issues[" + i + "][r_tittles][" + tj + "][url]";
                if (tPlatform) tPlatform.name = "issues[" + i + "][r_tittles][" + tj + "][source]";
                if (tOtherName) tOtherName.name = "issues[" + i + "][r_tittles][" + tj + "][other_name]";
            });

            card.querySelectorAll(".rekkom-input").forEach(function (inp) {
                inp.name = "issues[" + i + "][comunications][]";
            });
        });
    }

    function bindIsuEvents(card) {
        card.querySelector(".btn-remove-isu").addEventListener("click", function () {
            card.remove(); renumberIsus(); scheduleRenderAndScroll('B');
        });

        card.querySelectorAll(".isu-category,.isu-complaints,.instansi-input,.tittle-tanggal,.tittle-judul,.tittle-source,.tittle-platform,.tittle-other-name,.rekkom-input")
            .forEach(function (el) {
                el.addEventListener("input", scheduleRender);
                el.addEventListener("change", scheduleRender);
                el.addEventListener("focus", function () { scrollPreviewToSection('B'); });
            });

        card.querySelector(".btn-tambah-instansi").addEventListener("click", function () {
            var cont = card.querySelector(".instansi-container");
            var idx = Array.from(document.querySelectorAll(".isu-item")).indexOf(card);
            var item = document.createElement("div");
            item.className = "d-flex gap-2 mb-2 instansi-item";
            item.innerHTML =
                '<input type="text" class="form-control instansi-input" name="issues[' + idx + '][r_instations][]" placeholder="Nama instansi terkait">' +
                '<button type="button" class="btn btn-outline-danger btn-remove-instansi" style="flex-shrink:0;"><i class="fa-solid fa-xmark"></i></button>';
            cont.appendChild(item);
            item.querySelector(".instansi-input").addEventListener("input", scheduleRender);
            item.querySelector(".instansi-input").addEventListener("focus", function () { scrollPreviewToSection('B'); });
            item.querySelector(".btn-remove-instansi").addEventListener("click", function () {
                item.remove(); renumberIsus(); scheduleRenderAndScroll('B');
            });
            renumberIsus();
        });

        card.querySelectorAll(".btn-remove-instansi").forEach(function (btn) {
            btn.addEventListener("click", function () {
                btn.closest(".instansi-item").remove(); renumberIsus(); scheduleRenderAndScroll('B');
            });
        });

        card.querySelector(".btn-tambah-tittle").addEventListener("click", function () {
            var cont = card.querySelector(".tittle-container");
            var idx = Array.from(document.querySelectorAll(".isu-item")).indexOf(card);
            var tj = cont.querySelectorAll(".tittle-item").length;
            var item = document.createElement("div");
            item.className = "tittle-item border rounded p-3 mb-2 position-relative";
            item.style.background = "#f9fafb";
            item.innerHTML =
                '<button type="button" class="btn btn-sm btn-outline-danger border-0 btn-remove-tittle position-absolute" style="top:6px;right:6px;">' +
                '<i class="fa-solid fa-xmark"></i></button>' +
                '<div class="row g-2">' +
                '<div class="col-sm-5">' +
                '<label class="form-label text-dark mb-1" style="font-size:.8rem;">Tanggal Berita</label>' +
                '<input type="date" class="form-control form-control-sm tittle-tanggal" name="issues[' + idx + '][r_tittles][' + tj + '][tanggal]">' +
                '</div>' +
                '<div class="col-sm-7">' +
                '<label class="form-label text-dark mb-1" style="font-size:.8rem;">Sumber Platform <span class="text-danger">*</span></label>' +
                '<select class="form-select form-select-sm tittle-platform" name="issues[' + idx + '][r_tittles][' + tj + '][source]" onchange="toggleOtherName(this)">' +
                sources.map(function (sv, si) { return '<option value="' + sv + '">' + slabels[si] + '</option>'; }).join("") +
                '</select>' +
                '</div>' +
                '<div class="col-12 tittle-other-wrap" style="display:none;">' +
                '<label class="form-label text-dark mb-1" style="font-size:.8rem;">Nama Platform Lainnya <span class="text-danger">*</span></label>' +
                '<input type="text" class="form-control form-control-sm tittle-other-name" name="issues[' + idx + '][r_tittles][' + tj + '][other_name]" placeholder="Contoh: Radar Karawang, Kompas, Blog...">' +
                '</div>' +
                '<div class="col-12">' +
                '<label class="form-label text-dark mb-1" style="font-size:.8rem;">Judul Berita</label>' +
                '<input type="text" class="form-control form-control-sm tittle-judul" name="issues[' + idx + '][r_tittles][' + tj + '][long_tittle]" placeholder="Contoh: Jalan Tuparev macet parah...">' +
                '</div>' +
                '<div class="col-12">' +
                '<label class="form-label text-dark mb-1" style="font-size:.8rem;">URL Tautan Sumber</label>' +
                '<input type="url" class="form-control form-control-sm tittle-source" name="issues[' + idx + '][r_tittles][' + tj + '][url]" placeholder="https://www.instagram.com/...">' +
                '</div>' +
                '</div>';
            cont.appendChild(item);
            cont.querySelectorAll(".btn-remove-tittle").forEach(function (b) { b.classList.remove("d-none"); });
            item.querySelectorAll(".tittle-tanggal,.tittle-judul,.tittle-source,.tittle-platform,.tittle-other-name").forEach(function (el) {
                el.addEventListener("input", scheduleRender);
                el.addEventListener("change", scheduleRender);
                el.addEventListener("focus", function () { scrollPreviewToSection('B'); });
            });
            item.querySelector(".btn-remove-tittle").addEventListener("click", function () {
                item.remove();
                var remaining = cont.querySelectorAll(".tittle-item");
                if (remaining.length === 1) remaining[0].querySelector(".btn-remove-tittle").classList.add("d-none");
                renumberIsus(); scheduleRenderAndScroll('B');
            });
            renumberIsus(); scheduleRenderAndScroll('B');
        });

        card.querySelectorAll(".btn-remove-tittle").forEach(function (btn) {
            btn.addEventListener("click", function () {
                var cont = card.querySelector(".tittle-container");
                btn.closest(".tittle-item").remove();
                var remaining = cont.querySelectorAll(".tittle-item");
                if (remaining.length === 1) remaining[0].querySelector(".btn-remove-tittle").classList.add("d-none");
                renumberIsus(); scheduleRenderAndScroll('B');
            });
        });

        card.querySelector(".btn-tambah-rekkom").addEventListener("click", function () {
            var cont = card.querySelector(".rekkom-container");
            var idx = Array.from(document.querySelectorAll(".isu-item")).indexOf(card);
            var item = document.createElement("div");
            item.className = "d-flex gap-2 mb-2 rekkom-item";
            item.innerHTML =
                '<textarea class="form-control form-control-sm rekkom-input" name="issues[' + idx + '][comunications][]" rows="3" placeholder="Isi rekomendasi komunikasi..."></textarea>' +
                '<button type="button" class="btn btn-outline-danger btn-remove-rekkom" style="flex-shrink:0;align-self:flex-start;"><i class="fa-solid fa-xmark"></i></button>';
            cont.appendChild(item);
            cont.querySelectorAll(".btn-remove-rekkom").forEach(function (b) { b.classList.remove("d-none"); });
            item.querySelector(".rekkom-input").addEventListener("input", scheduleRender);
            item.querySelector(".rekkom-input").addEventListener("focus", function () { scrollPreviewToSection('B'); });
            item.querySelector(".btn-remove-rekkom").addEventListener("click", function () {
                item.remove();
                var remaining = cont.querySelectorAll(".rekkom-item");
                if (remaining.length === 1) remaining[0].querySelector(".btn-remove-rekkom").classList.add("d-none");
                renumberIsus(); scheduleRenderAndScroll('B');
            });
            renumberIsus(); scheduleRenderAndScroll('B');
        });

        card.querySelectorAll(".btn-remove-rekkom").forEach(function (btn) {
            btn.addEventListener("click", function () {
                var cont = card.querySelector(".rekkom-container");
                btn.closest(".rekkom-item").remove();
                var remaining = cont.querySelectorAll(".rekkom-item");
                if (remaining.length === 1) remaining[0].querySelector(".btn-remove-rekkom").classList.add("d-none");
                renumberIsus(); scheduleRenderAndScroll('B');
            });
        });
    }

    document.querySelectorAll(".isu-item").forEach(bindIsuEvents);

    document.getElementById("btnTambahIsu").addEventListener("click", function () {
        var c = document.getElementById("isuContainer");
        var idx = c.querySelectorAll(".isu-item").length;
        var sourceOptions = sources.map(function (sv, si) {
            return '<option value="' + sv + '">' + slabels[si] + '</option>';
        }).join("");

        var div = document.createElement("div");
        div.className = "item-card isu-item";
        div.innerHTML =
            '<div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">' +
            '<span class="fw-bold text-dark" style="font-size:.95rem;">Isu ke-' + (idx + 1) + '</span>' +
            '<button type="button" class="btn btn-sm btn-outline-danger border-0 btn-remove-isu"><i class="fa-solid fa-xmark fs-6"></i></button>' +
            '</div>' +
            '<div class="row g-3 mb-3">' +
            '<div class="col-12"><label class="form-label fw-semibold text-dark" style="font-size:.85rem;">Kategori Isu <span class="text-danger">*</span></label>' +
            '<input type="text" class="form-control isu-category" name="issues[' + idx + '][category]" placeholder="Contoh: Infrastruktur"></div>' +
            '<div class="col-12"><label class="form-label fw-semibold text-dark" style="font-size:.85rem;">Jumlah Aduan <span class="text-danger">*</span></label>' +
            '<input type="number" class="form-control isu-complaints" name="issues[' + idx + '][number_of_complaints]" value="1" min="1"></div>' +
            '</div>' +
            '<div class="mt-2 p-3 bg-white rounded-3 border mb-3">' +
            '<div class="d-flex align-items-center justify-content-between mb-2">' +
            '<label class="form-label fw-semibold text-dark mb-0" style="font-size:.85rem;">Instansi Terkait <span class="text-danger">*</span></label>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm btn-tambah-instansi"><i class="fa-solid fa-plus"></i> Instansi</button>' +
            '</div>' +
            '<div class="instansi-container">' +
            '<div class="d-flex gap-2 mb-2 instansi-item">' +
            '<input type="text" class="form-control instansi-input" name="issues[' + idx + '][r_instations][]" placeholder="Nama instansi terkait">' +
            '<button type="button" class="btn btn-outline-danger btn-remove-instansi d-none" style="flex-shrink:0;"><i class="fa-solid fa-xmark"></i></button>' +
            '</div>' +
            '</div>' +
            '</div>' +
            '<div class="mt-2 p-3 bg-white rounded-3 border mb-3">' +
            '<div class="d-flex align-items-center justify-content-between mb-2">' +
            '<label class="form-label fw-semibold text-dark mb-0" style="font-size:.85rem;">Berita Terkait</label>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm btn-tambah-tittle"><i class="fa-solid fa-plus"></i> Berita</button>' +
            '</div>' +
            '<p class="text-secondary mb-2" style="font-size:.8rem;">Setiap baris mewakili satu judul berita beserta tautan sumbernya.</p>' +
            '<div class="tittle-container">' +
            '<div class="tittle-item border rounded p-3 mb-2 position-relative" style="background:#f9fafb;">' +
            '<button type="button" class="btn btn-sm btn-outline-danger border-0 btn-remove-tittle position-absolute d-none" style="top:6px;right:6px;"><i class="fa-solid fa-xmark"></i></button>' +
            '<div class="row g-2">' +
            '<div class="col-sm-5"><label class="form-label text-dark mb-1" style="font-size:.8rem;">Tanggal Berita</label>' +
            '<input type="date" class="form-control form-control-sm tittle-tanggal" name="issues[' + idx + '][r_tittles][0][tanggal]"></div>' +
            '<div class="col-sm-7"><label class="form-label text-dark mb-1" style="font-size:.8rem;">Sumber Platform <span class="text-danger">*</span></label>' +
            '<select class="form-select form-select-sm tittle-platform" name="issues[' + idx + '][r_tittles][0][source]" onchange="toggleOtherName(this)">' + sourceOptions + '</select></div>' +
            '<div class="col-12 tittle-other-wrap" style="display:none;"><label class="form-label text-dark mb-1" style="font-size:.8rem;">Nama Platform Lainnya <span class="text-danger">*</span></label>' +
            '<input type="text" class="form-control form-control-sm tittle-other-name" name="issues[' + idx + '][r_tittles][0][other_name]" placeholder="Contoh: Radar Karawang, Kompas, Blog..."></div>' +
            '<div class="col-12"><label class="form-label text-dark mb-1" style="font-size:.8rem;">Judul Berita</label>' +
            '<input type="text" class="form-control form-control-sm tittle-judul" name="issues[' + idx + '][r_tittles][0][long_tittle]" placeholder="Contoh: Jalan Tuparev macet parah..."></div>' +
            '<div class="col-12"><label class="form-label text-dark mb-1" style="font-size:.8rem;">URL Tautan Sumber</label>' +
            '<input type="url" class="form-control form-control-sm tittle-source" name="issues[' + idx + '][r_tittles][0][url]" placeholder="https://www.instagram.com/..."></div>' +
            '</div>' +
            '</div>' +
            '</div>' +
            '</div>' +
            '<div class="mt-2 p-3 bg-white rounded-3 border">' +
            '<div class="d-flex align-items-center justify-content-between mb-2">' +
            '<label class="form-label fw-semibold text-dark mb-0" style="font-size:.85rem;">Rekomendasi Komunikasi <span class="text-danger">*</span></label>' +
            '<button type="button" class="btn btn-outline-secondary btn-sm btn-tambah-rekkom"><i class="fa-solid fa-plus"></i> Rekkom</button>' +
            '</div>' +
            '<div class="rekkom-container">' +
            '<div class="d-flex gap-2 mb-2 rekkom-item">' +
            '<textarea class="form-control form-control-sm rekkom-input" name="issues[' + idx + '][comunications][]" rows="3" placeholder="Isi rekomendasi komunikasi..."></textarea>' +
            '<button type="button" class="btn btn-outline-danger btn-remove-rekkom d-none" style="flex-shrink:0;align-self:flex-start;"><i class="fa-solid fa-xmark"></i></button>' +
            '</div>' +
            '</div>' +
            '</div>';

        c.appendChild(div);
        bindIsuEvents(div);
        renumberIsus();
        scheduleRenderAndScroll('B');
    });

    ["reference_number", "domination", "conclusion"].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener("input", scheduleRender);
    });
    var dateInput = document.getElementById("letter_date");
    if (dateInput) dateInput.addEventListener("change", scheduleRender);

    ["reference_number", "letter_date", "domination"].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener("focus", function () { scrollPreviewToSection('A'); });
    });
    document.getElementById("dearContainer").addEventListener("focusin", function (e) {
        if (e.target.classList.contains("dear-input")) scrollPreviewToSection('A');
    });
    document.getElementById("isuContainer").addEventListener("focusin", function (e) {
        if (e.target.tagName !== 'BUTTON') scrollPreviewToSection('B');
    });
    var concEl = document.getElementById("conclusion");
    if (concEl) {
        concEl.addEventListener("input", scheduleRender);
        concEl.addEventListener("focus", function () { scrollPreviewToSection('C'); });
    }

    var modalEl = document.getElementById("modalSimpan");
    var bsModal = new bootstrap.Modal(modalEl);
    var form = document.getElementById("formRekomendasi");
    var indexUrl = window.__KOBIK_INDEX_URL__ || "/";

    document.getElementById("btnOpenModal").addEventListener("click", function () {
        bsModal.show();
    });

    function validateForm() {
        var errors = [];

        // Field utama wajib
        var refNum = (document.getElementById("reference_number") || {}).value || "";
        if (!refNum.trim()) errors.push("Nomor surat wajib diisi.");

        var letterDate = (document.getElementById("letter_date") || {}).value || "";
        if (!letterDate.trim()) errors.push("Tanggal surat wajib diisi.");

        var domination = (document.getElementById("domination") || {}).value || "";
        if (!domination.trim()) errors.push("Kolom dominasi wajib diisi.");

        var conclusion = (document.getElementById("conclusion") || {}).value || "";
        if (!conclusion.trim()) errors.push("Kesimpulan dan penutup wajib diisi.");

        // Penerima (Yang Terhormat)
        var dearInputs = document.querySelectorAll(".dear-input");
        var allDearsEmpty = Array.from(dearInputs).every(function (el) { return !el.value.trim(); });
        if (allDearsEmpty) errors.push("Minimal satu penerima (Yang Terhormat) wajib diisi.");

        // Validasi per isu
        document.querySelectorAll(".isu-item").forEach(function (card, i) {
            var isuNo = i + 1;

            var cat = (card.querySelector(".isu-category") || {}).value || "";
            if (!cat.trim()) errors.push("Isu ke-" + isuNo + ": Kategori isu wajib diisi.");

            var compl = (card.querySelector(".isu-complaints") || {}).value || "";
            if (!compl.trim() || parseInt(compl, 10) < 1) errors.push("Isu ke-" + isuNo + ": Jumlah aduan wajib diisi (minimal 1).");

            var instansiInputs = card.querySelectorAll(".instansi-input");
            var allInstEmpty = Array.from(instansiInputs).every(function (el) { return !el.value.trim(); });
            if (allInstEmpty) errors.push("Isu ke-" + isuNo + ": Minimal satu instansi terkait wajib diisi.");

            var rekkomInputs = card.querySelectorAll(".rekkom-input");
            var allRekEmpty = Array.from(rekkomInputs).every(function (el) { return !el.value.trim(); });
            if (allRekEmpty) errors.push("Isu ke-" + isuNo + ": Minimal satu rekomendasi komunikasi wajib diisi.");

            // Berita: jika ada judul/URL diisi, tanggal wajib diisi
            card.querySelectorAll(".tittle-item").forEach(function (ti, tj) {
                var tanggal   = (ti.querySelector(".tittle-tanggal")  || {}).value || "";
                var judul     = (ti.querySelector(".tittle-judul")    || {}).value || "";
                var url       = (ti.querySelector(".tittle-source")   || {}).value || "";

                var adaIsi = judul.trim() || url.trim();
                if (adaIsi && !tanggal.trim()) {
                    errors.push("Isu ke-" + isuNo + ", Berita ke-" + (tj + 1) + ": Tanggal berita wajib diisi jika ada judul atau URL.");
                }
            });
        });

        return errors;
    }

    function submitViaAjax(action) {
        // Validasi frontend sebelum kirim ke server
        var errors = validateForm();
        if (errors.length > 0) {
            Swal.fire({
                icon: "warning",
                title: "Form Belum Lengkap",
                html: "<ul style='text-align:left;padding-left:1.2rem;margin:0'>" +
                    errors.map(function (e) { return "<li>" + e + "</li>"; }).join("") +
                    "</ul>",
                confirmButtonText: "Oke, saya perbaiki",
                confirmButtonColor: "#1a6ee8",
            });
            return;
        }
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
            headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" },
            body: formData,
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.success) {
                    var msg = data.message || "Terjadi kesalahan.";
                    if (data.errors) msg = Object.values(data.errors).flat().join("\n");
                    Swal.fire({ icon: "error", title: "Gagal", text: msg });
                    btnSimpan.disabled = false;
                    btnCetak.disabled = false;
                    btnOpen.disabled = false;
                    return;
                }
                window.__formSubmitting = true;
                Swal.fire({
                    icon: "success", title: "Berhasil!", text: data.message,
                    timer: 1800, timerProgressBar: true, showConfirmButton: false,
                }).then(function () {
                    if (action === "print" && data.download_url) window.open(data.download_url, "_blank");
                    window.location.href = data.edit_url || indexUrl;
                });
            })
            .catch(function () {
                Swal.fire({ icon: "error", title: "Gagal", text: "Terjadi kesalahan jaringan." });
                btnSimpan.disabled = false;
                btnCetak.disabled = false;
                btnOpen.disabled = false;
            });
    }

    document.getElementById("btnSimpanSaja").addEventListener("click", function () { submitViaAjax("save"); });
    document.getElementById("btnCetakSurat").addEventListener("click", function () { submitViaAjax("print"); });

    if (document.readyState === "complete") { renderPages(); }
    else { window.addEventListener("load", renderPages); }
    window.addEventListener("resize", function () {
        clearTimeout(renderTimer); renderTimer = setTimeout(renderPages, 300);
    });

    (function () {
        var formSubmitting = false;
        function getFormSnapshot() {
            var data = [];
            form.querySelectorAll("input:not([type=hidden]), textarea, select").forEach(function (el) {
                if (el.type === "file") return;
                data.push(el.value);
            });
            return data.join("||");
        }
        var snapshotAwal = "";
        window.addEventListener("load", function () {
            setTimeout(function () { snapshotAwal = getFormSnapshot(); }, 500);
        });
        function formDirty() { return snapshotAwal !== "" && getFormSnapshot() !== snapshotAwal; }
        form.addEventListener("submit", function () { formSubmitting = true; });
        window.addEventListener("beforeunload", function (e) {
            if (formDirty() && !formSubmitting && !window.__formSubmitting) {
                e.preventDefault(); e.returnValue = "";
            }
        });
        var backLink = document.querySelector(".back-link");
        if (backLink) {
            function syncBackLinkLoader() {
                if (formDirty()) backLink.setAttribute("data-no-loader", "");
                else backLink.removeAttribute("data-no-loader");
            }
            document.addEventListener("input", syncBackLinkLoader);
            document.addEventListener("change", syncBackLinkLoader);
            backLink.addEventListener("click", function (e) {
                if (!formDirty()) return;
                e.preventDefault();
                var tujuan = backLink.getAttribute("href");
                Swal.fire({
                    title: "Tinggalkan halaman?",
                    html: "Data yang sudah diinput <strong>akan hilang</strong> karena belum disimpan.",
                    icon: "warning", showCancelButton: true,
                    confirmButtonColor: "#dc2626", cancelButtonColor: "#64748b",
                    confirmButtonText: "Ya, Tinggalkan", cancelButtonText: "Tetap di Sini",
                    reverseButtons: true,
                }).then(function (result) {
                    if (result.isConfirmed) {
                        window.__formSubmitting = true;
                        backLink.removeAttribute("data-no-loader");
                        window.location.href = tujuan;
                    }
                });
            });
        }
    })();
})();

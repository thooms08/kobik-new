(function () {
    "use strict";
    var CONFIG = {
        defaultDuration: 800,
        minDuration: 400,
        maxDuration: 4000,
        ratioFast: 0.6,
        stallAt: 85,
        hideDelay: 220,
        skipThreshold: 0,
    };
    var overlay, bar, spinnerEl, labelEl;
    function buildOverlay() {
        if (document.getElementById("sipendo-loader")) return;
        var style = document.createElement("style");
        style.id = "sipendo-loader-style";
        style.textContent = [
            "#sipendo-loader{",
            "  position:fixed;inset:0;",
            "  background:rgba(247,249,252,0.88);",
            "  backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px);",
            "  z-index:99999;",
            "  display:flex;flex-direction:column;",
            "  align-items:center;justify-content:center;gap:18px;",
            "  opacity:0;pointer-events:none;",
            "  transition:opacity 0.18s ease;",
            "}",
            "#sipendo-loader.visible{opacity:1;pointer-events:auto;}",
            "#sipendo-loader.hiding{opacity:0;}",
            "#sipendo-loader-track{",
            "  position:fixed;top:0;left:0;right:0;height:3px;",
            "  background:rgba(26,110,232,0.15);",
            "  z-index:100000;overflow:hidden;",
            "}",
            "#sipendo-loader-bar{",
            "  height:100%;",
            "  background:linear-gradient(90deg,#1a6ee8 0%,#5b9bff 100%);",
            "  width:0%;",
            "  transition:width 0.3s cubic-bezier(0.4,0,0.2,1);",
            "  border-radius:0 3px 3px 0;",
            "  box-shadow:0 0 8px rgba(26,110,232,0.6);",
            "}",
            "#sipendo-loader-spinner{",
            "  width:44px;height:44px;",
            "  border-radius:50%;",
            "  border:3.5px solid rgba(26,110,232,0.18);",
            "  border-top-color:#1a6ee8;",
            "  animation:sipendo-spin 0.75s linear infinite;",
            "}",
            "@keyframes sipendo-spin{to{transform:rotate(360deg)}}",
            "#sipendo-loader-label{",
            "  font-family:'Roboto',sans-serif;",
            "  font-size:0.82rem;font-weight:500;",
            "  color:#43474e;letter-spacing:0.2px;",
            "}",
        ].join("");
        document.head.appendChild(style);
        var track = document.createElement("div");
        track.id = "sipendo-loader-track";
        bar = document.createElement("div");
        bar.id = "sipendo-loader-bar";
        track.appendChild(bar);
        document.body.appendChild(track);
        overlay = document.createElement("div");
        overlay.id = "sipendo-loader";
        spinnerEl = document.createElement("div");
        spinnerEl.id = "sipendo-loader-spinner";
        labelEl = document.createElement("p");
        labelEl.id = "sipendo-loader-label";
        labelEl.textContent = "Memuat halaman...";
        overlay.appendChild(spinnerEl);
        overlay.appendChild(labelEl);
        document.body.appendChild(overlay);
    }
    function estimateDuration() {
        try {
            var perf = performance.getEntriesByType
                ? performance.getEntriesByType("navigation")[0]
                : performance.timing
                  ? {
                        loadEventEnd: performance.timing.loadEventEnd,
                        navigationStart: performance.timing.navigationStart,
                    }
                  : null;
            if (!perf) return CONFIG.defaultDuration;
            var loadEnd =
                perf.loadEventEnd ||
                (perf.navigationStart
                    ? performance.timing.loadEventEnd -
                      performance.timing.navigationStart
                    : 0);
            if (loadEnd <= 0) return CONFIG.defaultDuration;
            var est = Math.round(loadEnd * 1.1);
            return Math.max(
                CONFIG.minDuration,
                Math.min(CONFIG.maxDuration, est),
            );
        } catch (e) {
            return CONFIG.defaultDuration;
        }
    }
    var isVisible = false;
    var rafId = null;
    var startTime = null;
    var duration = CONFIG.defaultDuration;
    var currentWidth = 0;
    var stalled = false;

    function show(msg) {
        if (isVisible) return;
        isVisible = true;
        stalled = false;
        currentWidth = 0;
        duration = estimateDuration();
        startTime = performance.now();
        buildOverlay();
        if (labelEl) labelEl.textContent = msg || "Memuat halaman...";
        setBar(0);
        overlay.offsetHeight;
        overlay.classList.remove("hiding");
        overlay.classList.add("visible");
        animateProgress();
    }

    function hide() {
        if (!isVisible) return;
        isVisible = false;
        stalled = false;
        cancelAnimationFrame(rafId);
        setBar(100);
        setTimeout(function () {
            if (overlay) {
                overlay.classList.remove("visible");
                overlay.classList.add("hiding");
            }
            setTimeout(function () {
                if (overlay) overlay.classList.remove("hiding");
                setBar(0);
                currentWidth = 0;
            }, CONFIG.hideDelay + 50);
        }, CONFIG.hideDelay);
    }

    function setBar(pct) {
        if (bar) bar.style.width = Math.min(100, pct) + "%";
        currentWidth = pct;
    }

    function animateProgress() {
        rafId = requestAnimationFrame(function tick() {
            if (!isVisible) return;
            var elapsed = performance.now() - startTime;
            var phase1Duration = duration * CONFIG.ratioFast;
            var targetPct;
            if (elapsed <= phase1Duration) {
                targetPct = (elapsed / phase1Duration) * 70;
            } else {
                var phase2Elapsed = elapsed - phase1Duration;
                var phase2Duration = duration * (1 - CONFIG.ratioFast);
                var t = Math.min(phase2Elapsed / phase2Duration, 1);
                var ease = 1 - Math.pow(1 - t, 4);
                targetPct = 70 + ease * (CONFIG.stallAt - 70);
            }
            if (targetPct >= CONFIG.stallAt) {
                setBar(CONFIG.stallAt);
                stalled = true;
                return;
            }
            setBar(targetPct);
            rafId = requestAnimationFrame(tick);
        });
    }

    function shouldIntercept(anchor) {
        if (!anchor) return false;
        if (anchor.hasAttribute("data-no-loader")) return false;
        var href = anchor.getAttribute("href") || "";
        if (
            !href ||
            href.startsWith("#") ||
            href.startsWith("javascript:") ||
            href.startsWith("mailto:") ||
            href.startsWith("tel:")
        )
            return false;
        try {
            var url = new URL(href, window.location.href);
            if (url.origin !== window.location.origin) return false;
        } catch (e) {
            return false;
        }
        if (anchor.hasAttribute("download")) return false;
        if (anchor.target === "_blank") return false;

        return true;
    }
    document.addEventListener(
        "click",
        function (e) {
            var anchor = e.target.closest("a");
            if (!shouldIntercept(anchor)) return;
            if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
            show("Memuat halaman...");
        },
        true,
    );

    document.addEventListener(
        "submit",
        function (e) {
            var form = e.target;
            if (!form || form.id === "formLogout") {
                return;
            }
            if (form.dataset.noLoader) return;
            show("Menyimpan data...");
        },
        true,
    );

    document.addEventListener("DOMContentLoaded", function () {
        var btnLogout = document.getElementById("btnLogout");
        var formLogout = document.getElementById("formLogout");
        if (btnLogout && formLogout) {
            var origSubmit = formLogout.submit.bind(formLogout);
            formLogout.submit = function () {
                show("Keluar dari sistem...");
                setTimeout(origSubmit, 80);
            };
        }
    });

    window.addEventListener("load", function () {
        hide();
    });
    if (document.readyState === "complete") {
        hide();
    }

    window.addEventListener("pageshow", function (e) {
        if (e.persisted) {
            hide();
        }
    });

    window.addEventListener("popstate", function () {
        hide();
    });
})();

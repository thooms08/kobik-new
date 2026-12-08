document.addEventListener("DOMContentLoaded", function () {
    const redirectUrl = window.__KOBIK_INDEX_URL__ || "/";
    const duration = 5000;
    const intervalTime = 50;
    const totalSteps = duration / intervalTime;
    let currentStep = 0;
    const progressBar = document.getElementById("progress-bar");
    const loadingText = document.getElementById("loading-text");
    const statusMessages = [
        "Menginisialisasi sistem...",
        "Memuat komponen keamanan...",
        "Menghubungkan ke basis data...",
        "Memverifikasi modul layanan...",
        "Sistem siap digunakan.",
    ];
    const interval = setInterval(function () {
        currentStep++;
        const percentage = Math.min((currentStep / totalSteps) * 100, 100);
        progressBar.style.width = percentage + "%";
        progressBar.setAttribute("aria-valuenow", percentage);
        let statusIndex = Math.floor(
            (percentage / 100) * statusMessages.length,
        );
        if (statusIndex >= statusMessages.length)
            statusIndex = statusMessages.length - 1;
        loadingText.innerText =
            statusMessages[statusIndex] + " " + Math.floor(percentage) + "%";
        if (currentStep >= totalSteps) {
            clearInterval(interval);
            window.location.href = redirectUrl;
        }
    }, intervalTime);
});

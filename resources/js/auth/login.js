const togglePassword = document.getElementById ("togglePassword");
const passwordInput = document.getElementById("password");
const eyeIcon = document.getElementById("eyeIcon");
togglePassword.addEventListener("click", function () {
    const type =
        passwordInput.getAttribute("type") === "password" ? "text" : "password";
    passwordInput.setAttribute("type", type);
    if (type === "password") {
        eyeIcon.classList.remove("fa-eye-slash");
        eyeIcon.classList.add("fa-eye");
    } else {
        eyeIcon.classList.remove("fa-eye");
        eyeIcon.classList.add("fa-eye-slash");
    }
});
if (window.__KOBIK_LOGIN_ERROR__) {
    Swal.fire({
        icon: "error",
        title: "Gagal Login!",
        text: window.__KOBIK_LOGIN_ERROR__,
        confirmButtonColor: "#1A6EE8",
        confirmButtonText: "Coba Lagi",
    });
}

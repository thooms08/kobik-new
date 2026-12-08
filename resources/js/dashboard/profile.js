(function () {
    "use strict";
    if (!window.__KOBIK_PROFILE__ || !document.getElementById("formProfile"))
        return;

    const cfg = window.__KOBIK_PROFILE__;
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.content : "";

    const form = document.getElementById("formProfile");
    const btnSave = document.getElementById("btnSave");
    const alertBox = document.getElementById("alertBox");

    const inputName = document.getElementById("inputName");
    const inputUsername = document.getElementById("inputUsername");
    const inputEmail = document.getElementById("inputEmail");
    const inputPassword = document.getElementById("inputPassword");
    const inputConfirm = document.getElementById("inputPasswordConfirm");

    const hasSwal = () => typeof window.Swal !== "undefined";

    function setSaving(isSaving) {
        btnSave.disabled = isSaving;
    }

    function showAlert(type, message) {
        const wrap = document.createElement("div");
        wrap.className = `alert-m3 ${type}`;
        const icon = document.createElement("i");
        icon.className =
            type === "success"
                ? "fa-solid fa-circle-check"
                : "fa-solid fa-circle-exclamation";
        const span = document.createElement("span");
        span.textContent = message;
        wrap.append(icon, span);
        alertBox.replaceChildren(wrap);
        alertBox.style.display = "block";
        alertBox.scrollIntoView({ behavior: "smooth", block: "nearest" });
    }
    function clearAlert() {
        alertBox.style.display = "none";
        alertBox.replaceChildren();
    }

    function setFieldFeedback(input, feedbackEl, state, message) {
        input.classList.remove("field-ok", "field-error");
        feedbackEl.className = "field-feedback";
        feedbackEl.innerHTML = "";
        if (state === "ok") {
            input.classList.add("field-ok");
            feedbackEl.classList.add("ok");
            feedbackEl.innerHTML = `<i class="fa-solid fa-circle-check" style="font-size:.7rem;"></i> `;
        } else if (state === "error") {
            input.classList.add("field-error");
            feedbackEl.classList.add("error");
            feedbackEl.innerHTML = `<i class="fa-solid fa-circle-xmark" style="font-size:.7rem;"></i> `;
        } else if (state === "loading") {
            feedbackEl.classList.add("loading");
            feedbackEl.innerHTML = "";
        } else {
            return;
        }
        feedbackEl.append(document.createTextNode(message || ""));
    }

    function clearInlineErrors() {
        ["errName", "errUsername", "errEmail", "errPassword"].forEach((id) => {
            const el = document.getElementById(id);
            if (el) {
                el.style.display = "none";
                el.textContent = "";
            }
        });
        [inputName, inputUsername, inputEmail, inputPassword].forEach((el) =>
            el.classList.remove("field-error"),
        );
    }

    function setupAvailability({ input, feedbackId, url, param, key, label }) {
        const feedbackEl = document.getElementById(feedbackId);
        const state = { timer: null, status: null, seq: 0, pending: false };

        input.addEventListener("input", function () {
            clearTimeout(state.timer);
            state.seq++; 
            const mySeq = state.seq;
            const val = this.value.trim();

            if (!val) {
                setFieldFeedback(this, feedbackEl, "clear", "");
                state.status = null;
                state.pending = false;
                return;
            }
            if (val === cfg[key]) {
                setFieldFeedback(this, feedbackEl, "ok", `${label} tersedia.`);
                state.status = true;
                state.pending = false;
                return;
            }

            setFieldFeedback(this, feedbackEl, "loading", `Memeriksa ${key}...`);
            state.status = null;
            state.pending = true;

            state.timer = setTimeout(() => {
                fetch(
                    `${url}?${param}=${encodeURIComponent(val)}&exclude_id=${cfg.userId}`,
                    {
                        headers: {
                            "X-Requested-With": "XMLHttpRequest",
                            Accept: "application/json",
                        },
                    },
                )
                    .then((r) => r.json())
                    .then((data) => {
                        if (mySeq !== state.seq) return;
                        state.pending = false;
                        state.status = data.available;
                        setFieldFeedback(
                            input,
                            feedbackEl,
                            data.available ? "ok" : "error",
                            data.message,
                        );
                    })
                    .catch(() => {
                        if (mySeq !== state.seq) return;
                        state.pending = false;
                        state.status = null;
                        setFieldFeedback(input, feedbackEl, "clear", "");
                    });
            }, 500);
        });

        return state;
    }

    const usernameState = setupAvailability({
        input: inputUsername,
        feedbackId: "feedbackUsername",
        url: cfg.urlCheckUsername,
        param: "username",
        key: "username",
        label: "Username",
    });
    const emailState = setupAvailability({
        input: inputEmail,
        feedbackId: "feedbackEmail",
        url: cfg.urlCheckEmail,
        param: "email",
        key: "email",
        label: "Email",
    });

    function checkConfirm() {
        const feedbackEl = document.getElementById("feedbackConfirm");
        const pwd = inputPassword.value;
        const confirm = inputConfirm.value;
        if (!confirm) {
            setFieldFeedback(inputConfirm, feedbackEl, "clear", "");
            return;
        }
        if (pwd === confirm) {
            setFieldFeedback(inputConfirm, feedbackEl, "ok", "Password cocok.");
        } else {
            setFieldFeedback(
                inputConfirm,
                feedbackEl,
                "error",
                "Konfirmasi password tidak cocok.",
            );
        }
    }
    inputPassword.addEventListener("input", checkConfirm);
    inputConfirm.addEventListener("input", checkConfirm);

    function bindToggle(btnId, inputEl, iconId) {
        document.getElementById(btnId).addEventListener("click", function () {
            const isPassword = inputEl.type === "password";
            inputEl.type = isPassword ? "text" : "password";
            const icon = document.getElementById(iconId);
            icon.classList.toggle("fa-eye", !isPassword);
            icon.classList.toggle("fa-eye-slash", isPassword);
        });
    }
    bindToggle("togglePassword", inputPassword, "eyeIconPassword");
    bindToggle("togglePasswordConfirm", inputConfirm, "eyeIconConfirm");

    function handleSuccess(data) {
        document.getElementById("displayName").textContent = data.name;
        document.getElementById("avatarInitial").textContent = data.name
            .charAt(0)
            .toUpperCase();

        cfg.username = inputUsername.value.trim();
        cfg.email = inputEmail.value.trim();

        inputPassword.value = "";
        inputConfirm.value = "";
        setFieldFeedback(
            inputConfirm,
            document.getElementById("feedbackConfirm"),
            "clear",
            "",
        );
        clearAlert();

        document
            .querySelectorAll(".alert-m3.success:not(#alertBox *)")
            .forEach((el) => el.remove());

        if (hasSwal()) {
            Swal.fire({
                icon: "success",
                title: "Berhasil Disimpan",
                text: data.message,
                confirmButtonColor: "#1A6EE8",
                confirmButtonText: "Oke",
                timer: 3000,
                timerProgressBar: true,
            });
        } else {
            showAlert("success", data.message || "Profil berhasil disimpan.");
        }
    }

    function handleErrors(errors) {
        const map = {
            name: "errName",
            username: "errUsername",
            email: "errEmail",
            password: "errPassword",
        };
        Object.entries(errors).forEach(([field, messages]) => {
            const el = document.getElementById(map[field]);
            if (el) {
                el.textContent = messages[0];
                el.style.display = "flex";
            }
            const inputs = {
                name: inputName,
                username: inputUsername,
                email: inputEmail,
                password: inputPassword,
            };
            if (inputs[field]) inputs[field].classList.add("field-error");
        });
        showAlert(
            "error",
            "Terdapat kesalahan pada formulir. Periksa kembali isian Anda.",
        );
    }

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        if (btnSave.disabled) return;

        clearAlert();
        clearInlineErrors();

        if (usernameState.pending || emailState.pending) {
            showAlert(
                "error",
                "Pengecekan username/email masih berjalan. Coba lagi sebentar.",
            );
            return;
        }
        if (usernameState.status === false) {
            setFieldFeedback(
                inputUsername,
                document.getElementById("feedbackUsername"),
                "error",
                "Username sudah digunakan akun lain.",
            );
            inputUsername.focus();
            return;
        }
        if (emailState.status === false) {
            setFieldFeedback(
                inputEmail,
                document.getElementById("feedbackEmail"),
                "error",
                "Email sudah digunakan akun lain.",
            );
            inputEmail.focus();
            return;
        }
        if (inputPassword.value && inputPassword.value !== inputConfirm.value) {
            setFieldFeedback(
                inputConfirm,
                document.getElementById("feedbackConfirm"),
                "error",
                "Konfirmasi password tidak cocok.",
            );
            inputConfirm.focus();
            return;
        }

        setSaving(true);

        const formData = new FormData(form);
        formData.set("_method", "PUT");

        fetch(cfg.urlUpdate, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
            body: formData,
        })
            .then((r) =>
                r
                    .json()
                    .catch(() => ({
                        success: false,
                        message: `Respons server tidak valid (${r.status}).`,
                    })),
            )
            .then((data) => {
                setSaving(false);

                if (data.success) {
                    handleSuccess(data);
                } else if (data.errors) {
                    handleErrors(data.errors);
                } else {
                    showAlert(
                        "error",
                        data.message || "Terjadi kesalahan. Coba lagi.",
                    );
                }
            })
            .catch(() => {
                setSaving(false);
                showAlert(
                    "error",
                    "Terjadi kesalahan jaringan. Periksa koneksi Anda.",
                );
            });
    });
})();
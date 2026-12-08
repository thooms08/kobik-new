(function () {
    "use strict";
    if (!document.getElementById("inputSearch")) return;
    let activeTab = "active";
    let searchTimer = null;
    const urlSearch = window.__KOBIK_STAFF_URLS__.search;
    const urlStore = window.__KOBIK_STAFF_URLS__.store;
    const urlCheckUsername = window.__KOBIK_STAFF_URLS__.checkUsername;
    const urlCheckEmail = window.__KOBIK_STAFF_URLS__.checkEmail;
    const csrfToken =
        document.querySelector('meta[name="csrf-token"]')?.content ?? "";
    let timerTambahUsername = null;
    let timerTambahEmail = null;
    let timerEditUsername = null;
    let timerEditEmail = null;
    let statusTambahUsername = null;
    let statusTambahEmail = null;
    let statusEditUsername = null;
    let statusEditEmail = null;

    function urlShow(id) {
        return `/staff/${id}`;
    }

    function urlUpdate(id) {
        return `/staff/${id}`;
    }

    function urlDestroy(id) {
        return `/staff/${id}`;
    }

    function setFieldFeedback(inputId, ikonId, feedbackId, available, message) {
        const input = document.getElementById(inputId);
        const ikon = document.getElementById(ikonId);
        const feedback = document.getElementById(feedbackId);
        if (!input) return;
        input.classList.remove("is-valid", "is-invalid");
        if (ikon) ikon.innerHTML = "";
        if (feedback) {
            feedback.textContent = "";
            feedback.classList.add("d-none");
        }
        if (available === true) {
            input.classList.add("is-valid");
            if (ikon)
                ikon.innerHTML =
                    '<i class="fa-solid fa-circle-check text-success"></i>';
            if (feedback) {
                feedback.textContent = message;
                feedback.className = "form-text text-success";
            }
        } else if (available === false) {
            input.classList.add("is-invalid");
            if (ikon)
                ikon.innerHTML =
                    '<i class="fa-solid fa-circle-xmark text-danger"></i>';
            if (feedback) {
                feedback.textContent = message;
                feedback.className = "form-text text-danger";
            }
        } else {
            if (ikon)
                ikon.innerHTML =
                    '<span class="spinner-border spinner-border-sm text-secondary"></span>';
        }
    }

    function clearFieldFeedback(inputId, ikonId, feedbackId) {
        const input = document.getElementById(inputId);
        const ikon = document.getElementById(ikonId);
        const feedback = document.getElementById(feedbackId);
        if (input) input.classList.remove("is-valid", "is-invalid");
        if (ikon) ikon.innerHTML = "";
        if (feedback) {
            feedback.textContent = "";
            feedback.classList.add("d-none");
        }
    }

    function pollingCheck(url, params, inputId, ikonId, feedbackId, onResult) {
        setFieldFeedback(inputId, ikonId, feedbackId, null, "");
        const query = new URLSearchParams(params);
        fetch(`${url}?${query}`, {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
        })
            .then((res) => res.json())
            .then((data) => {
                setFieldFeedback(
                    inputId,
                    ikonId,
                    feedbackId,
                    data.available,
                    data.message,
                );
                if (onResult) onResult(data.available);
            })
            .catch(() => {
                clearFieldFeedback(inputId, ikonId, feedbackId);
                if (onResult) onResult(null);
            });
    }

    function cekKonfirmasiPassword(passwordId, confirmId, feedbackId) {
        const pwd = document.getElementById(passwordId)?.value ?? "";
        const confirm = document.getElementById(confirmId);
        const feedback = document.getElementById(feedbackId);
        if (!confirm || !feedback) return;
        const confirmVal = confirm.value;
        confirm.classList.remove("is-valid", "is-invalid");
        feedback.classList.add("d-none");
        feedback.textContent = "";
        if (confirmVal === "") return;
        if (pwd === confirmVal) {
            confirm.classList.add("is-valid");
            feedback.textContent = "Password cocok.";
            feedback.className = "form-text text-success";
        } else {
            confirm.classList.add("is-invalid");
            feedback.textContent = "Konfirmasi password tidak cocok.";
            feedback.className = "form-text text-danger";
        }
    }

    function clearErrors(formId) {
        document
            .querySelectorAll(
                `#${formId} .form-control, #${formId} .form-select`,
            )
            .forEach((el) => {
                el.classList.remove("is-invalid", "is-valid");
            });
        document.querySelectorAll(`#${formId} .invalid-feedback`).forEach((el) => {
            el.textContent = "";
        });
    }

    function setErrors(errors, prefix) {
        Object.entries(errors).forEach(([field, messages]) => {
            const key = prefix + field.charAt(0).toUpperCase() + field.slice(1);
            const input = document.getElementById(key);
            const errEl = document.getElementById(
                "err" +
                prefix.charAt(0).toUpperCase() +
                prefix.slice(1) +
                field.charAt(0).toUpperCase() +
                field.slice(1),
            );
            if (input) input.classList.add("is-invalid");
            if (errEl) errEl.textContent = messages[0];
        });
    }

    function muatTabel() {
        const keyword = document.getElementById("inputSearch").value;
        const params = new URLSearchParams({ tab: activeTab, search: keyword });

        fetch(`${urlSearch}?${params}`, {
            headers: { "X-Requested-With": "XMLHttpRequest" },
        })
            .then((res) => res.text())
            .then((html) => {
                document.getElementById("tabelStaff").innerHTML = html;
                bindTabelEvents();
            })
            .catch(() => {
                document.getElementById("tabelStaff").innerHTML =
                    '<div class="alert alert-danger">Gagal memuat data. Coba muat ulang halaman.</div>';
            });
    }

    function bindTabelEvents() {
        document.querySelectorAll(".btn-edit-staff").forEach((btn) => {
            btn.addEventListener("click", function () {
                bukaModalEdit(this.dataset.id);
            });
        });
        document.querySelectorAll(".btn-hapus-staff").forEach((btn) => {
            btn.addEventListener("click", function () {
                konfirmasiHapus(this.dataset.id, this.dataset.nama);
            });
        });
    }

    document.querySelectorAll("#tabStatus .nav-link").forEach((tab) => {
        tab.addEventListener("click", function () {
            document
                .querySelectorAll("#tabStatus .nav-link")
                .forEach((t) => t.classList.remove("active"));
            this.classList.add("active");
            activeTab = this.dataset.tab;
            muatTabel();
        });
    });

    document.getElementById("inputSearch").addEventListener("input", function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(muatTabel, 350);
    });

    document.getElementById("btnTambahAkun").addEventListener("click", function () {
        clearErrors("formTambah");
        clearFieldFeedback(
            "tambahUsername",
            "ikonTambahUsername",
            "feedbackTambahUsername",
        );
        clearFieldFeedback(
            "tambahEmail",
            "ikonTambahEmail",
            "feedbackTambahEmail",
        );
        clearFieldFeedback(
            "tambahPasswordConfirm",
            null,
            "feedbackTambahPasswordConfirm",
        );
        statusTambahUsername = null;
        statusTambahEmail = null;
        document.getElementById("formTambah").reset();
        new bootstrap.Modal(document.getElementById("modalTambah")).show();
    });

    document.getElementById("tambahUsername").addEventListener("input", function () {
        clearTimeout(timerTambahUsername);
        const val = this.value.trim();
        if (val === "") {
            clearFieldFeedback(
                "tambahUsername",
                "ikonTambahUsername",
                "feedbackTambahUsername",
            );
            statusTambahUsername = null;
            return;
        }
        timerTambahUsername = setTimeout(() => {
            pollingCheck(
                urlCheckUsername,
                { username: val },
                "tambahUsername",
                "ikonTambahUsername",
                "feedbackTambahUsername",
                (available) => {
                    statusTambahUsername = available;
                },
            );
        }, 500);
    });

    document.getElementById("tambahEmail").addEventListener("input", function () {
        clearTimeout(timerTambahEmail);
        const val = this.value.trim();
        if (val === "") {
            clearFieldFeedback(
                "tambahEmail",
                "ikonTambahEmail",
                "feedbackTambahEmail",
            );
            statusTambahEmail = null;
            return;
        }
        timerTambahEmail = setTimeout(() => {
            pollingCheck(
                urlCheckEmail,
                { email: val },
                "tambahEmail",
                "ikonTambahEmail",
                "feedbackTambahEmail",
                (available) => {
                    statusTambahEmail = available;
                },
            );
        }, 500);
    });
    ["tambahPassword", "tambahPasswordConfirm"].forEach((id) => {
        document.getElementById(id)?.addEventListener("input", function () {
            cekKonfirmasiPassword(
                "tambahPassword",
                "tambahPasswordConfirm",
                "feedbackTambahPasswordConfirm",
            );
        });
    });

    document.getElementById("formTambah").addEventListener("submit", function (e) {
        e.preventDefault();
        clearErrors("formTambah");
        if (statusTambahUsername === false) {
            document
                .getElementById("tambahUsername")
                .classList.add("is-invalid");
            document.getElementById("errTambahUsername").textContent =
                "Username sudah digunakan.";
            return;
        }
        if (statusTambahEmail === false) {
            document
                .getElementById("tambahEmail")
                .classList.add("is-invalid");
            document.getElementById("errTambahEmail").textContent =
                "Email sudah digunakan.";
            return;
        }
        const spinner = document.getElementById("spinnerTambah");
        const btnSimpan = document.getElementById("btnSimpanTambah");
        spinner.classList.remove("d-none");
        btnSimpan.disabled = true;
        const formData = new FormData(this);
        fetch(urlStore, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
            body: formData,
        })
            .then((res) => res.json())
            .then((data) => {
                spinner.classList.add("d-none");
                btnSimpan.disabled = false;

                if (data.success) {
                    bootstrap.Modal.getInstance(
                        document.getElementById("modalTambah"),
                    ).hide();
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: data.message,
                        confirmButtonColor: "#0d6efd",
                    });
                    muatTabel();
                } else if (data.errors) {
                    setErrors(data.errors, "tambah");
                }
            })
            .catch(() => {
                spinner.classList.add("d-none");
                btnSimpan.disabled = false;
                Swal.fire({
                    icon: "error",
                    title: "Kesalahan",
                    text: "Terjadi kesalahan. Coba lagi.",
                });
            });
    });

    function bukaModalEdit(userId) {
        clearErrors("formEdit");
        clearFieldFeedback(
            "editUsername",
            "ikonEditUsername",
            "feedbackEditUsername",
        );
        clearFieldFeedback("editEmail", "ikonEditEmail", "feedbackEditEmail");
        clearFieldFeedback(
            "editPasswordConfirm",
            null,
            "feedbackEditPasswordConfirm",
        );
        statusEditUsername = null;
        statusEditEmail = null;
        document.getElementById("formEdit").reset();
        fetch(urlShow(userId), {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
        })
            .then((res) => res.json())
            .then((data) => {
                if (!data.success) {
                    Swal.fire({
                        icon: "error",
                        title: "Kesalahan",
                        text: data.message,
                    });
                    return;
                }
                const d = data.data;
                document.getElementById("editUserId").value = d.id;
                document.getElementById("editNama").value = d.name;
                document.getElementById("editUsername").value = d.username;
                document.getElementById("editEmail").value = d.email;
                document.getElementById("editStatus").value = d.status;
                document.getElementById("previewNama").textContent = d.name;
                document.getElementById("previewEmail").textContent = d.email;

                new bootstrap.Modal(
                    document.getElementById("modalEdit"),
                ).show();
            })
            .catch(() => {
                Swal.fire({
                    icon: "error",
                    title: "Kesalahan",
                    text: "Gagal memuat data staff.",
                });
            });
    }

    document.getElementById("editUsername").addEventListener("input", function () {
        clearTimeout(timerEditUsername);
        const val = this.value.trim();
        const excludeId = document.getElementById("editUserId").value;
        if (val === "") {
            clearFieldFeedback(
                "editUsername",
                "ikonEditUsername",
                "feedbackEditUsername",
            );
            statusEditUsername = null;
            return;
        }
        timerEditUsername = setTimeout(() => {
            pollingCheck(
                urlCheckUsername,
                { username: val, exclude_id: excludeId },
                "editUsername",
                "ikonEditUsername",
                "feedbackEditUsername",
                (available) => {
                    statusEditUsername = available;
                },
            );
        }, 500);
    });

    document.getElementById("editEmail").addEventListener("input", function () {
        clearTimeout(timerEditEmail);
        const val = this.value.trim();
        const excludeId = document.getElementById("editUserId").value;
        if (val === "") {
            clearFieldFeedback(
                "editEmail",
                "ikonEditEmail",
                "feedbackEditEmail",
            );
            statusEditEmail = null;
            return;
        }
        timerEditEmail = setTimeout(() => {
            pollingCheck(
                urlCheckEmail,
                { email: val, exclude_id: excludeId },
                "editEmail",
                "ikonEditEmail",
                "feedbackEditEmail",
                (available) => {
                    statusEditEmail = available;
                },
            );
        }, 500);
    });

    ["editPassword", "editPasswordConfirm"].forEach((id) => {
        document.getElementById(id)?.addEventListener("input", function () {
            if (document.getElementById("editPassword").value !== "") {
                cekKonfirmasiPassword(
                    "editPassword",
                    "editPasswordConfirm",
                    "feedbackEditPasswordConfirm",
                );
            } else {
                clearFieldFeedback(
                    "editPasswordConfirm",
                    null,
                    "feedbackEditPasswordConfirm",
                );
            }
        });
    });

    document.getElementById("formEdit").addEventListener("submit", function (e) {
        e.preventDefault();
        clearErrors("formEdit");
        if (statusEditUsername === false) {
            document
                .getElementById("editUsername")
                .classList.add("is-invalid");
            document.getElementById("errEditUsername").textContent =
                "Username sudah digunakan.";
            return;
        }
        if (statusEditEmail === false) {
            document
                .getElementById("editEmail")
                .classList.add("is-invalid");
            document.getElementById("errEditEmail").textContent =
                "Email sudah digunakan.";
            return;
        }
        const userId = document.getElementById("editUserId").value;
        const spinner = document.getElementById("spinnerEdit");
        const btnSimpan = document.getElementById("btnSimpanEdit");
        spinner.classList.remove("d-none");
        btnSimpan.disabled = true;
        const formData = new FormData(this);
        formData.append("_method", "PUT");
        fetch(urlUpdate(userId), {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": csrfToken,
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
            body: formData,
        })
            .then((res) => res.json())
            .then((data) => {
                spinner.classList.add("d-none");
                btnSimpan.disabled = false;

                if (data.success) {
                    bootstrap.Modal.getInstance(
                        document.getElementById("modalEdit"),
                    ).hide();
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: data.message,
                        confirmButtonColor: "#0d6efd",
                    });
                    muatTabel();
                } else if (data.errors) {
                    setErrors(data.errors, "edit");
                }
            })
            .catch(() => {
                spinner.classList.add("d-none");
                btnSimpan.disabled = false;
                Swal.fire({
                    icon: "error",
                    title: "Kesalahan",
                    text: "Terjadi kesalahan. Coba lagi.",
                });
            });
    });

    function konfirmasiHapus(userId, namaSta) {
        Swal.fire({
            icon: "warning",
            title: "Hapus Akun Staff",
            text: `Akun "${namaSta}" akan dihapus. Tindakan ini dapat dipulihkan.`,
            showCancelButton: true,
            confirmButtonColor: "#dc3545",
            cancelButtonColor: "#6c757d",
            confirmButtonText: "Ya, Hapus",
            cancelButtonText: "Batal",
        }).then((result) => {
            if (!result.isConfirmed) return;
            fetch(urlDestroy(userId), {
                method: "POST",
                headers: {
                    "X-CSRF-TOKEN": csrfToken,
                    "X-Requested-With": "XMLHttpRequest",
                    Accept: "application/json",
                    "Content-Type": "application/x-www-form-urlencoded",
                },
                body: "_method=DELETE",
            })
                .then((res) => res.json())
                .then((data) => {
                    if (data.success) {
                        Swal.fire({
                            icon: "success",
                            title: "Berhasil",
                            text: data.message,
                            confirmButtonColor: "#0d6efd",
                        });
                        muatTabel();
                    } else {
                        Swal.fire({
                            icon: "error",
                            title: "Gagal",
                            text: data.message,
                        });
                    }
                })
                .catch(() => {
                    Swal.fire({
                        icon: "error",
                        title: "Kesalahan",
                        text: "Terjadi kesalahan. Coba lagi.",
                    });
                });
        });
    }

    document.querySelectorAll(".toggle-password").forEach((btn) => {
        btn.addEventListener("click", function () {
            const input = document.getElementById(this.dataset.target);
            const icon = this.querySelector("i");
            if (input.type === "password") {
                input.type = "text";
                icon.classList.replace("fa-eye", "fa-eye-slash");
            } else {
                input.type = "password";
                icon.classList.replace("fa-eye-slash", "fa-eye");
            }
        });
    });
    muatTabel();
})();

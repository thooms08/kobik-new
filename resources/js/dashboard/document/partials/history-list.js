(function () {
    var btnLihat = document.getElementById('btnLihatSemua');
    if (btnLihat) {
        btnLihat.addEventListener('click', function () {
            document.querySelectorAll('.history-row-hidden').forEach(function (row) {
                row.classList.remove('history-row-hidden');
                row.classList.add('row-animate');
            });
            btnLihat.style.display = 'none';
        });
    }

    document.querySelectorAll('.btn-konfirmasi-hapus').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var formId = btn.getAttribute('data-form-id');
            var label = btn.getAttribute('data-label');
            var jenis = btn.getAttribute('data-jenis');

            var modalEl = btn.closest('.modal');
            if (modalEl) {
                var bsModal = bootstrap.Modal.getInstance(modalEl);
                if (bsModal) bsModal.hide();
            }

            Swal.fire({
                title: 'Hapus ' + jenis + '?',
                html: '<strong>' + label + '</strong> akan dihapus permanen beserta semua data terkait.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then(function (result) {
                if (result.isConfirmed) {
                    document.getElementById(formId).submit();
                }
            });
        });
    });
})();
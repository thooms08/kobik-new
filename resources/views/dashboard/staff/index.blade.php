@extends('dashboard.layouts.app')

@section('title', 'Akun Staff')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h5 class="fw-bold mb-1">Manajemen Akun Staff</h5>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">Kelola akun staff yang dapat mengakses sistem.</p>
        </div>
        <button class="btn btn-primary d-flex align-items-center gap-2" id="btnTambahAkun">
            <i class="fa-solid fa-plus"></i> Akun
        </button>
    </div>

    <!-- Tab Aktif / Non-Aktif -->
    <ul class="nav nav-tabs mb-3" id="tabStatus">
        <li class="nav-item">
            <button class="nav-link active" data-tab="active">
                <i class="fa-solid fa-circle-check me-1 text-success"></i> Aktif
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-tab="non-active">
                <i class="fa-solid fa-circle-xmark me-1 text-danger"></i> Non-Aktif
            </button>
        </li>
    </ul>

    <!-- Pencarian -->
    <div class="mb-3">
        <div class="input-group" style="max-width: 380px;">
            <span class="input-group-text bg-white border-end-0">
                <i class="fa-solid fa-magnifying-glass text-muted"></i>
            </span>
            <input type="text" id="inputSearch" class="form-control border-start-0"
                placeholder="Cari nama, username, atau email...">
        </div>
    </div>

    <!-- Area Tabel -->
    <div id="tabelStaff">
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Memuat...</span>
            </div>
        </div>
    </div>


    <!-- Modal Tambah Akun -->
    <div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="labelModalTambah" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="labelModalTambah">
                        <i class="fa-solid fa-user-plus me-2"></i> Tambah Akun Staff
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form id="formTambah" novalidate>
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="tambahNama" class="form-label fw-semibold">Nama Lengkap <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="tambahNama" name="name"
                                placeholder="Masukkan nama lengkap">
                            <div class="invalid-feedback" id="errTambahNama"></div>
                        </div>
                        <div class="mb-3">
                            <label for="tambahUsername" class="form-label fw-semibold">Username <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="tambahUsername" name="username"
                                    placeholder="Masukkan username">
                                <span class="input-group-text bg-white" id="ikonTambahUsername"></span>
                            </div>
                            <div class="form-text d-none" id="feedbackTambahUsername"></div>
                            <div class="invalid-feedback" id="errTambahUsername"></div>
                        </div>
                        <div class="mb-3">
                            <label for="tambahEmail" class="form-label fw-semibold">Email <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="email" class="form-control" id="tambahEmail" name="email"
                                    placeholder="Masukkan alamat email">
                                <span class="input-group-text bg-white" id="ikonTambahEmail"></span>
                            </div>
                            <div class="form-text d-none" id="feedbackTambahEmail"></div>
                            <div class="invalid-feedback" id="errTambahEmail"></div>
                        </div>
                        <div class="mb-3">
                            <label for="tambahPassword" class="form-label fw-semibold">Password <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="tambahPassword" name="password"
                                    placeholder="Minimal 8 karakter">
                                <button class="btn btn-outline-secondary toggle-password" type="button"
                                    data-target="tambahPassword">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback d-block" id="errTambahPassword"></div>
                        </div>
                        <div class="mb-3">
                            <label for="tambahPasswordConfirm" class="form-label fw-semibold">Konfirmasi Password <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="tambahPasswordConfirm"
                                    name="password_confirmation" placeholder="Ulangi password">
                                <button class="btn btn-outline-secondary toggle-password" type="button"
                                    data-target="tambahPasswordConfirm">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text d-none" id="feedbackTambahPasswordConfirm"></div>
                            <div class="invalid-feedback d-block" id="errTambahPasswordConfirm"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="btnSimpanTambah">
                            <span class="spinner-border spinner-border-sm d-none me-1" id="spinnerTambah"></span>
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Akun -->
    <div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="labelModalEdit" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="labelModalEdit">
                        <i class="fa-solid fa-user-pen me-2"></i> Edit Akun Staff
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form id="formEdit" novalidate>
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="editUserId">
                    <div class="modal-body">
                        <div class="alert alert-light border d-flex align-items-center gap-3 mb-4 p-3">
                            <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width: 44px; height: 44px; font-size: 1.3rem;">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <div>
                                <div class="fw-bold" id="previewNama">-</div>
                                <div class="text-muted" style="font-size:0.85rem;" id="previewEmail">-</div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editNama" class="form-label fw-semibold">Nama Lengkap <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="editNama" name="name">
                            <div class="invalid-feedback" id="errEditNama"></div>
                        </div>
                        <div class="mb-3">
                            <label for="editUsername" class="form-label fw-semibold">Username <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="editUsername" name="username">
                                <span class="input-group-text bg-white" id="ikonEditUsername"></span>
                            </div>
                            <div class="form-text d-none" id="feedbackEditUsername"></div>
                            <div class="invalid-feedback" id="errEditUsername"></div>
                        </div>
                        <div class="mb-3">
                            <label for="editEmail" class="form-label fw-semibold">Email <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="email" class="form-control" id="editEmail" name="email">
                                <span class="input-group-text bg-white" id="ikonEditEmail"></span>
                            </div>
                            <div class="form-text d-none" id="feedbackEditEmail"></div>
                            <div class="invalid-feedback" id="errEditEmail"></div>
                        </div>
                        <div class="mb-3">
                            <label for="editStatus" class="form-label fw-semibold">Status <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" id="editStatus" name="status">
                                <option value="active">Aktif</option>
                                <option value="non-active">Non-Aktif</option>
                            </select>
                            <div class="invalid-feedback" id="errEditStatus"></div>
                        </div>
                        <hr>
                        <p class="text-muted mb-3" style="font-size: 0.85rem;">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            Kosongkan kolom password jika tidak ingin menggantinya.
                        </p>
                        <div class="mb-3">
                            <label for="editPassword" class="form-label fw-semibold">Password Baru</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="editPassword" name="password"
                                    placeholder="Minimal 8 karakter">
                                <button class="btn btn-outline-secondary toggle-password" type="button"
                                    data-target="editPassword">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback d-block" id="errEditPassword"></div>
                        </div>
                        <div class="mb-3">
                            <label for="editPasswordConfirm" class="form-label fw-semibold">Konfirmasi Password
                                Baru</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="editPasswordConfirm"
                                    name="password_confirmation" placeholder="Ulangi password baru">
                                <button class="btn btn-outline-secondary toggle-password" type="button"
                                    data-target="editPasswordConfirm">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text d-none" id="feedbackEditPasswordConfirm"></div>
                            <div class="invalid-feedback d-block" id="errEditPasswordConfirm"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning" id="btnSimpanEdit">
                            <span class="spinner-border spinner-border-sm d-none me-1" id="spinnerEdit"></span>
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.__KOBIK_STAFF_URLS__ = {
            search: "{{ route('staff.search') }}",
            store: "{{ route('staff.store') }}",
            checkUsername: "{{ route('staff.checkUsername') }}",
            checkEmail: "{{ route('staff.checkEmail') }}"
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush

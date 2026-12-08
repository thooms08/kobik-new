@extends('dashboard.layouts.app')

@section('title', 'Profil Saya')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6 col-xl-5">
            @if (session('success'))
                <div class="alert-m3 success mb-4">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            <div id="alertBox" style="display:none;"></div>
            <div class="profile-card">
                {{-- Header strip --}}
                <div class="profile-card-header">
                    <div class="profile-avatar-wrap">
                        <div class="profile-avatar" id="avatarInitial">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="profile-name" id="displayName">{{ $user->name }}</div>
                    <div class="profile-role-chip">
                        <i class="fa-solid fa-shield-halved" style="font-size:0.65rem;"></i>
                        Administrator
                    </div>

                    <div class="profile-divider"></div>

                    <form id="formProfile" novalidate>
                        @csrf
                        @method('PUT')
                        <div class="section-label">Informasi Akun</div>
                        <div class="m3-field">
                            <label for="inputName">Nama Lengkap <span style="color:var(--md-error)">*</span></label>
                            <div class="field-wrap">
                                <input type="text" id="inputName" name="name" value="{{ $user->name }}"
                                    placeholder="Masukkan nama lengkap" autocomplete="name">
                            </div>
                            <div class="field-feedback error" id="errName" style="display:none;"></div>
                        </div>
                        <div class="m3-field">
                            <label for="inputUsername">Username <span style="color:var(--md-error)">*</span></label>
                            <div class="field-wrap">
                                <input type="text" id="inputUsername" name="username" value="{{ $user->username }}"
                                    placeholder="Masukkan username" autocomplete="username">
                            </div>
                            <div class="field-feedback" id="feedbackUsername"></div>
                            <div class="field-feedback error" id="errUsername" style="display:none;"></div>
                        </div>
                        <div class="m3-field">
                            <label for="inputEmail">Email <span style="color:var(--md-error)">*</span></label>
                            <div class="field-wrap">
                                <input type="email" id="inputEmail" name="email" value="{{ $user->email }}"
                                    placeholder="Masukkan alamat email" autocomplete="email">
                            </div>
                            <div class="field-feedback" id="feedbackEmail"></div>
                            <div class="field-feedback error" id="errEmail" style="display:none;"></div>
                        </div>
                        <div class="profile-divider" style="margin-top:24px;"></div>
                        <div class="section-label">Ganti Password <span
                                style="font-weight:400;text-transform:none;letter-spacing:0;font-size:0.74rem;">(kosongkan
                                jika tidak ingin mengubah)</span></div>
                        <div class="m3-field">
                            <label for="inputPassword">Password Baru</label>
                            <div class="field-wrap">
                                <input type="password" id="inputPassword" name="password" class="has-trailing"
                                    placeholder="Minimal 8 karakter" autocomplete="new-password">
                                <button type="button" class="trailing-icon" id="togglePassword"
                                    aria-label="Tampilkan password">
                                    <i class="fa-regular fa-eye" id="eyeIconPassword"></i>
                                </button>
                            </div>
                            <div class="field-feedback error" id="errPassword" style="display:none;"></div>
                        </div>
                        <div class="m3-field">
                            <label for="inputPasswordConfirm">Konfirmasi Password Baru</label>
                            <div class="field-wrap">
                                <input type="password" id="inputPasswordConfirm" name="password_confirmation"
                                    class="has-trailing" placeholder="Ulangi password baru" autocomplete="new-password">
                                <button type="button" class="trailing-icon" id="togglePasswordConfirm"
                                    aria-label="Tampilkan konfirmasi">
                                    <i class="fa-regular fa-eye" id="eyeIconConfirm"></i>
                                </button>
                            </div>
                            <div class="field-feedback" id="feedbackConfirm"></div>
                        </div>

                        <button type="submit" class="btn-save-profile" id="btnSave">
                            <span class="spinner-border spinner-border-sm d-none" id="spinnerSave"></span>
                            <i class="fa-solid fa-floppy-disk" id="iconSave"></i>
                            <span>Simpan Perubahan</span>
                        </button>

                    </form>
                </div>
            </div>

        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.__KOBIK_PROFILE__ = {
            urlUpdate: "{{ route('profile.update') }}",
            urlCheckUsername: "{{ route('staff.checkUsername') }}",
            urlCheckEmail: "{{ route('staff.checkEmail') }}",
            userId: "{{ $user->id }}",
            username: @json($user->username),
            email: @json($user->email)
        };
    </script>
@endpush

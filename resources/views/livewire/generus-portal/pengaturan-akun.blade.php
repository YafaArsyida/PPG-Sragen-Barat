<div>
    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Pengaturan Akun</h5>
            <div class="text-muted fs-13">Kelola username dan password akun portal Anda.</div>
        </div>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
            <i class="ri-settings-3-line me-1"></i>Akun
        </span>
    </div>

    @if($mustChangePassword)
    <div class="alert alert-warning border-0 rounded-4 d-flex align-items-start mb-3">
        <div class="me-3 fs-3"><i class="ri-lock-password-line"></i></div>
        <div>
            <div class="fw-semibold mb-1">Wajib mengganti password</div>
            <small class="text-muted">
                Akun ini masih menggunakan password sementara <strong>123456</strong>. Ganti password
                terlebih dahulu sebelum menggunakan fitur portal lainnya.
            </small>
        </div>
    </div>
    @endif

    @if(! $mustChangePassword)
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-header bg-white border-0 p-3">
            <div class="d-flex align-items-center gap-2">
                <div class="avatar-xs">
                    <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                        <i class="ri-user-3-line"></i>
                    </div>
                </div>
                <div>
                    <h6 class="fw-bold mb-0">Ubah Username</h6>
                    <small class="text-muted">Username digunakan untuk login ke portal.</small>
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            @if($usernameSuccessMessage)
            <div class="alert alert-success border-0 rounded-3 py-2 mb-3">
                <i class="ri-checkbox-circle-line me-1"></i>{{ $usernameSuccessMessage }}
            </div>
            @endif

            <form wire:submit.prevent="updateUsername">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Username</label>
                    <input type="text" class="form-control @error('username') is-invalid @enderror"
                        wire:model.defer="username" placeholder="Masukkan username" autocomplete="username">
                    @error('username')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted fs-12">
                        Gunakan huruf, angka, titik, garis bawah, atau tanda hubung. Spasi akan diubah menjadi titik.
                    </small>
                </div>
                <button type="submit" class="btn btn-primary rounded-pill px-4"
                    wire:loading.attr="disabled" wire:target="updateUsername">
                    <span wire:loading.remove wire:target="updateUsername">
                        <i class="ri-save-3-line me-1"></i>Simpan Username
                    </span>
                    <span wire:loading wire:target="updateUsername">
                        <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyimpan...
                    </span>
                </button>
            </form>
        </div>
    </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 p-3">
            <div class="d-flex align-items-center gap-2">
                <div class="avatar-xs">
                    <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                        <i class="ri-lock-password-line"></i>
                    </div>
                </div>
                <div>
                    <h6 class="fw-bold mb-0">Ubah Password</h6>
                    <small class="text-muted">
                        {{ $mustChangePassword ? 'Wajib dilakukan sebelum melanjutkan ke portal.' : 'Masukkan password lama untuk mengonfirmasi perubahan.' }}
                    </small>
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            @if($passwordSuccessMessage)
            <div class="alert alert-success border-0 rounded-3 py-2 mb-3">
                <i class="ri-checkbox-circle-line me-1"></i>{{ $passwordSuccessMessage }}
            </div>
            @endif

            <form wire:submit.prevent="updatePassword">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password Lama</label>
                    <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                        wire:model.defer="current_password" placeholder="Masukkan password lama"
                        autocomplete="current-password">
                    @error('current_password')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password Baru</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                        wire:model.defer="password" placeholder="Minimal 6 karakter"
                        autocomplete="new-password">
                    @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Konfirmasi Password Baru</label>
                    <input type="password" class="form-control" wire:model.defer="password_confirmation"
                        placeholder="Ulangi password baru" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary rounded-pill px-4"
                    wire:loading.attr="disabled" wire:target="updatePassword">
                    <span wire:loading.remove wire:target="updatePassword">
                        <i class="ri-shield-keyhole-line me-1"></i>Simpan Password
                    </span>
                    <span wire:loading wire:target="updatePassword">
                        <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyimpan...
                    </span>
                </button>
            </form>
        </div>
    </div>
</div>

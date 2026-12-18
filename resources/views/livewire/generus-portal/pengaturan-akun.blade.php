<div>
    <div class="portal-page-head">
        <div>
            <h5 class="portal-page-title">Pengaturan Akun</h5>
            <div class="portal-page-subtitle">Kelola username dan keamanan akun portal Anda.</div>
        </div>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
            <i class="ri-settings-3-line me-1"></i>Akun
        </span>
    </div>

    @if($mustChangePassword)
    <div class="portal-soft-card mb-3">
        <div class="card-body p-3 d-flex align-items-start gap-3">
            <div class="portal-icon-box flex-shrink-0" style="background-color: rgba(255, 193, 7, .12); color: #f7b84b;">
                <i class="ri-lock-password-line fs-5"></i>
            </div>
            <div class="min-w-0">
                <div class="fw-semibold mb-1">Akun masih menggunakan password awal</div>
                <div class="portal-muted fs-13">
                    Demi keamanan akun, disarankan untuk segera mengganti password. Anda tetap dapat menggunakan
                    seluruh fitur portal.
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="portal-soft-card h-100">
                <div class="card-header bg-transparent border-0 p-3 pb-0">
                    <div class="d-flex align-items-center gap-2">
                        <div class="portal-icon-box flex-shrink-0">
                            <i class="ri-user-3-line"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">Ubah Username</h6>
                            <small class="portal-muted">Username digunakan untuk login ke portal.</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3">
                    <form wire:submit.prevent="updateUsername">
                        <div class="mb-3">
                            <label class="form-label fw-semibold fs-13">Username Saat Ini</label>
                            <input type="text" class="form-control rounded-3 bg-light"
                                value="{{ $user->username ?? '-' }}" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="portal-username" class="form-label fw-semibold fs-13">Username Baru</label>
                            <input id="portal-username" type="text"
                                class="form-control rounded-3 @error('username') is-invalid @enderror"
                                wire:model.defer="username" placeholder="Masukkan username" autocomplete="username">
                            @error('username')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="portal-muted fs-12 d-block mt-1">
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
        </div>

        <div class="col-12 col-lg-6">
            <div class="portal-soft-card h-100">
                <div class="card-header bg-transparent border-0 p-3 pb-0">
                    <div class="d-flex align-items-center gap-2">
                        <div class="portal-icon-box flex-shrink-0"
                            style="background-color: rgba(10, 179, 156, .12); color: #0ab39c;">
                            <i class="ri-shield-keyhole-line"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0">Ubah Password</h6>
                            <small class="portal-muted">Masukkan password lama untuk mengonfirmasi perubahan.</small>
                        </div>
                    </div>
                </div>
                <div class="card-body p-3">
                    <form wire:submit.prevent="updatePassword">
                        <div class="mb-3">
                            <label for="portal-current-password" class="form-label fw-semibold fs-13">Password Lama</label>
                            <div class="input-group">
                                <input id="portal-current-password"
                                    type="{{ $showCurrentPassword ? 'text' : 'password' }}"
                                    class="form-control rounded-start-3 @error('current_password') is-invalid @enderror"
                                    wire:model.defer="current_password" placeholder="Masukkan password lama"
                                    autocomplete="current-password">
                                <button type="button" class="btn btn-light border rounded-end-3"
                                    wire:click="$toggle('showCurrentPassword')"
                                    title="{{ $showCurrentPassword ? 'Sembunyikan' : 'Tampilkan' }} password">
                                    <i class="ri-{{ $showCurrentPassword ? 'eye-off-line' : 'eye-line' }}"></i>
                                </button>
                                @error('current_password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="portal-new-password" class="form-label fw-semibold fs-13">Password Baru</label>
                            <div class="input-group">
                                <input id="portal-new-password"
                                    type="{{ $showPassword ? 'text' : 'password' }}"
                                    class="form-control rounded-start-3 @error('password') is-invalid @enderror"
                                    wire:model.defer="password" placeholder="Minimal 6 karakter"
                                    autocomplete="new-password">
                                <button type="button" class="btn btn-light border rounded-end-3"
                                    wire:click="$toggle('showPassword')"
                                    title="{{ $showPassword ? 'Sembunyikan' : 'Tampilkan' }} password">
                                    <i class="ri-{{ $showPassword ? 'eye-off-line' : 'eye-line' }}"></i>
                                </button>
                                @error('password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="portal-password-confirmation" class="form-label fw-semibold fs-13">Konfirmasi Password Baru</label>
                            <div class="input-group">
                                <input id="portal-password-confirmation"
                                    type="{{ $showPasswordConfirmation ? 'text' : 'password' }}"
                                    class="form-control rounded-start-3"
                                    wire:model.defer="password_confirmation" placeholder="Ulangi password baru"
                                    autocomplete="new-password">
                                <button type="button" class="btn btn-light border rounded-end-3"
                                    wire:click="$toggle('showPasswordConfirmation')"
                                    title="{{ $showPasswordConfirmation ? 'Sembunyikan' : 'Tampilkan' }} password">
                                    <i class="ri-{{ $showPasswordConfirmation ? 'eye-off-line' : 'eye-line' }}"></i>
                                </button>
                            </div>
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
    </div>
</div>

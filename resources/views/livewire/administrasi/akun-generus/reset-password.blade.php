
<div>
    <div wire:ignore.self class="modal fade zoomIn" id="ModalKonfirmasiResetAkunGenerus"
        tabindex="-1" aria-labelledby="ModalKonfirmasiResetAkunGenerusLabel" aria-hidden="true"
        data-bs-backdrop="static" data-bs-keyboard="false">

        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

                @if(empty($credentials))

                    {{-- CLOSE --}}
                    <div class="modal-header border-0 pb-0">
                        <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto"
                            data-bs-dismiss="modal" aria-label="Close" wire:click="cancelResetPassword">
                            <i class="ri-close-line fs-18"></i>
                        </button>
                    </div>

                    {{-- BODY --}}
                    <div class="modal-body text-center px-5 py-5">

                        {{-- ICON --}}
                        <div class="mb-4">
                            <div class="avatar-xl mx-auto">
                                <div class="avatar-title bg-danger-subtle text-danger rounded-circle shadow-sm">
                                    <lord-icon src="https://cdn.lordicon.com/dxjqoygy.json"
                                        trigger="loop"
                                        colors="primary:#dc3545,secondary:#f06548"
                                        style="width:70px;height:70px">
                                    </lord-icon>
                                </div>
                            </div>
                        </div>

                        {{-- TITLE --}}
                        <div class="mb-2">
                            <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill mb-3">
                                Konfirmasi Reset Password
                            </span>

                            <h3 class="fw-bold mb-2" id="ModalKonfirmasiResetAkunGenerusLabel">
                                Reset Password Akun Generus?
                            </h3>

                            <p class="text-muted mb-0 lh-lg px-lg-4">
                                Password untuk
                                <span class="fw-semibold text-dark">
                                    {{ $resetTargetName ?: 'Generus ini' }}
                                </span>
                                akan diganti dengan password default <strong>123456</strong>.
                                Username dan data Generus tidak berubah.
                            </p>
                        </div>

                        {{-- ALERT --}}
                        <div class="alert alert-warning border-0 rounded-4 text-start d-flex align-items-start mb-4 mt-4">
                            <div class="me-3 fs-3">
                                <i class="ri-error-warning-line"></i>
                            </div>
                            <div>
                                <div class="fw-semibold mb-1">
                                    Perhatian
                                </div>
                                <small class="text-muted">
                                    Generus dapat login dengan password <strong>123456</strong>
                                    dan wajib mengganti password saat login berikutnya.
                                    Password hanya ditampilkan setelah proses reset berhasil.
                                </small>
                            </div>
                        </div>

                        {{-- ACTION --}}
                        <div class="hstack gap-2 justify-content-center flex-wrap">

                            {{-- CANCEL --}}
                            <button type="button" class="btn btn-light rounded-pill px-4"
                                data-bs-dismiss="modal" wire:click="cancelResetPassword">
                                <i class="ri-close-line me-1"></i>
                                Batal
                            </button>

                            {{-- RESET --}}
                            <button type="button" class="btn btn-danger rounded-pill px-4"
                                wire:click="confirmResetPassword"
                                wire:loading.attr="disabled"
                                wire:target="confirmResetPassword"
                                @if(!$resetTargetId) disabled @endif>

                                <span wire:loading.remove wire:target="confirmResetPassword">
                                    <i class="ri-refresh-line me-1"></i>
                                    Ya, Reset Password
                                </span>

                                <span wire:loading wire:target="confirmResetPassword">
                                    <span class="spinner-border spinner-border-sm me-1"
                                        role="status" aria-hidden="true"></span>
                                    Memproses...
                                </span>
                            </button>
                        </div>
                    </div>

                @else

                    {{-- HEADER --}}
                    <div class="modal-header border-0 pb-0">
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-sm flex-shrink-0">
                                <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                    <i class="ri-checkbox-circle-line fs-18"></i>
                                </div>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0">
                                    Password Berhasil Direset
                                </h5>
                                <small class="text-muted">
                                    Kredensial hanya tersedia pada proses ini
                                </small>
                            </div>
                        </div>

                        <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto"
                            data-bs-dismiss="modal" aria-label="Close" wire:click="closeModal">
                            <i class="ri-close-line fs-18"></i>
                        </button>
                    </div>

                    {{-- BODY --}}
                    <div class="modal-body">

                        {{-- ALERT --}}
                        <div class="alert alert-warning border-0 rounded-4 d-flex align-items-start mb-3">
                            <div class="me-3 fs-3">
                                <i class="ri-error-warning-line"></i>
                            </div>
                            <div>
                                <div class="fw-semibold mb-1">
                                    Password default: 123456
                                </div>
                                <small class="text-muted">
                                    Salin, unduh, atau cetak kredensial sebelum menutup jendela.
                                    Generus wajib mengganti password saat login berikutnya.
                                </small>
                            </div>
                        </div>

                        {{-- CREDENTIALS TABLE --}}
                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-uppercase fw-semibold">
                                        <th>Nama Generus</th>
                                        <th>Username</th>
                                        <th>Password Baru (Default)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($credentials as $credential)
                                        <tr>
                                            <td class="fw-semibold">
                                                {{ $credential['nama_generus'] ?? '-' }}
                                            </td>
                                            <td>
                                                <code class="font-monospace">{{ $credential['username'] ?? '-' }}</code>
                                            </td>
                                            <td>
                                                <code class="font-monospace text-danger fw-bold">{{ $credential['password'] ?? '-' }}</code>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- FOOTER --}}
                    <div class="modal-footer border-0 px-4 pb-4 pt-0">

                        <button type="button" class="btn btn-light rounded-pill px-4"
                            data-bs-dismiss="modal" wire:click="closeModal">
                            <i class="ri-close-line me-1"></i>
                            Tutup
                        </button>

                        @if($printToken)
                            <a href="{{ route('administrasi.akun-generus.cetak-kredensial', ['token' => $printToken]) }}"
                                target="_blank" rel="noopener"
                                class="btn btn-danger rounded-pill px-4">
                                <i class="ri-file-pdf-line me-1"></i>
                                Cetak PDF
                            </a>
                        @endif

                        <button type="button" class="btn btn-success rounded-pill px-4"
                            wire:click="exportCredentials"
                            wire:loading.attr="disabled"
                            wire:target="exportCredentials">

                            <span wire:loading.remove wire:target="exportCredentials">
                                <i class="ri-file-excel-2-line me-1"></i>
                                Export Excel
                            </span>

                            <span wire:loading wire:target="exportCredentials">
                                <span class="spinner-border spinner-border-sm me-1"
                                    role="status" aria-hidden="true"></span>
                                Menyiapkan...
                            </span>
                        </button>
                    </div>

                @endif

            </div>
        </div>
    </div>
</div>

<div>
    <div wire:ignore.self class="modal fade" id="ModalKredensialGenerus" tabindex="-1"
        aria-labelledby="ModalKredensialGenerusLabel" aria-hidden="true" data-bs-backdrop="static"
        data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm flex-shrink-0">
                            <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                                <i class="ri-key-2-line fs-18"></i>
                            </div>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0" id="ModalKredensialGenerusLabel">
                                {{ $showConfirmation ? 'Konfirmasi Generate Akun Generus' : 'Kredensial Akun Generus' }}
                            </h5>
                            <small class="text-muted">
                                {{ $showConfirmation ? $confirmationLabel : $credentialLabel }}
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto" data-bs-dismiss="modal"
                        aria-label="Tutup" wire:click="closeCredentials">
                        <i class="ri-close-line fs-18"></i>
                    </button>
                </div>

                <div class="modal-body">
                    <div wire:loading.flex
                        wire:target="confirmGenerate,generateAllMissing,generateFiltered,generateForGenerus"
                        class="flex-column align-items-center justify-content-center py-5">
                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                        <div class="text-muted fs-13 mt-2">
                            {{ $showConfirmation ? 'Menyiapkan data...' : 'Memproses akun Generus...' }}
                        </div>
                    </div>

                    <div wire:loading.remove
                        wire:target="confirmGenerate,generateAllMissing,generateFiltered,generateForGenerus">
                        @if($showConfirmation)
                        <div class="alert alert-info border-0 rounded-4 d-flex align-items-start mb-3">
                            <div class="me-3 fs-3"><i class="ri-information-line"></i></div>
                            <div>
                                <div class="fw-semibold mb-1">Konfirmasi Generate Massal</div>
                                <small class="text-muted">
                                    Username awal diambil dari kata pertama nama Generus. Seluruh akun baru akan
                                    menggunakan password sementara <strong>123456</strong> dan wajib
                                    mengganti password saat login pertama. Akun yang sudah ada tidak diubah.
                                </small>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <div class="border rounded-4 p-3 text-center">
                                    <div class="text-muted fs-12 mb-1">Total Generus Terfilter</div>
                                    <div class="fs-4 fw-bold">{{ number_format($confirmationTotal, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded-4 p-3 text-center">
                                    <div class="text-muted fs-12 mb-1">Belum Memiliki Akun</div>
                                    <div class="fs-4 fw-bold text-primary">{{ number_format($confirmationMissing, 0, ',', '.') }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-warning border-0 rounded-4 mb-0 small">
                            <i class="ri-error-warning-line me-1"></i>
                            Generus yang sudah memiliki akun akan dilewati tanpa mengubah username, password, atau relasinya.
                        </div>
                        @elseif(!empty($summary))
                        <div class="row g-2 mb-3">
                            <div class="col-6 col-md-3">
                                <div class="border rounded-4 p-3 text-center h-100">
                                    <div class="text-muted fs-12 mb-1">Diproses</div>
                                    <div class="fs-4 fw-bold">{{ number_format($summary['processed'] ?? 0, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="border rounded-4 p-3 text-center h-100">
                                    <div class="text-muted fs-12 mb-1">Berhasil</div>
                                    <div class="fs-4 fw-bold text-success">{{ number_format($summary['created'] ?? 0, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="border rounded-4 p-3 text-center h-100">
                                    <div class="text-muted fs-12 mb-1">Dilewati</div>
                                    <div class="fs-4 fw-bold text-secondary">{{ number_format($summary['skipped'] ?? 0, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="border rounded-4 p-3 text-center h-100">
                                    <div class="text-muted fs-12 mb-1">Gagal</div>
                                    <div class="fs-4 fw-bold text-danger">{{ number_format($summary['failed'] ?? 0, 0, ',', '.') }}</div>
                                </div>
                            </div>
                        </div>

                        @if(($summary['created'] ?? 0) > 0)
                        <div class="alert alert-warning border-0 rounded-4 d-flex align-items-start mb-3">
                            <div class="me-3 fs-3"><i class="ri-error-warning-line"></i></div>
                            <div>
                                <div class="fw-semibold mb-1">Password sementara: 123456</div>
                                <small class="text-muted">
                                    Seluruh akun baru menggunakan password sementara <strong>123456</strong> dan
                                    wajib mengganti password saat login pertama. Password hanya ditampilkan sekali
                                    dan tidak disimpan dalam bentuk plaintext.
                                </small>
                            </div>
                        </div>
                        @endif

                        @if(!empty($summary['failures']))
                        <div class="alert alert-danger border-0 rounded-4 mb-3">
                            <div class="fw-semibold mb-2">
                                <i class="ri-error-warning-line me-1"></i>
                                Daftar Kegagalan ({{ count($summary['failures']) }})
                            </div>
                            <ul class="mb-0 ps-3 small">
                                @foreach($summary['failures'] as $failure)
                                <li>
                                    {{ $failure['nama_generus'] ?: 'Generus #'.($failure['ms_generus_id'] ?? '-') }}:
                                    {{ $failure['reason'] ?? 'Gagal diproses.' }}
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        @if(count($credentials))
                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-uppercase fw-semibold">
                                        <th width="60" class="text-center">No</th>
                                        <th>Nama Generus</th>
                                        <th>Username</th>
                                        <th>Password</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($credentials as $index => $credential)
                                    <tr>
                                        <td class="text-center text-muted fw-semibold">{{ $index + 1 }}</td>
                                        <td class="fw-semibold">{{ $credential['nama_generus'] ?? '-' }}</td>
                                        <td><code class="font-monospace">{{ $credential['username'] ?? '-' }}</code></td>
                                        <td><code class="font-monospace text-danger fw-bold">{{ $credential['password'] ?? '-' }}</code></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @elseif(($summary['created'] ?? 0) === 0)
                        <div class="text-center text-muted py-4">
                            <i class="ri-information-line fs-2 d-block mb-2"></i>
                            Tidak ada akun baru untuk ditampilkan.
                        </div>
                        @endif
                        @else
                        <div class="text-center text-muted py-5">
                            <i class="ri-information-line fs-2 d-block mb-2"></i>
                            Tidak ada kredensial baru untuk ditampilkan.
                        </div>
                        @endif
                    </div>
                </div>

                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    @if($showConfirmation)
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal"
                        wire:click="cancelGenerate">
                        <i class="ri-close-line me-1"></i>Batal
                    </button>
                    <button type="button" class="btn btn-primary rounded-pill px-4"
                        wire:click="confirmGenerate" wire:loading.attr="disabled"
                        wire:target="confirmGenerate">
                        <span wire:loading.remove wire:target="confirmGenerate">
                            <i class="ri-user-add-line me-1"></i>Ya, Generate Akun
                        </span>
                        <span wire:loading wire:target="confirmGenerate">
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memproses...
                        </span>
                    </button>
                    @else
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal"
                        wire:click="closeCredentials">
                        <i class="ri-close-line me-1"></i>Tutup
                    </button>
                    @if($printToken)
                    <a href="{{ route('administrasi.akun-generus.cetak-kredensial', ['token' => $printToken]) }}"
                        target="_blank" rel="noopener" class="btn btn-danger rounded-pill px-4">
                        <i class="ri-file-pdf-line me-1"></i>Cetak PDF
                    </a>
                    @endif
                    <button type="button" class="btn btn-success rounded-pill px-4"
                        wire:click="exportCredentials" wire:loading.attr="disabled"
                        wire:target="exportCredentials" @if(empty($credentials)) disabled @endif>
                        <span wire:loading.remove wire:target="exportCredentials">
                            <i class="ri-file-excel-2-line me-1"></i>Export Excel
                        </span>
                        <span wire:loading wire:target="exportCredentials">
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyiapkan...
                        </span>
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

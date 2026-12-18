<div>
    <div class="row g-3 mb-3">

        {{-- TOTAL GENERUS --}}
        <div class="col-xl-3 col-md-6">
            <div class="card border rounded-4 mb-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between gap-3">

                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-md flex-shrink-0">
                                <div class="avatar-title bg-light text-primary rounded-circle fs-4">
                                    <i class="ri-team-line"></i>
                                </div>
                            </div>

                            <div>
                                <div class="text-muted small mb-1">
                                    TOTAL GENERUS
                                </div>
                                <div class="fs-5 fw-semibold text-dark">
                                    Seluruh Generus
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <div class="fs-3 fw-bold text-dark">
                                {{ number_format($statistik['total'], 0, ',', '.') }}
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- SUDAH PUNYA AKUN --}}
        <div class="col-xl-3 col-md-6">
            <div class="card border rounded-4 mb-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between gap-3">

                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-md flex-shrink-0">
                                <div class="avatar-title bg-light text-success rounded-circle fs-4">
                                    <i class="ri-user-follow-line"></i>
                                </div>
                            </div>

                            <div>
                                <div class="text-muted small mb-1">
                                    AKUN AKTIF
                                </div>
                                <div class="fs-5 fw-semibold text-dark">
                                    Sudah Punya Akun
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <div class="fs-3 fw-bold text-dark">
                                {{ number_format($statistik['sudah'], 0, ',', '.') }}
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- BELUM PUNYA AKUN --}}
        <div class="col-xl-3 col-md-6">
            <div class="card border rounded-4 mb-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between gap-3">

                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-md flex-shrink-0">
                                <div class="avatar-title bg-light text-warning rounded-circle fs-4">
                                    <i class="ri-user-add-line"></i>
                                </div>
                            </div>

                            <div>
                                <div class="text-muted small mb-1">
                                    BELUM MEMILIKI AKUN
                                </div>
                                <div class="fs-5 fw-semibold text-dark">
                                    Belum Punya Akun
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <div class="fs-3 fw-bold text-dark">
                                {{ number_format($statistik['belum'], 0, ',', '.') }}
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- AKUN NONAKTIF --}}
        <div class="col-xl-3 col-md-6">
            <div class="card border rounded-4 mb-0 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between gap-3">

                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-md flex-shrink-0">
                                <div class="avatar-title bg-light text-danger rounded-circle fs-4">
                                    <i class="ri-user-unfollow-line"></i>
                                </div>
                            </div>

                            <div>
                                <div class="text-muted small mb-1">
                                    AKUN NONAKTIF
                                </div>
                                <div class="fs-5 fw-semibold text-dark">
                                    Akun Nonaktif
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <div class="fs-3 fw-bold text-dark">
                                {{ number_format($statistik['nonaktif'], 0, ',', '.') }}
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>


    <div class="card rounded-4 overflow-hidden">
        <div class="card-header border-bottom">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm flex-shrink-0">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                            <i class="ri-shield-user-line fs-18"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">Daftar Generus &amp; Akun</h5>
                        <small class="text-muted">
                            Akun portal TemanGenerus dikelola dari data Generus yang terhubung
                        </small>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <a href="{{ route('administrasi.akun-generus.cetak-kredensial', array_filter([
                        'desa' => $selectedDesa,
                        'kelompok' => $selectedKelompok,
                        'search' => trim($search),
                        'status' => $statusAkun,
                    ], fn ($value) => $value !== '' && $value !== null)) }}"
                        target="_blank" rel="noopener" class="btn btn-danger rounded-pill px-4 shadow-sm">
                        <i class="ri-file-pdf-line me-1"></i>
                        Cetak PDF
                    </a>
                    <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm"
                        data-bs-toggle="modal" data-bs-target="#ModalKredensialGenerus"
                        wire:click="$emit('prepareGenerateAll')" wire:loading.attr="disabled"
                        wire:target="prepareGenerateAll">
                        <span wire:loading.remove wire:target="prepareGenerateAll">
                            <i class="ri-user-add-line me-1"></i>
                            Generate Semua Akun
                        </span>
                        <span wire:loading wire:target="prepareGenerateAll">
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyiapkan...
                        </span>
                    </button>
                    @if($selectedDesa || $selectedKelompok || trim($search) !== '' || $statusAkun !== '')
                    <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm"
                        data-bs-toggle="modal" data-bs-target="#ModalKredensialGenerus"
                        wire:click='$emit("prepareGenerateFiltered", {{ $selectedDesa ?: "null" }}, {{ $selectedKelompok ?: "null" }}, @js($search), @js($statusAkun))'
                        wire:loading.attr="disabled" wire:target="prepareGenerateFiltered">
                        <span wire:loading.remove wire:target="prepareGenerateFiltered">
                            <i class="ri-filter-3-line me-1"></i>
                            Generate sesuai Filter
                        </span>
                        <span wire:loading wire:target="prepareGenerateFiltered">
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyiapkan...
                        </span>
                    </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="card-body border-bottom">
            <div class="row g-3 align-items-end">
                <div class="col-xxl-5 col-lg-6">
                    <label class="form-label fw-semibold">Cari Nama Generus</label>
                    <div class="search-box">
                        <input type="text" class="form-control rounded-3"
                            wire:model.debounce.400ms="search" placeholder="Ketik nama generus...">
                        <i class="ri-search-line search-icon"></i>
                    </div>
                </div>

                <div class="col-xxl-3 col-lg-3 col-sm-6">
                    <label class="form-label fw-semibold">Kelompok</label>
                    <select class="form-select" wire:model="selectedKelompok">
                        <option value="">Semua Kelompok</option>
                        @foreach($kelompokOptions as $kelompok)
                        <option value="{{ $kelompok->ms_kelompok_id }}">{{ $kelompok->nama_kelompok }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xxl-2 col-lg-3 col-sm-6">
                    <label class="form-label fw-semibold">Status Akun</label>
                    <select class="form-select" wire:model="statusAkun">
                        <option value="">Semua Status</option>
                        <option value="sudah">Sudah Ada Akun</option>
                        <option value="belum">Belum Ada Akun</option>
                        <option value="nonaktif">Akun Nonaktif</option>
                    </select>
                </div>

                <div class="col-xxl-2 col-lg-12">
                    <button type="button" class="btn btn-light border w-100 rounded-pill"
                        wire:click="resetFilter" wire:loading.attr="disabled" wire:target="resetFilter">
                        <i class="ri-refresh-line me-1"></i>
                        Reset Filter
                    </button>
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="position-relative">
                <div wire:loading.flex
                    wire:target="search,selectedKelompok,statusAkun,resetFilter,parameterUpdated,gotoPage,nextPage,previousPage"
                    class="position-absolute top-0 start-0 w-100 h-100 align-items-center justify-content-center bg-white bg-opacity-75"
                    style="z-index: 5;">
                    <div class="text-center">
                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                        <div class="text-muted fs-13 mt-2">Memuat data...</div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle table-nowrap mb-0">
                        <thead class="table-light">
                            <tr class="text-uppercase fw-semibold">
                                <th width="60" class="text-center">No</th>
                                <th>Nama Generus</th>
                                <th>Kelompok</th>
                                <th>Desa</th>
                                <th>Username</th>
                                <th>Status Akun</th>
                                <th width="240" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($listGenerus as $row)
                            <tr wire:key="akun-generus-{{ $row->ms_generus_id }}">
                                <td class="text-center text-muted fw-semibold">
                                    {{ ($listGenerus->currentPage() - 1) * $listGenerus->perPage() + $loop->iteration }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar-xs flex-shrink-0">
                                            <div class="avatar-title rounded-circle {{ $row->jenis_kelamin == 'perempuan' ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }}">
                                                <i class="ri-user-line"></i>
                                            </div>
                                        </div>
                                        <div class="fw-semibold">{{ $row->nama_generus }}</div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-body border px-3 py-2 fw-medium">
                                        <i class="ri-group-line me-1 text-primary"></i>
                                        {{ optional($row->ms_kelompok)->nama_kelompok ?? '-' }}
                                    </span>
                                </td>
                                <td>{{ optional(optional($row->ms_kelompok)->ms_desa)->nama_desa ?? '-' }}</td>
                                <td>
                                    @if($row->pengguna)
                                    <span class="fw-semibold font-monospace">{{ $row->pengguna->username ?? '-' }}</span>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if(! $row->pengguna)
                                    <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2">Belum Ada Akun</span>
                                    @elseif($row->pengguna->is_active)
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">Aktif</span>
                                    @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2">Nonaktif</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-2">
                                        @if(! $row->pengguna)
                                        <button type="button" class="btn btn-primary btn-sm rounded-pill px-3"
                                            data-bs-toggle="modal" data-bs-target="#ModalKredensialGenerus"
                                            wire:click="$emit('generateForGenerus', {{ $row->ms_generus_id }})"
                                            wire:loading.attr="disabled">
                                            <i class="ri-user-add-line me-1"></i>Generate
                                        </button>
                                        @else
                                        <button type="button" class="btn btn-primary btn-sm rounded-pill px-3"
                                            data-bs-toggle="modal" data-bs-target="#ModalInfoAkunGenerus"
                                            wire:click="$emit('showAccountInfo', {{ $row->ms_generus_id }})">
                                            <i class="ri-information-line me-1"></i>Detail
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3"
                                            data-bs-toggle="modal" data-bs-target="#ModalKonfirmasiResetAkunGenerus"
                                            wire:click="$emit('prepareResetPassword', {{ $row->ms_generus_id }})">
                                            <i class="ri-lock-password-line me-1"></i>Reset Password
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center">
                                        <div class="avatar-md mb-3">
                                            <div class="avatar-title bg-light text-muted rounded-circle">
                                                <i class="ri-user-search-line fs-2"></i>
                                            </div>
                                        </div>
                                        <h6 class="fw-semibold mb-1">Tidak Ada Data Generus</h6>
                                        <p class="text-muted mb-0 fs-13">
                                            Data generus belum tersedia atau belum ditemukan sesuai filter.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="text-muted fs-13">
                        Menampilkan <span class="fw-semibold">{{ $listGenerus->firstItem() ?? 0 }}</span>
                        - <span class="fw-semibold">{{ $listGenerus->lastItem() ?? 0 }}</span>
                        dari <span class="fw-semibold">{{ $listGenerus->total() }}</span> data Generus
                    </div>
                    <div>{{ $listGenerus->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

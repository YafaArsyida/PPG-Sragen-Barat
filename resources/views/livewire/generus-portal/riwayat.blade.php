
<div>
    {{-- HEADER --}}
    <div class="portal-page-head">
        <div>
            <h5 class="portal-page-title">Riwayat Presensi</h5>
            <div class="portal-page-subtitle">
                Lihat catatan kehadiran Anda dalam kegiatan.
            </div>
        </div>

        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
            {{ number_format($listPresensi->total(), 0, ',', '.') }} Catatan
        </span>
    </div>

    {{-- FILTER --}}
    <div class="portal-soft-card mb-3">
        <div class="card-body p-3">
            <div class="row g-2 align-items-end">

                <div class="col-12 col-lg-5">
                    <label class="form-label fs-12 mb-1">
                        Cari Kegiatan
                    </label>
                    <div class="search-box">
                        <input type="search"
                            class="form-control rounded-3"
                            wire:model.debounce.400ms="search"
                            placeholder="Ketik nama kegiatan..."
                            autocomplete="off">
                        <i class="ri-search-line search-icon"></i>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <label class="form-label fs-12 mb-1">
                        Periode
                    </label>
                    <select class="form-select rounded-3"
                        wire:model="periode">
                        <option value="1">1 Bulan</option>
                        <option value="3">3 Bulan</option>
                        <option value="6">6 Bulan</option>
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label class="form-label fs-12 mb-1">
                        Status
                    </label>
                    <select class="form-select rounded-3"
                        wire:model="status">
                        <option value="">Semua</option>
                        <option value="hadir">Hadir</option>
                        <option value="izin">Izin</option>
                    </select>
                </div>

                <div class="col-12 col-lg-2">
                    <button type="button"
                        class="btn btn-light border rounded-pill w-100"
                        wire:click="resetFilter"
                        wire:loading.attr="disabled"
                        wire:target="resetFilter,search,periode,status">
                        <i class="ri-refresh-line me-1"></i>
                        Reset
                    </button>
                </div>
            </div>

            <div class="portal-muted fs-12 mt-2"
                wire:loading
                wire:target="search,periode,status,resetFilter">
                <span class="spinner-border spinner-border-sm me-1"></span>
                Memuat data...
            </div>
        </div>
    </div>

    {{-- LIST PRESENSI --}}
    <div wire:loading.class="opacity-50"
        wire:target="search,periode,status,resetFilter">

        {{-- Pertahankan struktur card presensi yang sekarang --}}
            @forelse($listPresensi as $presensi)
            @php
                $statusClass = match ($presensi->status_hadir) {
                    'hadir' => 'success',
                    'izin' => 'warning',
                    default => 'danger',
                };
                $statusStyle = match ($presensi->status_hadir) {
                    'hadir' => 'background-color: rgba(10, 179, 156, .12); color: #0ab39c;',
                    'izin' => 'background-color: rgba(247, 184, 75, .14); color: #f7b84b;',
                    default => 'background-color: rgba(240, 101, 72, .12); color: #f06548;',
                };
                $kegiatan = $presensi->ms_kegiatan_generus;
                $lokasiFinal = $kegiatan ? $kegiatan->lokasi_final : [];
                $namaKegiatan = optional($kegiatan)->nama_kegiatan ?? 'Kegiatan';
                $lokasi = $presensi->tempat ?: ($lokasiFinal['tempat'] ?? null);
                $lokasi = $lokasi && $lokasi !== '-' ? $lokasi : null;
                $verifikasiIcon = match (strtolower((string) $presensi->verifikasi)) {
                    'qr' => 'ri-qr-code-line',
                    'kartu' => 'ri-bank-card-line',
                    default => 'ri-edit-2-line',
                };
            @endphp
            <div class="portal-soft-card mb-2" wire:key="presensi-{{ $presensi->presensi_kegiatan_generus_id }}">
                <div class="card-body p-3">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="d-flex align-items-start gap-3 min-w-0">
                            <div class="portal-icon-box flex-shrink-0" style="{{ $statusStyle }}">
                                <i class="ri-calendar-check-line"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
                                    <span class="badge bg-{{ $statusClass }}-subtle text-{{ $statusClass }} rounded-pill px-3 py-2">
                                        {{ ucfirst($presensi->status_hadir) }}
                                    </span>
                                    <span class="badge bg-light text-body border rounded-pill px-3 py-2">
                                        <i class="{{ $verifikasiIcon }} me-1"></i>
                                        {{ $presensi->verifikasi ? $presensi->verifikasi_label : 'Manual' }}
                                    </span>
                                </div>

                                <h6 class="fw-semibold mb-1 text-truncate">{{ $namaKegiatan }}</h6>

                                <div class="portal-muted fs-12 mb-1">
                                    <i class="ri-calendar-line me-1"></i>
                                    {{ $presensi->tanggal_presensi ? \Carbon\Carbon::parse($presensi->tanggal_presensi)->translatedFormat('d M Y') : '-' }}
                                    @if($presensi->waktu_hadir)
                                    &middot; {{ \Carbon\Carbon::parse($presensi->waktu_hadir)->format('H:i') }}
                                    @endif
                                </div>

                                @if($lokasi)
                                <div class="portal-muted fs-12 text-truncate">
                                    <i class="ri-map-pin-line me-1"></i>{{ $lokasi }}
                                </div>
                                @endif
                            </div>
                        </div>

                        <a href="{{ route('generus.riwayat.detail', $presensi->presensi_kegiatan_generus_id) }}"
                            class="btn btn-light border btn-sm rounded-circle flex-shrink-0" title="Lihat detail">
                            <i class="ri-arrow-right-s-line"></i>
                        </a>
                    </div>
                </div>
            </div>
            @empty
            <div class="portal-soft-card">
                <div class="card-body text-center py-4 px-3">
                    <div class="portal-icon-box mb-2" style="height: 48px; width: 48px;">
                        <i class="ri-calendar-close-line fs-4"></i>
                    </div>
                    <div class="fw-semibold mb-1">Tidak ada catatan presensi</div>
                    <div class="portal-muted fs-13 mb-3">
                        {{ trim((string) $search) !== '' || $status !== '' || (string) $periode !== '6' ? 'Coba ubah kata kunci, periode, atau reset filter.' : 'Catatan kehadiran akan tampil di sini.' }}
                    </div>
                    @if(trim((string) $search) !== '' || $status !== '' || (string) $periode !== '6')
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" wire:click="resetFilter">
                        Reset Filter
                    </button>
                    @endif
                </div>
            </div>
            @endforelse
        </div>

        @if($listPresensi->hasPages())
        <div class="mt-3">
            {{ $listPresensi->links() }}
        </div>
        @endif
    </div>
</div>

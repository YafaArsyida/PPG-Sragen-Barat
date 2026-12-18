<div>
    <div class="portal-page-head">
        <div>
            <h5 class="portal-page-title">Riwayat Presensi</h5>
            <div class="portal-page-subtitle">Catatan kehadiran kegiatan Anda.</div>
        </div>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
            {{ number_format($listPresensi->total(), 0, ',', '.') }} Catatan
        </span>
    </div>

    <div class="portal-soft-card mb-3">
        <div class="card-body p-3">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-4">
                    <label for="filter-bulan" class="form-label fs-12 portal-muted mb-1">Bulan</label>
                    <input type="month" id="filter-bulan" class="form-control form-control-sm rounded-3"
                        wire:model="bulan">
                </div>
                <div class="col-6 col-md-4">
                    <label for="filter-status" class="form-label fs-12 portal-muted mb-1">Status</label>
                    <select id="filter-status" class="form-select form-select-sm rounded-3" wire:model="status">
                        <option value="">Semua Status</option>
                        <option value="hadir">Hadir</option>
                        <option value="izin">Izin</option>
                        <option value="alpha">Alpha</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-light border btn-sm rounded-pill px-3"
                            wire:click="resetFilter">
                            <i class="ri-refresh-line me-1"></i>Reset Filter
                        </button>
                        <span class="portal-muted fs-12" wire:loading wire:target="bulan,status,resetFilter">
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memuat data...
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div wire:loading.class="opacity-50" wire:target="bulan,status,resetFilter">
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
                    {{ $bulan || $status ? 'Coba ubah atau reset filter.' : 'Catatan kehadiran akan tampil di sini.' }}
                </div>
                @if($bulan || $status)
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

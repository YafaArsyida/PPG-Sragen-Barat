@extends('GENERUS.v_template')

@section('title', 'Validasi QR Kegiatan')

@section('content')
<div class="portal-page-head">
    <div>
        <h5 class="portal-page-title">QR Kegiatan</h5>
        <div class="portal-page-subtitle">Informasi kegiatan dari QR yang dipindai.</div>
    </div>
    <a href="{{ route('generus.scan') }}" class="btn btn-light border btn-sm rounded-pill px-3">
        <i class="ri-arrow-left-s-line me-1"></i>Kembali
    </a>
</div>

@if ($kegiatan)
    <div class="portal-soft-card mb-3">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="portal-icon-box flex-shrink-0" style="background-color: rgba(10, 179, 156, .12); color: #0ab39c;">
                    <i class="ri-checkbox-circle-line fs-5"></i>
                </div>
                <div class="min-w-0">
                    <div class="portal-muted fs-13">QR Valid</div>
                    <h5 class="fw-bold mb-0 text-truncate">{{ $kegiatan->nama_kegiatan }}</h5>
                </div>
            </div>

            <div class="border-top pt-3">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="portal-muted fs-13 mb-1">Jadwal</div>
                        <div class="fw-medium text-dark">
                            @if ($kegiatan->tipe_kegiatan === 'rutin')
                                {{ $kegiatan->hari_label ?: '-' }}
                                @if ($kegiatan->waktu)
                                    &middot; {{ $kegiatan->waktu }}
                                @endif
                            @elseif ($kegiatan->tipe_kegiatan === 'khusus')
                                @foreach ($kegiatan->jadwal_khusus ?? [] as $jadwal)
                                    <div>
                                        @if (! empty($jadwal['tanggal']))
                                            {{ \App\Http\Controllers\HelperController::formatTanggalIndonesia($jadwal['tanggal'], 'd F Y') }}
                                        @else
                                            -
                                        @endif
                                        @if (! empty($jadwal['waktu']))
                                            &middot; {{ $jadwal['waktu'] }}
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                {{ $kegiatan->tanggal
                                    ? \App\Http\Controllers\HelperController::formatTanggalIndonesia($kegiatan->tanggal, 'd F Y')
                                    : '-' }}
                                @if ($kegiatan->waktu)
                                    &middot; {{ $kegiatan->waktu }}
                                @endif
                            @endif
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="portal-muted fs-13 mb-1">Lokasi</div>
                        <div class="fw-medium text-dark">{{ $kegiatan->lokasi_final['tempat'] ?? '-' }}</div>
                        @if (! empty($kegiatan->lokasi_final['alamat']))
                            <div class="portal-muted fs-13">{{ $kegiatan->lokasi_final['alamat'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="portal-soft-card mb-0">
        <div class="card-body p-3 fs-13 portal-muted d-flex align-items-start gap-2">
            <i class="ri-information-line fs-5 flex-shrink-0"></i>
            <span>Pemindaian QR belum mencatat kehadiran. Pencatatan presensi QR akan tersedia pada tahap berikutnya.</span>
        </div>
    </div>
@else
    <div class="portal-soft-card mb-3">
        <div class="card-body text-center p-4 p-md-5">
            <div class="portal-icon-box mx-auto mb-3" style="height: 64px; width: 64px; {{ $isExpired ? 'background-color: rgba(247, 184, 75, .14); color: #f7b84b;' : 'background-color: rgba(240, 101, 72, .12); color: #f06548;' }}">
                <i class="ri-{{ $isExpired ? 'time-line' : 'error-warning-line' }} fs-1"></i>
            </div>
            <h5 class="fw-bold mb-2">
                {{ $isExpired ? 'QR Kedaluwarsa' : 'QR Tidak Valid' }}
            </h5>
            <p class="portal-muted fs-13 mb-3 mx-auto" style="max-width: 420px;">
                {{ $errorMessage }}
            </p>
            <a href="{{ route('generus.dashboard') }}" class="btn btn-primary rounded-pill px-4">
                Kembali ke Beranda
            </a>
        </div>
    </div>
@endif
@endsection

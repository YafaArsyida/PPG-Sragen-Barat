@extends('GENERUS.v_template')

@section('title', 'Detail Presensi')

@section('content')
@php
    $kegiatan = $presensi->ms_kegiatan_generus;
    $lokasiFinal = $kegiatan ? $kegiatan->lokasi_final : [];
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
    $namaKegiatan = optional($kegiatan)->nama_kegiatan ?? 'Kegiatan';
    $tempat = $presensi->tempat ?: ($lokasiFinal['tempat'] ?? null);
    $alamat = $presensi->alamat ?: ($lokasiFinal['alamat'] ?? null);
    $peta = $presensi->peta ?: ($lokasiFinal['peta'] ?? null);
    $tanggal = $presensi->tanggal_presensi ?: optional($kegiatan)->tanggal;
    $waktu = $presensi->waktu_hadir ?: optional($kegiatan)->waktu;
    $verifikasi = $presensi->verifikasi ? $presensi->verifikasi_label : 'Manual';
    $verifikasiIcon = match (strtolower((string) $presensi->verifikasi)) {
        'qr' => 'ri-qr-code-line',
        'kartu' => 'ri-bank-card-line',
        default => 'ri-edit-2-line',
    };
    $petaUrl = $peta && filter_var($peta, FILTER_VALIDATE_URL) ? $peta : null;
@endphp

<div class="portal-page-head">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <a href="{{ route('generus.riwayat') }}" class="btn btn-light border btn-sm rounded-circle flex-shrink-0" title="Kembali">
            <i class="ri-arrow-left-s-line"></i>
        </a>
        <div class="min-w-0">
            <h5 class="portal-page-title mb-0">Detail Presensi</h5>
            <div class="portal-page-subtitle">Informasi kehadiran kegiatan.</div>
        </div>
    </div>
    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
        <i class="ri-calendar-check-line me-1"></i>Presensi
    </span>
</div>

<div class="portal-soft-card mb-3">
    <div class="card-body p-3 p-md-4 text-center">
        <div class="portal-icon-box mx-auto mb-3" style="height: 60px; width: 60px; {{ $statusStyle }}">
            <i class="ri-calendar-check-line fs-2"></i>
        </div>
        <h5 class="fw-bold mb-1">{{ $namaKegiatan }}</h5>
        <div class="portal-muted fs-13 mb-3">
            {{ $tanggal ? \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') : '-' }}
            @if($waktu)
            &middot; {{ \Carbon\Carbon::parse($waktu)->format('H:i') }}
            @endif
        </div>
        <span class="badge bg-{{ $statusClass }}-subtle text-{{ $statusClass }} rounded-pill px-4 py-2 fs-13">
            {{ ucfirst($presensi->status_hadir) }}
        </span>
    </div>
</div>

<div class="portal-soft-card mb-3">
    <div class="card-header bg-transparent border-0 p-3">
        <h6 class="fw-bold mb-0">Informasi Kehadiran</h6>
    </div>
    <div class="card-body p-0">
        <div class="d-flex justify-content-between align-items-center gap-3 px-3 py-3 border-top">
            <span class="portal-muted fs-13">Tanggal Presensi</span>
            <span class="fw-semibold fs-13 text-end">
                {{ $presensi->tanggal_presensi ? \Carbon\Carbon::parse($presensi->tanggal_presensi)->translatedFormat('d M Y') : '-' }}
            </span>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-3 px-3 py-3 border-top">
            <span class="portal-muted fs-13">Waktu Hadir</span>
            <span class="fw-semibold fs-13 text-end">
                {{ $presensi->waktu_hadir ? \Carbon\Carbon::parse($presensi->waktu_hadir)->format('H:i') : '-' }}
            </span>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-3 px-3 py-3 border-top">
            <span class="portal-muted fs-13">Status Kehadiran</span>
            <span class="badge bg-{{ $statusClass }}-subtle text-{{ $statusClass }} rounded-pill px-3 py-2">
                {{ ucfirst($presensi->status_hadir) }}
            </span>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-3 px-3 py-3 border-top">
            <span class="portal-muted fs-13">Verifikasi</span>
            <span class="badge bg-light text-body border rounded-pill px-3 py-2">
                <i class="{{ $verifikasiIcon }} me-1"></i>
                {{ $verifikasi }}
            </span>
        </div>
    </div>
</div>

<div class="portal-soft-card mb-3">
    <div class="card-header bg-transparent border-0 p-3">
        <h6 class="fw-bold mb-0">Lokasi Kegiatan</h6>
    </div>
    <div class="card-body p-3 pt-0">
        <div class="d-flex align-items-start gap-2 mb-2">
            <div class="portal-icon-box flex-shrink-0" style="height: 36px; width: 36px;">
                <i class="ri-map-pin-line"></i>
            </div>
            <div class="min-w-0">
                <div class="fw-semibold fs-13">{{ $tempat ?: '-' }}</div>
                <div class="portal-muted fs-12">{{ $alamat ?: '-' }}</div>
            </div>
        </div>

        @if($petaUrl)
        <a href="{{ $petaUrl }}" target="_blank" rel="noopener noreferrer"
            class="btn btn-light border btn-sm rounded-pill px-3">
            <i class="ri-map-2-line me-1"></i>Buka Lokasi
        </a>
        @elseif($peta)
        <div class="portal-muted fs-12">
            <i class="ri-road-map-line me-1"></i>{{ $peta }}
        </div>
        @endif
    </div>
</div>

@if($presensi->deskripsi || optional($kegiatan)->deskripsi)
<div class="portal-soft-card">
    <div class="card-header bg-transparent border-0 p-3">
        <h6 class="fw-bold mb-0">Keterangan</h6>
    </div>
    <div class="card-body p-3 pt-0">
        <div class="portal-muted fs-13">
            {{ $presensi->deskripsi ?: optional($kegiatan)->deskripsi }}
        </div>
    </div>
</div>
@endif
@endsection

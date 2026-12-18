@extends('GENERUS.v_template')

@section('title', 'Akun Tidak Valid')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-8">
        <div class="portal-soft-card">
            <div class="card-body text-center p-4 p-md-5">
                <div class="portal-icon-box mx-auto mb-3" style="height: 60px; width: 60px; background-color: rgba(247, 184, 75, .14); color: #f7b84b;">
                    <i class="ri-user-unfollow-line fs-2"></i>
                </div>
                <h5 class="fw-bold mb-2">Akun belum terhubung</h5>
                <p class="portal-muted fs-13 mb-4">
                    Akun Generus Anda belum terhubung dengan data Generus. Portal belum dapat menampilkan
                    data presensi. Silakan hubungi pengurus atau admin untuk memperbaiki data akun.
                </p>

                <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary rounded-pill px-4 w-100">
                            <i class="ri-logout-box-r-line me-1"></i>Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="portal-soft-card mt-3">
            <div class="card-body p-3 d-flex align-items-start gap-2 fs-13 portal-muted">
                <i class="ri-information-line fs-5 flex-shrink-0"></i>
                <span>Jangan berikan kata sandi Anda kepada siapa pun, termasuk yang mengaku sebagai admin.</span>
            </div>
        </div>
    </div>
</div>
@endsection

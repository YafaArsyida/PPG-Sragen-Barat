<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kredensial Akun Generus</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 10mm 16mm;
        }

        body {
            color: #111827;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        .report-kicker {
            color: #4b5563;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .report-title {
            color: #111827;
            font-size: 18px;
            font-weight: bold;
            margin: 3px 0;
        }

        .printed {
            color: #4b5563;
            font-size: 8px;
            text-align: right;
        }

        .printed strong {
            color: #111827;
            font-size: 10px;
        }

        .filters {
            color: #4b5563;
            margin: 10px 0 8px;
        }

        .summary {
            color: #4b5563;
            margin-bottom: 8px;
        }

        .summary strong {
            color: #111827;
        }

        .records {
            border-collapse: collapse;
            width: 100%;
        }

        .records thead {
            display: table-header-group;
        }

        .records th {
            background-color: #111827;
            border: 1px solid #111827;
            color: #ffffff;
            font-size: 8px;
            padding: 7px 5px;
            text-align: center;
            text-transform: uppercase;
        }

        .records td {
            border: 1px solid #d1d5db;
            padding: 6px 5px;
            text-align: center;
            vertical-align: middle;
        }

        .records td.text-start {
            text-align: left;
        }

        .records .row-alt td {
            background-color: #f9fafb;
        }

        .records .password {
            font-weight: bold;
        }

        .records .password-changed {
            color: #4b5563;
            font-style: italic;
        }

        .empty {
            color: #4b5563;
            padding: 14px !important;
        }

        .security-note {
            border: 1px solid #f59e0b;
            background-color: #fffbeb;
            color: #78350f;
            margin-top: 12px;
            padding: 8px;
            font-size: 8px;
        }

        .page-footer {
            bottom: -9mm;
            color: #6b7280;
            font-size: 7px;
            position: fixed;
            right: 0;
            text-align: right;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="page-footer">Kredensial Akun Generus - Dokumen Internal</div>

    <table width="100%">
        <tr>
            <td width="70%">
                <div class="report-kicker">ADMINISTRASI AKUN</div>
                <div class="report-title">Kredensial Akun Generus</div>
                <div>Daftar akun portal TemanGenerus beserta informasi kelompok dan desa</div>
            </td>
            <td class="printed" width="30%" valign="top">
                DICETAK<br>
                <strong>{{ $dicetakPada }}</strong><br>
                Oleh: {{ $dicetakOleh }}
            </td>
        </tr>
    </table>

    @if(!empty($filters))
    <div class="filters">
        Filter:
        @foreach($filters as $label => $value)
            {{ ucfirst($label) }}: {{ $value }}@if(!$loop->last) | @endif
        @endforeach
    </div>
    @endif

    <div class="summary">
        Total data: <strong>{{ $total }}</strong> |
        Password default: <strong>{{ $passwordDefault }}</strong>
    </div>

    <table class="records">
        <thead>
            <tr>
                <th width="5%">No.</th>
                <th class="text-start" width="23%">Nama Generus</th>
                <th class="text-start" width="16%">Kelompok</th>
                <th class="text-start" width="14%">Desa</th>
                <th width="13%">Username</th>
                <th width="12%">Password</th>
                <th width="17%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-start"><strong>{{ $row['nama_generus'] }}</strong></td>
                    <td class="text-start">{{ $row['kelompok'] }}</td>
                    <td class="text-start">{{ $row['desa'] }}</td>
                    <td>{{ $row['username'] }}</td>
                    <td class="password {{ $row['password'] === 'Sudah diganti' ? 'password-changed' : '' }}">
                        {{ $row['password'] }}
                    </td>
                    <td>{{ $row['keterangan'] }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="7">Tidak ada data Generus yang sesuai dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="security-note">
        <strong>Catatan keamanan:</strong>
        Password hanya ditampilkan untuk akun yang masih menggunakan password default
        <strong>{{ $passwordDefault }}</strong> (wajib diganti saat login pertama).
        Password akun yang sudah diubah tidak dapat dilihat kembali oleh admin.
        Bila Generus lupa password, lakukan Reset Password sehingga akun kembali memakai password default.
    </div>
</body>
</html>

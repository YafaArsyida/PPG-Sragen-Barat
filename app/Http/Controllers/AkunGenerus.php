<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\Generus;
use App\Models\Kelompok;
use App\Services\KredensialGenerator;
use App\Services\Reports\KredensialGenerusReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class AkunGenerus extends Controller
{
    public function index()
    {
        return view('ADMINISTRASI.akun-generus.v_index');
    }

    public function cetakKredensial(Request $request, KredensialGenerusReportService $reportService)
    {
        $user = $request->user();

        abort_unless($user && in_array($user->peran, ['SUPERADMIN', 'ADMIN'], true), 403);

        $validated = $request->validate([
            'token' => ['nullable', 'string', 'max:100'],
            'desa' => ['nullable', 'integer'],
            'kelompok' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:sudah,belum,nonaktif'],
            'generus' => ['nullable', 'integer'],
        ]);

        $token = $validated['token'] ?? null;
        $tokenData = null;

        if ($token) {
            $tokenData = $request->session()->get('akun_generus_print.'.$token);

            abort_unless(
                is_array($tokenData)
                && (int) ($tokenData['user_id'] ?? 0) === (int) $user->ms_pengguna_id
                && ! empty($tokenData['generus_ids']),
                404
            );
        }

        $query = Generus::query()
            ->with(['ms_kelompok.ms_desa', 'pengguna'])
            ->whereIn(
                'ms_kelompok_id',
                Kelompok::accessibleBy($user)->select('ms_kelompok_id')
            );

        $namaDesaFilter = null;
        $namaKelompokFilter = null;

        if ($tokenData) {
            $query->whereIn(
                'ms_generus_id',
                array_values(array_unique(array_map('intval', $tokenData['generus_ids'])))
            );
        } else {
            if (! empty($validated['desa'])) {
                $desa = Desa::accessibleBy($user)->find($validated['desa']);
                $namaDesaFilter = $desa?->nama_desa;
                $query->whereHas('ms_kelompok', function ($q) use ($validated) {
                    $q->where('ms_desa_id', $validated['desa']);
                });
            }

            if (! empty($validated['kelompok'])) {
                $kelompok = Kelompok::accessibleBy($user)->find($validated['kelompok']);
                $namaKelompokFilter = $kelompok?->nama_kelompok;
                $query->where('ms_kelompok_id', $validated['kelompok']);
            }

            $search = trim((string) ($validated['search'] ?? ''));

            if ($search !== '') {
                $query->where('nama_generus', 'like', '%'.$search.'%');
            }

            $status = $validated['status'] ?? null;

            if ($status === 'sudah') {
                $query->whereHas('pengguna');
            } elseif ($status === 'belum') {
                $query->whereDoesntHave('pengguna');
            } elseif ($status === 'nonaktif') {
                $query->whereHas('pengguna', function ($q) {
                    $q->where('is_active', false);
                });
            }

            if (! empty($validated['generus'])) {
                $query->whereKey($validated['generus']);
            }
        }

        $rows = $reportService->buildRows(
            $query
                ->orderBy('nama_generus')
                ->orderBy('ms_generus_id')
                ->get()
        );

        $filters = [
            'desa' => $namaDesaFilter,
            'kelompok' => $namaKelompokFilter,
            'search' => $validated['search'] ?? null,
            'status' => $validated['status'] ?? null,
            'generus' => ! empty($validated['generus']) ? 'Generus tertentu' : null,
            'token' => $token ? 'Hasil operasi saat ini' : null,
        ];

        return Pdf::loadView('reports.akun-generus.kredensial', [
            'rows' => $rows,
            'filters' => array_filter($filters, fn ($value) => $value !== null && $value !== ''),
            'total' => count($rows),
            'passwordDefault' => KredensialGenerator::DEFAULT_PASSWORD,
            'dicetakPada' => now()->format('d/m/Y H:i'),
            'dicetakOleh' => $user->nama ?? $user->username ?? '-',
        ])
            ->setPaper('a4', 'portrait')
            ->download('kredensial-akun-generus-'.now()->format('Ymd-His').'.pdf');
    }
}

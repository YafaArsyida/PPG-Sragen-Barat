<?php

namespace App\Http\Livewire\GenerusPortal;

use App\Http\Livewire\Concerns\AuthorizesGenerusPortal;
use App\Models\PresensiKegiatanGenerus;
use Livewire\Component;
use Livewire\WithPagination;

class Riwayat extends Component
{
    use AuthorizesGenerusPortal;
    use WithPagination;

    public const PERIODE_OPTIONS = ['1', '3', '6'];

    public const STATUS_OPTIONS = ['', 'hadir', 'izin'];

    protected $paginationTheme = 'bootstrap';

    public $search = '';

    public $periode = '6';

    public $status = '';

    public function updating($property): void
    {
        if (in_array($property, ['search', 'periode', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function updatedPeriode(): void
    {
        if (! in_array((string) $this->periode, self::PERIODE_OPTIONS, true)) {
            $this->periode = '6';
        }
    }

    public function updatedStatus(): void
    {
        if (! in_array((string) $this->status, self::STATUS_OPTIONS, true)) {
            $this->status = '';
        }
    }

    public function resetFilter(): void
    {
        $this->search = '';
        $this->periode = '6';
        $this->status = '';
        $this->resetPage();
    }

    public function render()
    {
        $generus = $this->portalGenerus();

        $periode = in_array((string) $this->periode, self::PERIODE_OPTIONS, true)
            ? (int) $this->periode
            : 6;

        $tanggalMulai = now()
            ->subMonthsNoOverflow($periode)
            ->toDateString();
        $tanggalAkhir = now()->toDateString();

        $query = PresensiKegiatanGenerus::query()
            ->with([
                'ms_kegiatan_generus.ms_kelompok',
                'ms_kegiatan_generus.ms_desa',
                'ms_kegiatan_generus.ms_daerah',
            ])
            ->where('ms_generus_id', $generus->ms_generus_id)
            ->whereBetween('tanggal_presensi', [$tanggalMulai, $tanggalAkhir]);

        $search = trim((string) $this->search);

        if ($search !== '') {
            $query->whereHas('ms_kegiatan_generus', function ($kegiatanQuery) use ($search) {
                $kegiatanQuery->where('nama_kegiatan', 'like', '%'.$search.'%');
            });
        }

        if (in_array((string) $this->status, ['hadir', 'izin'], true)) {
            $query->where('status_hadir', $this->status);
        }

        $listPresensi = $query
            ->orderByDesc('tanggal_presensi')
            ->orderByDesc('waktu_hadir')
            ->orderByDesc('presensi_kegiatan_generus_id')
            ->paginate(10);

        return view('livewire.generus-portal.riwayat', [
            'listPresensi' => $listPresensi,
        ]);
    }
}

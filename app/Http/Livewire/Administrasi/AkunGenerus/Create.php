<?php

namespace App\Http\Livewire\Administrasi\AkunGenerus;

use App\Exports\KredensialGenerusExport;
use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use App\Models\Kelompok;
use App\Services\GenerusAccountService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Create extends Component
{
    use AuthorizesDataScope;

    public $selectedDesa = '';

    public $selectedKelompok = '';

    public $search = '';

    public $statusAkun = '';

    public $credentials = [];

    public $credentialLabel = '';

    public $printToken = '';

    public $summary = [];

    public $showConfirmation = false;

    public $confirmationMode = null;

    public $confirmationLabel = '';

    public $confirmationTotal = 0;

    public $confirmationMissing = 0;

    public $pendingFilters = [];

    protected $listeners = [
        'parameterUpdated',
        'generateAllMissing',
        'generateFiltered',
        'generateForGenerus',
        'prepareGenerateAll',
        'prepareGenerateFiltered',
    ];

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && in_array($user->peran, ['SUPERADMIN', 'ADMIN'], true), 403);
    }

    public function parameterUpdated($desaId): void
    {
        $this->ensureDesaAccessible($desaId);
        $this->selectedDesa = $desaId ?? '';
    }

    protected function baseQuery(): Builder
    {
        return Generus::query()
            ->whereIn(
                'ms_kelompok_id',
                Kelompok::accessibleBy(auth()->user())->select('ms_kelompok_id')
            );
    }

    protected function filteredQuery($desaId = null, $kelompokId = null, $search = null, $statusAkun = null): Builder
    {
        $query = $this->baseQuery();

        if ($desaId) {
            $query->whereHas('ms_kelompok', function ($q) use ($desaId) {
                $q->where('ms_desa_id', $desaId);
            });
        }

        if ($kelompokId) {
            $query->where('ms_kelompok_id', $kelompokId);
        }

        $search = trim((string) $search);

        if ($search !== '') {
            $query->where('nama_generus', 'like', '%'.$search.'%');
        }

        if ($statusAkun === 'sudah') {
            $query->whereHas('pengguna');
        } elseif ($statusAkun === 'belum') {
            $query->whereDoesntHave('pengguna');
        } elseif ($statusAkun === 'nonaktif') {
            $query->whereHas('pengguna', function ($q) {
                $q->where('is_active', false);
            });
        }

        return $query;
    }

    public function prepareGenerateAll(): void
    {
        $this->authorizeManagement();

        $this->resetResultState();
        $query = $this->baseQuery();

        $this->confirmationMode = 'all';
        $this->confirmationLabel = 'Generate Semua Akun';
        $this->confirmationTotal = (clone $query)->count();
        $this->confirmationMissing = (clone $query)->whereDoesntHave('pengguna')->count();
        $this->pendingFilters = [];
        $this->showConfirmation = true;
    }

    public function prepareGenerateFiltered($desaId = null, $kelompokId = null, $search = null, $statusAkun = null): void
    {
        $this->authorizeManagement();

        $desaId = $desaId ?? $this->selectedDesa;
        $kelompokId = $kelompokId ?? $this->selectedKelompok;
        $search = $search ?? $this->search;
        $statusAkun = $statusAkun ?? $this->statusAkun;

        if (! $desaId && ! $kelompokId && trim((string) $search) === '' && ! $statusAkun) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Pilih desa, kelompok, atau filter terlebih dahulu.',
            ]);

            return;
        }

        $this->ensureDesaAccessible($desaId);
        $this->ensureKelompokAccessible($kelompokId);

        $this->resetResultState();
        $query = $this->filteredQuery($desaId, $kelompokId, $search, $statusAkun);

        $this->confirmationMode = 'filtered';
        $this->confirmationLabel = 'Generate Akun sesuai Filter';
        $this->confirmationTotal = (clone $query)->count();
        $this->confirmationMissing = (clone $query)->whereDoesntHave('pengguna')->count();
        $this->pendingFilters = [
            'desaId' => $desaId,
            'kelompokId' => $kelompokId,
            'search' => $search,
            'statusAkun' => $statusAkun,
        ];
        $this->showConfirmation = true;
    }

    public function confirmGenerate(): void
    {
        $this->authorizeManagement();

        $mode = $this->confirmationMode;
        $filters = $this->pendingFilters;

        $this->showConfirmation = false;

        if ($mode === 'all') {
            $this->generateAllMissing();

            return;
        }

        if ($mode === 'filtered') {
            $this->generateFiltered(
                $filters['desaId'] ?? null,
                $filters['kelompokId'] ?? null,
                $filters['search'] ?? null,
                $filters['statusAkun'] ?? null
            );
        }
    }

    public function cancelGenerate(): void
    {
        $this->showConfirmation = false;
        $this->confirmationMode = null;
        $this->confirmationLabel = '';
        $this->pendingFilters = [];
    }

    public function generateAllMissing(): void
    {
        $this->authorizeManagement();

        $ids = $this->baseQuery()
            ->pluck('ms_generus_id')
            ->all();

        $this->runGenerate($ids, 'Generate Semua Akun');
    }

    public function generateFiltered($desaId = null, $kelompokId = null, $search = null, $statusAkun = null): void
    {
        $this->authorizeManagement();

        $desaId = $desaId ?? $this->selectedDesa;
        $kelompokId = $kelompokId ?? $this->selectedKelompok;
        $search = $search ?? $this->search;
        $statusAkun = $statusAkun ?? $this->statusAkun;

        if (! $desaId && ! $kelompokId && trim((string) $search) === '' && ! $statusAkun) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Pilih desa atau kelompok terlebih dahulu.',
            ]);

            return;
        }

        $this->ensureDesaAccessible($desaId);
        $this->ensureKelompokAccessible($kelompokId);

        $ids = $this->filteredQuery($desaId, $kelompokId, $search, $statusAkun)
            ->pluck('ms_generus_id')
            ->all();

        $this->runGenerate($ids, 'Generate Akun sesuai Filter');
    }

    public function generateForGenerus($generusId): void
    {
        $this->authorizeManagement();
        $this->ensureGenerusAccessible($generusId);

        $this->runGenerate([(int) $generusId], 'Generate Akun');
    }

    protected function runGenerate(array $generusIds, string $label): void
    {
        $this->showConfirmation = false;

        try {
            $result = app(GenerusAccountService::class)
                ->generateBulkForGenerusIds($generusIds);

            $this->summary = $result;
            $this->credentials = $result['credentials'];
            $this->credentialLabel = $label.' ('.$result['created'].' akun dibuat)';
            $this->storePrintToken();

            $this->emit('AkunGenerusIndex');

            if ($result['created'] > 0) {
                $message = $result['created'].' akun Generus berhasil dibuat.';

                if ($result['skipped'] > 0) {
                    $message .= ' '.$result['skipped'].' Generus dilewati karena sudah memiliki akun.';
                }

                if ($result['failed'] > 0) {
                    $message .= ' '.$result['failed'].' gagal diproses.';
                }

                $this->dispatchBrowserEvent('alertify-success', [
                    'message' => $message,
                ]);

                return;
            }

            $message = $result['skipped'] > 0
                ? 'Tidak ada akun baru. Semua Generus yang dipilih sudah memiliki akun.'
                : 'Tidak ada Generus yang perlu dibuatkan akun.';

            if ($result['failed'] > 0) {
                $message = 'Generate akun gagal untuk '.$result['failed'].' Generus.';
            }

            $this->dispatchBrowserEvent('alertify-error', [
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal membuat akun generus', ['exception' => get_class($e)]);

            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Gagal membuat akun Generus. Silakan coba lagi.',
            ]);
        }
    }

    private function forgetPrintToken(): void
    {
        if ($this->printToken !== '') {
            session()->forget('akun_generus_print.'.$this->printToken);
        }

        $this->printToken = '';
    }

    private function storePrintToken(): void
    {
        $this->forgetPrintToken();

        $generusIds = collect($this->credentials)
            ->pluck('ms_generus_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($generusIds)) {
            return;
        }

        $this->printToken = Str::random(40);

        session()->put('akun_generus_print.'.$this->printToken, [
            'user_id' => (int) auth()->id(),
            'generus_ids' => $generusIds,
        ]);
    }

    private function resetResultState(): void
    {
        $this->forgetPrintToken();
        $this->credentials = [];
        $this->credentialLabel = '';
        $this->summary = [];
        $this->showConfirmation = false;
        $this->confirmationMode = null;
        $this->confirmationLabel = '';
        $this->confirmationTotal = 0;
        $this->confirmationMissing = 0;
        $this->pendingFilters = [];
    }

    public function closeCredentials(): void
    {
        $this->resetResultState();
    }

    public function exportCredentials()
    {
        $this->authorizeManagement();

        if (empty($this->credentials)) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Tidak ada kredensial untuk diekspor.',
            ]);

            return null;
        }

        return Excel::download(
            new KredensialGenerusExport($this->credentials),
            'kredensial-generus-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function render()
    {
        $this->authorizeManagement();
        $this->ensureDesaAccessible($this->selectedDesa);

        return view('livewire.administrasi.akun-generus.create');
    }
}

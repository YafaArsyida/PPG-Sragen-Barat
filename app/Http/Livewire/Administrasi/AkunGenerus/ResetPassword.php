<?php

namespace App\Http\Livewire\Administrasi\AkunGenerus;

use App\Exports\KredensialGenerusExport;
use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use App\Services\GenerusAccountService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class ResetPassword extends Component
{
    use AuthorizesDataScope;

    public $resetTargetId = null;

    public $resetTargetName = '';

    public $credentials = [];

    public $printToken = '';

    protected $listeners = [
        'prepareResetPassword',
    ];

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && in_array($user->peran, ['SUPERADMIN', 'ADMIN'], true), 403);
    }

    public function prepareResetPassword($generusId): void
    {
        $this->authorizeManagement();
        $this->ensureGenerusAccessible($generusId);
        $this->forgetPrintToken();
        $this->resetTargetId = null;
        $this->resetTargetName = '';
        $this->credentials = [];

        $generus = Generus::with('pengguna')->findOrFail($generusId);

        if (! $generus->pengguna) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Generus ini belum memiliki akun.',
            ]);

            return;
        }

        $this->resetTargetId = $generus->ms_generus_id;
        $this->resetTargetName = $generus->nama_generus;
        $this->credentials = [];
    }

    public function cancelResetPassword(): void
    {
        $this->forgetPrintToken();
        $this->resetTargetId = null;
        $this->resetTargetName = '';
        $this->credentials = [];
    }

    private function forgetPrintToken(): void
    {
        if ($this->printToken !== '') {
            session()->forget('akun_generus_print.'.$this->printToken);
        }

        $this->printToken = '';
    }

    private function storePrintToken(int $generusId): void
    {
        $this->forgetPrintToken();

        $this->printToken = Str::random(40);

        session()->put('akun_generus_print.'.$this->printToken, [
            'user_id' => (int) auth()->id(),
            'generus_ids' => [$generusId],
        ]);
    }

    public function confirmResetPassword(): void
    {
        $this->authorizeManagement();

        if (! $this->resetTargetId) {
            return;
        }

        $this->ensureGenerusAccessible($this->resetTargetId);

        try {
            $credential = app(GenerusAccountService::class)
                ->resetPasswordForGenerus((int) $this->resetTargetId);

            if (! $credential) {
                $this->dispatchBrowserEvent('alertify-error', [
                    'message' => 'Akun Generus tidak ditemukan.',
                ]);

                return;
            }

            $this->credentials = [$credential];
            $this->storePrintToken((int) $this->resetTargetId);
            $this->emit('AkunGenerusIndex');
            $this->dispatchBrowserEvent('alertify-success', [
                'message' => 'Password akun Generus berhasil direset.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal reset password generus', ['exception' => get_class($e)]);

            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Gagal reset password. Silakan coba lagi.',
            ]);
        }
    }

    public function closeModal(): void
    {
        $this->cancelResetPassword();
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

        return view('livewire.administrasi.akun-generus.reset-password');
    }
}

<?php

namespace App\Http\Livewire\Parameter;

use App\Models\Desa as ModelsDesa;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Desa extends Component
{
    public $selectedDesa = null;

    private function getDesaQuery()
    {
        $user = Auth::user();

        // SUPERADMIN
        if ($user->peran === 'SUPERADMIN') {
            return ModelsDesa::query();
        }

        $aksesPengguna = $user->ms_akses_pengguna;

        if ($aksesPengguna->isEmpty()) {
            return ModelsDesa::query()->whereRaw('1 = 0');
        }

        // Memiliki akses seluruh daerah
        if ($aksesPengguna->contains('scope_type', 'daerah')) {
            return ModelsDesa::query();
        }

        $query = ModelsDesa::query();

        $query->where(function ($q) use ($aksesPengguna) {

            foreach ($aksesPengguna as $akses) {

                switch ($akses->scope_type) {

                    // akses desa -> desa tersebut
                    case 'desa':

                        $q->orWhere('ms_desa_id', $akses->scope_id);

                        break;

                    // akses kelompok -> desa dari kelompok tersebut
                    case 'kelompok':

                        $q->orWhereIn(
                            'ms_desa_id', Kelompok::query()
                            ->where('ms_kelompok_id', $akses->scope_id)
                            ->pluck('ms_desa_id')
                        );

                        break;
                }
            }
        });

        return $query;
    }

    public function mount()
    {
        $this->selectedDesa = $this->getDesaQuery()
            ->orderBy('nama_desa')
            ->value('ms_desa_id');
    }

    public function updatedSelectedDesa()
    {
        if ($this->selectedDesa !== null) {
            abort_unless(
                $this->getDesaQuery()->where('ms_desa_id', $this->selectedDesa)->exists(),
                403
            );
        }

        $this->checkAndEmitParameters();
    }

    private function checkAndEmitParameters()
    {
        if ($this->selectedDesa !== null) {
            $this->emit('parameterUpdated', $this->selectedDesa);
            $this->dispatchBrowserEvent('alertify-success', ['message' => 'Memperbarui...']);
        }
    }

    public function refreshParameters()
    {
        $this->selectedDesa = null;
        $this->emit('parameterUpdated', null);
    }

    public function render()
    {
        if ($this->selectedDesa !== null) {
            abort_unless(
                $this->getDesaQuery()->where('ms_desa_id', $this->selectedDesa)->exists(),
                403
            );
        }

        return view('livewire.parameter.desa', [
            'select_desa' => $this->getDesaQuery()
                ->orderBy('nama_desa')
                ->get(),
        ]);
    }
}

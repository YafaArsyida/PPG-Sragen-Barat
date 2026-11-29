<?php

namespace App\Http\Livewire\Parameter;

use App\Models\Desa as ModelsDesa;
use App\Models\Kelompok;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Desa extends Component
{
    public $selectedDesa = null;

    private function getDesaQuery()
    {
        return ModelsDesa::query();
    }

    public function mount()
    {
        $this->selectedDesa = $this->getDesaQuery()
            ->orderBy('nama_desa')
            ->value('ms_desa_id');
    }

    public function updatedSelectedDesa()
    {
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
        return view('livewire.parameter.desa', [
            'select_desa' => $this->getDesaQuery()
                ->orderBy('nama_desa')
                ->get(),
        ]);
    }
}

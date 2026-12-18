<?php

namespace App\Http\Livewire\Administrasi\Generus;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use App\Models\Kelompok;
use App\Services\GenerusAccountService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Create extends Component
{
    use AuthorizesDataScope;

    public $ms_kelompok_id;
    public $nama_generus;
    public $nomor_kartu;
    public $nomor_telepon;
    public $tempat_lahir;
    public $tanggal_lahir;
    public $jenis_kelamin;
    public $alamat;
    public $deskripsi;
    public $buat_akun = false;

    public $selectedDesa = null; // optional untuk filter kelompok kalau mau

    protected $listeners = ['GenerusCreate', 'parameterUpdated'];

    public function GenerusCreate()
    {
        $this->resetInput();
        $this->emitSelf('render');
    }

    public function parameterUpdated($desaId)
    {
        $this->ensureDesaAccessible($desaId);

        $this->selectedDesa = $desaId;
    }

    protected function rules()
    {
        return [
            'ms_kelompok_id' => 'required|exists:ms_kelompok,ms_kelompok_id',
            'nama_generus'   => 'required|string|min:3|max:150',
            'nomor_kartu'    => [
                'nullable',
                'string',
                'max:50',
                function ($attribute, $value, $fail) {
                    $nomorKartu = $this->cleanNomorKartu($value);

                    if ($nomorKartu === null) {
                        return;
                    }

                    if (Generus::query()->where('nomor_kartu', $nomorKartu)->exists()) {
                        $fail('Nomor kartu sudah digunakan.');
                    }
                },
            ],
            'nomor_telepon'   => 'nullable|string|max:20',
            'tempat_lahir'   => 'nullable|string|max:120',
            'tanggal_lahir'  => 'required|date',
            'jenis_kelamin'  => 'required|in:laki-laki,perempuan',
            'alamat'         => 'nullable|string|max:255',
            'deskripsi'      => 'nullable|string|max:500',
            'buat_akun'      => 'boolean',
        ];
    }

    protected $messages = [
        'ms_kelompok_id.required' => 'Pilih kelompok terlebih dahulu.',
        'ms_kelompok_id.exists'   => 'Kelompok tidak valid.',

        'nama_generus.required' => 'Nama generus wajib diisi.',
        'nama_generus.min'      => 'Nama terlalu pendek.',
        'nama_generus.max'      => 'Nama terlalu panjang.',

        'nomor_kartu.max'       => 'Nomor kartu maksimal 50 karakter.',

        'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',

        'jenis_kelamin.required' => 'Pilih jenis kelamin.',
        'jenis_kelamin.in'       => 'Jenis kelamin tidak valid.',
    ];

    private function cleanNomorKartu($value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    public function updated($fields)
    {
        $this->validateOnly($fields);
    }

    public function save()
    {
        $this->nomor_kartu = $this->cleanNomorKartu($this->nomor_kartu);

        $validated = $this->validate();

        $this->ensureKelompokAccessible($this->ms_kelompok_id);

        $buatAkun = (bool) $this->buat_akun;

        DB::beginTransaction();
        try {

            $generus = Generus::create([
                'ms_kelompok_id' => $this->ms_kelompok_id,
                'nama_generus'   => $this->nama_generus,
                'nomor_kartu'    => $this->nomor_kartu,
                'nomor_telepon'   => $this->nomor_telepon,
                'tempat_lahir'   => $this->tempat_lahir,
                'tanggal_lahir'  => $this->tanggal_lahir,
                'jenis_kelamin'  => $this->jenis_kelamin,
                'alamat'         => $this->alamat,
                'deskripsi'      => $this->deskripsi,
            ]);

            if ($buatAkun) {
                $result = app(GenerusAccountService::class)
                    ->generateBulkForGenerusIds([(int) $generus->ms_generus_id]);

                $created = (int) ($result['created'] ?? 0);
                $failed = (int) ($result['failed'] ?? 0);

                if ($created !== 1 || $failed > 0 || ! $generus->pengguna()->exists()) {
                    throw new \RuntimeException('Akun login Generus gagal dibuat.');
                }
            }

            DB::commit();

            $this->dispatchBrowserEvent('alertify-success', [
                'message' => $buatAkun
                    ? 'Berhasil menambah data generus beserta akun login!'
                    : 'Berhasil menambah data generus!'
            ]);

            $this->dispatchBrowserEvent('hide-modal', [
                'modalId' => 'ModalGenerusCreate'
            ]);

            $this->emit('GenerusIndex');
            $this->resetInput();
        } catch (\Throwable $e) {
            DB::rollBack();

            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function resetInput()
    {
        $this->ms_kelompok_id = '';
        $this->nama_generus = '';
        $this->nomor_kartu = '';
        $this->nomor_telepon = '';
        $this->tempat_lahir = '';
        $this->tanggal_lahir = '';
        $this->jenis_kelamin = '';
        $this->alamat = '';
        $this->deskripsi = '';
        $this->buat_akun = false;
    }

    public function render()
    {
        $this->ensureDesaAccessible($this->selectedDesa);

        $kelompokQuery = Kelompok::accessibleBy(auth()->user())
            ->orderBy('nama_kelompok');

        if ($this->selectedDesa) {
            $kelompokQuery->where('ms_desa_id', $this->selectedDesa);
        }

        return view('livewire.administrasi.generus.create', [
            'listKelompok' => $kelompokQuery->get()
        ]);
    }
}

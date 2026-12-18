<?php

namespace App\Http\Livewire\GenerusPortal;

use App\Http\Livewire\Concerns\AuthorizesGenerusPortal;
use App\Models\User;
use App\Services\UsernameGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class PengaturanAkun extends Component
{
    use AuthorizesGenerusPortal;

    public $username = '';

    public $current_password = '';

    public $password = '';

    public $password_confirmation = '';

    public $usernameSuccessMessage = '';

    public $passwordSuccessMessage = '';

    public $showCurrentPassword = false;

    public $showPassword = false;

    public $showPasswordConfirmation = false;

    public function mount(): void
    {
        $this->username = (string) (auth()->user()->username ?? '');
    }

    public function updateUsername(): void
    {
        $user = auth()->user();
        $this->portalGenerus(true);

        $this->resetErrorBag(['username']);
        $this->usernameSuccessMessage = '';

        $normalized = UsernameGenerator::normalize($this->username);
        $this->username = $normalized ?? '';

        try {
            $validated = $this->validate([
                'username' => [
                    'required',
                    'string',
                    'max:'.UsernameGenerator::MAX_LENGTH,
                    'regex:/^[a-z0-9](?:[a-z0-9._-]*[a-z0-9])?$/',
                    function ($attribute, $value, $fail) use ($user) {
                        $exists = User::query()
                            ->whereRaw('LOWER(username) = ?', [strtolower((string) $value)])
                            ->where('ms_pengguna_id', '!=', $user->ms_pengguna_id)
                            ->exists();

                        if ($exists) {
                            $fail('Username sudah digunakan.');
                        }
                    },
                ],
            ], [
                'username.required' => 'Username wajib diisi dan harus mengandung huruf atau angka.',
                'username.max' => 'Username maksimal '.UsernameGenerator::MAX_LENGTH.' karakter.',
                'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            ]);
        } catch (ValidationException $e) {
            $this->notifyError('Username gagal diperbarui. Periksa kembali data yang dimasukkan.');

            throw $e;
        }

        try {
            DB::table('ms_pengguna')
                ->where('ms_pengguna_id', $user->ms_pengguna_id)
                ->update([
                    'username' => $validated['username'],
                    'updated_at' => now()->toDateTimeString(),
                ]);
        } catch (QueryException $e) {
            if ($this->isDuplicateKey($e)) {
                $this->addError('username', 'Username sudah digunakan.');
                $this->notifyError('Username sudah digunakan.');

                return;
            }

            throw $e;
        }

        $user->refresh();
        $this->username = (string) $user->username;
        $this->usernameSuccessMessage = 'Username berhasil diubah.';
        $this->notifySuccess('Username berhasil diubah.');
    }

    public function updatePassword(): void
    {
        $user = auth()->user();
        $this->portalGenerus(true);

        $this->resetErrorBag(['current_password', 'password']);
        $this->passwordSuccessMessage = '';

        try {
            $this->validate([
                'current_password' => ['required'],
                'password' => ['required', 'string', 'min:6', 'confirmed'],
            ], [
                'current_password.required' => 'Password lama wajib diisi.',
                'password.required' => 'Password baru wajib diisi.',
                'password.min' => 'Password baru minimal 6 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
            ]);
        } catch (ValidationException $e) {
            $this->notifyError('Password gagal diperbarui. Periksa kembali data yang dimasukkan.');

            throw $e;
        }

        if (! Hash::check((string) $this->current_password, (string) $user->password)) {
            $this->addError('current_password', 'Password lama tidak sesuai.');
            $this->notifyError('Password lama tidak sesuai.');

            return;
        }

        if (Hash::check((string) $this->password, (string) $user->password)) {
            $this->addError('password', 'Password baru harus berbeda dari password lama.');
            $this->notifyError('Password baru harus berbeda dari password lama.');

            return;
        }

        DB::table('ms_pengguna')
            ->where('ms_pengguna_id', $user->ms_pengguna_id)
            ->update([
                'password' => Hash::make($this->password),
                'must_change_password' => 0,
                'updated_at' => now()->toDateTimeString(),
            ]);

        $user->refresh();

        $this->current_password = '';
        $this->password = '';
        $this->password_confirmation = '';
        $this->showCurrentPassword = false;
        $this->showPassword = false;
        $this->showPasswordConfirmation = false;
        $this->passwordSuccessMessage = 'Password berhasil diubah.';
        $this->notifySuccess('Password berhasil diubah.');
    }

    private function notifySuccess(string $message): void
    {
        $this->dispatchBrowserEvent('alertify-success', ['message' => $message]);
    }

    private function notifyError(string $message): void
    {
        $this->dispatchBrowserEvent('alertify-error', ['message' => $message]);
    }

    private function isDuplicateKey(QueryException $e): bool
    {
        return (string) $e->getCode() === '23000'
            || str_contains(strtolower($e->getMessage()), 'duplicate');
    }

    public function render()
    {
        $generus = $this->portalGenerus(true);
        $user = auth()->user();

        return view('livewire.generus-portal.pengaturan-akun', [
            'generus' => $generus,
            'user' => $user,
            'mustChangePassword' => (bool) $user->must_change_password,
        ]);
    }
}

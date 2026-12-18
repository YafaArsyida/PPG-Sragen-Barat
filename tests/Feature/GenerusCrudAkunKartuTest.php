<?php

namespace Tests\Feature;

use App\Http\Livewire\Administrasi\Generus\Create;
use App\Http\Livewire\Administrasi\Generus\Detail;
use App\Http\Livewire\Administrasi\Generus\Edit;
use App\Http\Livewire\GenerusPortal\PengaturanAkun;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\Kelompok;
use App\Models\User;
use App\Services\GenerusAccountService;
use App\Services\KredensialGenerator;
use App\Services\UsernameGenerator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class GenerusCrudAkunKartuTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(string $peran = 'SUPERADMIN'): User
    {
        return User::create([
            'nama' => 'Admin Generus Test',
            'username' => 'adm'.Str::lower(Str::random(10)),
            'email' => 'admin.generus.'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'secret-password',
            'peran' => $peran,
            'is_active' => true,
        ]);
    }

    private function makeDesa(string $name): Desa
    {
        return Desa::create(['nama_desa' => $name]);
    }

    private function makeKelompok(Desa $desa, string $name): Kelompok
    {
        return Kelompok::create([
            'ms_desa_id' => $desa->ms_desa_id,
            'nama_kelompok' => $name,
        ]);
    }

    private function makeGenerus(Kelompok $kelompok, string $name, array $overrides = []): Generus
    {
        return Generus::create(array_merge([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_generus' => $name,
            'jenis_kelamin' => 'laki-laki',
            'status_generus' => 'sambung',
        ], $overrides));
    }

    private function makeAccount(Generus $generus, string $username, string $password = 'password-lama', array $overrides = []): User
    {
        return User::create(array_merge([
            'nama' => $username,
            'username' => $username,
            'email' => null,
            'password' => $password,
            'peran' => 'GENERUS',
            'ms_generus_id' => $generus->ms_generus_id,
            'is_active' => true,
        ], $overrides));
    }

    private function uniqueFirstName(string $prefix = 'gen'): string
    {
        return $prefix.Str::lower(Str::random(8));
    }

    private function fillCreate($component, Kelompok $kelompok, string $name, array $overrides = [])
    {
        return $component
            ->set('ms_kelompok_id', $kelompok->ms_kelompok_id)
            ->set('nama_generus', $name)
            ->set('tanggal_lahir', '2010-01-15')
            ->set('jenis_kelamin', 'laki-laki')
            ->set($overrides);
    }

    public function test_create_generus_tanpa_membuat_akun(): void
    {
        $desa = $this->makeDesa('Desa Create No Account');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Create No Account');
        $name = 'Generus '.Str::upper(Str::random(6));

        $this->actingAs($this->makeAdmin());

        Livewire::test(Create::class)
            ->tap(fn ($component) => $this->fillCreate($component, $kelompok, $name))
            ->assertSet('buat_akun', false)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatchedBrowserEvent('alertify-success');

        $generus = Generus::where('nama_generus', strtoupper($name))->firstOrFail();

        $this->assertNull($generus->pengguna);
        $this->assertSame(0, User::where('ms_generus_id', $generus->ms_generus_id)->count());
    }

    public function test_create_generus_sekaligus_membuat_akun(): void
    {
        $desa = $this->makeDesa('Desa Create Account');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Create Account');
        $firstName = $this->uniqueFirstName();
        $name = $firstName.' Fauzi';

        $this->actingAs($this->makeAdmin());

        Livewire::test(Create::class)
            ->tap(fn ($component) => $this->fillCreate($component, $kelompok, $name, [
                'buat_akun' => true,
            ]))
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatchedBrowserEvent('alertify-success');

        $generus = Generus::where('nama_generus', strtoupper($name))->firstOrFail();
        $account = User::where('ms_generus_id', $generus->ms_generus_id)->firstOrFail();

        $this->assertSame($firstName, $account->username);
        $this->assertSame('GENERUS', $account->peran);
        $this->assertTrue((bool) $account->is_active);
        $this->assertNull($account->email);
        $this->assertTrue((bool) $account->must_change_password);
        $this->assertSame($generus->ms_generus_id, $account->ms_generus_id);
        $this->assertTrue(Hash::check('123456', $account->password));
        $this->assertNotSame('123456', $account->password);
        $this->assertNotNull($generus->fresh()->pengguna);
        $this->assertSame($generus->ms_generus_id, $generus->fresh()->pengguna->ms_generus_id);

        $rawPassword = DB::table('ms_pengguna')
            ->where('ms_pengguna_id', $account->ms_pengguna_id)
            ->value('password');

        $this->assertNotSame('123456', $rawPassword);
        $this->assertTrue(Hash::check('123456', $rawPassword));
    }

    public function test_username_akun_menggunakan_nama_ternormalisasi(): void
    {
        $desa = $this->makeDesa('Desa Username Nama');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Username Nama');
        $firstName = $this->uniqueFirstName('eva');
        $name = $firstName.' Dwi Lestari';

        $this->actingAs($this->makeAdmin());

        Livewire::test(Create::class)
            ->tap(fn ($component) => $this->fillCreate($component, $kelompok, $name, [
                'buat_akun' => true,
            ]))
            ->call('save')
            ->assertHasNoErrors();

        $generus = Generus::where('nama_generus', strtoupper($name))->firstOrFail();

        $this->assertSame($firstName, $generus->pengguna->username);
    }

    public function test_username_duplikat_mendapatkan_suffix(): void
    {
        $desa = $this->makeDesa('Desa Username Duplikat');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Username Duplikat');
        $base = $this->uniqueFirstName('dup');
        $name = $base.' Extra';

        User::create([
            'nama' => 'Pemilik '.$base,
            'username' => $base,
            'email' => null,
            'password' => 'secret-password',
            'peran' => 'ADMIN',
            'is_active' => true,
        ]);

        $this->actingAs($this->makeAdmin());

        Livewire::test(Create::class)
            ->tap(fn ($component) => $this->fillCreate($component, $kelompok, $name, [
                'buat_akun' => true,
            ]))
            ->call('save')
            ->assertHasNoErrors();

        $generus = Generus::where('nama_generus', strtoupper($name))->firstOrFail();

        $this->assertSame($base.'1', $generus->pengguna->username);
    }

    public function test_kegagalan_pembuatan_akun_tidak_menghasilkan_data_parsial(): void
    {
        $desa = $this->makeDesa('Desa Rollback Akun');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Rollback Akun');
        $name = 'Rollback '.Str::upper(Str::random(6));

        $failingService = new class(app(UsernameGenerator::class), app(KredensialGenerator::class)) extends GenerusAccountService {
            public function generateBulkForGenerusIds(array $generusIds, int $maxAttempts = 3): array
            {
                return [
                    'processed' => count($generusIds),
                    'created' => 0,
                    'skipped' => 0,
                    'failed' => 1,
                    'failures' => [],
                    'credentials' => [],
                ];
            }
        };

        $this->app->instance(GenerusAccountService::class, $failingService);
        $this->actingAs($this->makeAdmin());

        Livewire::test(Create::class)
            ->tap(fn ($component) => $this->fillCreate($component, $kelompok, $name, [
                'buat_akun' => true,
            ]))
            ->call('save')
            ->assertDispatchedBrowserEvent('alertify-error');

        $this->assertDatabaseMissing('ms_generus', [
            'nama_generus' => strtoupper($name),
        ]);
        $this->assertSame(0, User::where('nama', strtoupper($name))->count());
    }

    public function test_detail_generus_tanpa_akun_tetap_dapat_dibuka(): void
    {
        $desa = $this->makeDesa('Desa Detail Tanpa Akun');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Detail Tanpa Akun');
        $generus = $this->makeGenerus($kelompok, 'Generus Tanpa Akun');

        $this->actingAs($this->makeAdmin());

        Livewire::test(Detail::class)
            ->call('GenerusDetail', $generus->ms_generus_id)
            ->assertSee('Informasi Akun Login')
            ->assertSee('Belum memiliki akun')
            ->assertSee('Belum memiliki nomor kartu');
    }

    public function test_detail_generus_menampilkan_informasi_akun(): void
    {
        $desa = $this->makeDesa('Desa Detail Akun');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Detail Akun');
        $generus = $this->makeGenerus($kelompok, 'Generus Detail Akun');
        $username = $this->uniqueFirstName('akun');
        $this->makeAccount($generus, $username, 'password-lama', [
            'must_change_password' => true,
        ]);

        $this->actingAs($this->makeAdmin());

        Livewire::test(Detail::class)
            ->call('GenerusDetail', $generus->ms_generus_id)
            ->assertSee('Informasi Akun Login')
            ->assertSee($username)
            ->assertSee('GENERUS')
            ->assertSee('Aktif')
            ->assertSee('Masih menggunakan password awal')
            ->assertDontSee('password-lama');
    }

    public function test_status_password_default_ditampilkan_dengan_benar(): void
    {
        $desa = $this->makeDesa('Desa Password Status');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Password Status');
        $generusDefault = $this->makeGenerus($kelompok, 'Generus Password Default');
        $generusChanged = $this->makeGenerus($kelompok, 'Generus Password Changed');

        $this->makeAccount($generusDefault, $this->uniqueFirstName('def'), '123456', [
            'must_change_password' => true,
        ]);
        $this->makeAccount($generusChanged, $this->uniqueFirstName('chg'), 'PasswordBaru123', [
            'must_change_password' => false,
        ]);

        $this->actingAs($this->makeAdmin());

        Livewire::test(Detail::class)
            ->call('GenerusDetail', $generusDefault->ms_generus_id)
            ->assertSee('Masih menggunakan password awal');

        Livewire::test(Detail::class)
            ->call('GenerusDetail', $generusChanged->ms_generus_id)
            ->assertSee('Password sudah diperbarui')
            ->assertDontSee('Masih menggunakan password awal');
    }

    public function test_perubahan_password_memperbarui_penanda(): void
    {
        $desa = $this->makeDesa('Desa Ubah Password Penanda');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Ubah Password Penanda');
        $generus = $this->makeGenerus($kelompok, 'Generus Ubah Password Penanda');
        $account = $this->makeAccount($generus, $this->uniqueFirstName('pwd'), '123456', [
            'must_change_password' => true,
        ]);

        $this->actingAs($account);

        Livewire::test(PengaturanAkun::class)
            ->set('current_password', '123456')
            ->set('password', 'PasswordBaru123')
            ->set('password_confirmation', 'PasswordBaru123')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $account->refresh();

        $this->assertFalse((bool) $account->must_change_password);
        $this->assertTrue(Hash::check('PasswordBaru123', $account->password));
    }

    public function test_akun_lama_tidak_salah_ditandai_password_default(): void
    {
        $desa = $this->makeDesa('Desa Akun Lama Penanda');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Akun Lama Penanda');
        $generus = $this->makeGenerus($kelompok, 'Generus Akun Lama Penanda');
        $account = $this->makeAccount($generus, $this->uniqueFirstName('old'), 'password-lama');

        $this->assertFalse((bool) $account->fresh()->must_change_password);

        $this->actingAs($this->makeAdmin());

        Livewire::test(Detail::class)
            ->call('GenerusDetail', $generus->ms_generus_id)
            ->assertSee('Password sudah diperbarui')
            ->assertDontSee('Masih menggunakan password awal');
    }

    public function test_reset_password_default_mengaktifkan_kembali_penanda(): void
    {
        $desa = $this->makeDesa('Desa Reset Penanda');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Reset Penanda');
        $generus = $this->makeGenerus($kelompok, 'Generus Reset Penanda');
        $account = $this->makeAccount($generus, $this->uniqueFirstName('rst'), 'PasswordLama123', [
            'must_change_password' => false,
        ]);

        $this->assertFalse((bool) $account->fresh()->must_change_password);

        app(GenerusAccountService::class)->resetPasswordForGenerus($generus->ms_generus_id);

        $account->refresh();

        $this->assertTrue((bool) $account->must_change_password);
        $this->assertTrue(Hash::check('123456', $account->password));
    }

    public function test_create_menyimpan_nomor_kartu(): void
    {
        $desa = $this->makeDesa('Desa Create Kartu');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Create Kartu');
        $name = 'Generus Kartu '.Str::upper(Str::random(6));
        $nomorKartu = 'CARD-'.Str::upper(Str::random(10));

        $this->actingAs($this->makeAdmin());

        Livewire::test(Create::class)
            ->tap(fn ($component) => $this->fillCreate($component, $kelompok, $name, [
                'nomor_kartu' => $nomorKartu,
            ]))
            ->call('save')
            ->assertHasNoErrors();

        $generus = Generus::where('nama_generus', strtoupper($name))->firstOrFail();

        $this->assertSame($nomorKartu, $generus->nomor_kartu);
    }

    public function test_edit_dapat_mengubah_nomor_kartu(): void
    {
        $desa = $this->makeDesa('Desa Edit Kartu');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Edit Kartu');
        $nomorLama = 'CARD-OLD-'.Str::upper(Str::random(8));
        $nomorBaru = 'CARD-NEW-'.Str::upper(Str::random(8));
        $generus = $this->makeGenerus($kelompok, 'Generus Edit Kartu', [
            'nomor_kartu' => $nomorLama,
        ]);

        $this->actingAs($this->makeAdmin());

        Livewire::test(Edit::class)
            ->call('GenerusEdit', $generus->ms_generus_id)
            ->assertSet('nomor_kartu', $nomorLama)
            ->set('nomor_kartu', $nomorBaru)
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame($nomorBaru, $generus->fresh()->nomor_kartu);
    }

    public function test_edit_dapat_mengosongkan_nomor_kartu(): void
    {
        $desa = $this->makeDesa('Desa Kosongkan Kartu');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Kosongkan Kartu');
        $generus = $this->makeGenerus($kelompok, 'Generus Kosongkan Kartu', [
            'nomor_kartu' => 'CARD-CLEAR-'.Str::upper(Str::random(8)),
        ]);

        $this->actingAs($this->makeAdmin());

        Livewire::test(Edit::class)
            ->call('GenerusEdit', $generus->ms_generus_id)
            ->set('nomor_kartu', '')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertNull($generus->fresh()->nomor_kartu);
    }

    public function test_detail_menampilkan_nomor_kartu(): void
    {
        $desa = $this->makeDesa('Desa Detail Kartu');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Detail Kartu');
        $nomorKartu = 'CARD-DETAIL-'.Str::upper(Str::random(8));
        $generus = $this->makeGenerus($kelompok, 'Generus Detail Kartu', [
            'nomor_kartu' => $nomorKartu,
        ]);

        $this->actingAs($this->makeAdmin());

        Livewire::test(Detail::class)
            ->call('GenerusDetail', $generus->ms_generus_id)
            ->assertSee($nomorKartu)
            ->assertDontSee('Belum memiliki nomor kartu');
    }

    public function test_validasi_keunikan_nomor_kartu_berlaku_saat_create_dan_edit(): void
    {
        $desa = $this->makeDesa('Desa Unik Kartu');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Unik Kartu');
        $nomorA = 'CARD-A-'.Str::upper(Str::random(8));
        $nomorB = 'CARD-B-'.Str::upper(Str::random(8));
        $generusA = $this->makeGenerus($kelompok, 'Generus Unik A', [
            'nomor_kartu' => $nomorA,
        ]);
        $generusB = $this->makeGenerus($kelompok, 'Generus Unik B', [
            'nomor_kartu' => $nomorB,
        ]);
        $namaBaru = 'Generus Duplikat Kartu '.Str::upper(Str::random(6));

        $this->actingAs($this->makeAdmin());

        Livewire::test(Create::class)
            ->tap(fn ($component) => $this->fillCreate($component, $kelompok, $namaBaru, [
                'nomor_kartu' => $nomorA,
            ]))
            ->call('save')
            ->assertHasErrors(['nomor_kartu']);

        $this->assertDatabaseMissing('ms_generus', [
            'nama_generus' => strtoupper($namaBaru),
        ]);

        Livewire::test(Edit::class)
            ->call('GenerusEdit', $generusB->ms_generus_id)
            ->set('nomor_kartu', $nomorA)
            ->call('update')
            ->assertHasErrors(['nomor_kartu']);

        $this->assertSame($nomorB, $generusB->fresh()->nomor_kartu);

        Livewire::test(Edit::class)
            ->call('GenerusEdit', $generusB->ms_generus_id)
            ->set('nama_generus', 'Generus Unik B Diperbarui')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame($nomorB, $generusB->fresh()->nomor_kartu);
    }
}

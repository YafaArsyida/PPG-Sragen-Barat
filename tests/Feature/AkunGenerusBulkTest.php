<?php

namespace Tests\Feature;

use App\Http\Livewire\Administrasi\AkunGenerus\Create as AkunGenerusCreate;
use App\Http\Livewire\GenerusPortal\Dashboard;
use App\Http\Livewire\GenerusPortal\PengaturanAkun;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\Kelompok;
use App\Models\User;
use App\Services\GenerusAccountService;
use App\Services\Reports\KredensialGenerusReportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AkunGenerusBulkTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(string $peran = 'SUPERADMIN', array $access = []): User
    {
        $user = User::create([
            'nama' => 'Admin Bulk Test',
            'username' => 'ADM'.Str::upper(Str::random(8)),
            'email' => 'admin.bulk.'.Str::lower(Str::random(8)).'@example.test',
            'password' => 'secret-password',
            'peran' => $peran,
            'is_active' => true,
        ]);

        foreach ($access as [$scopeType, $scopeId]) {
            DB::table('ms_akses_pengguna')->insert([
                'ms_pengguna_id' => $user->ms_pengguna_id,
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $user->fresh();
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

    private function makeGenerus(Kelompok $kelompok, string $name): Generus
    {
        return Generus::create([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_generus' => $name,
            'status_generus' => 'sambung',
        ]);
    }

    private function makeAccount(Generus $generus, string $username, string $password = 'old-password', array $overrides = []): User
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

    private function service(): GenerusAccountService
    {
        return app(GenerusAccountService::class);
    }

    public function test_generate_satu_akun_menggunakan_kata_pertama_nama(): void
    {
        $desa = $this->makeDesa('Desa Nama Satu');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Nama Satu');
        $generus = $this->makeGenerus($kelompok, 'Ahmad Fauzi');

        $credentials = $this->service()->generateForGenerusIds([$generus->ms_generus_id]);

        $this->assertCount(1, $credentials);
        $this->assertSame('ahmad', $credentials[0]['username']);
        $this->assertSame('123456', $credentials[0]['password']);

        $account = User::where('ms_generus_id', $generus->ms_generus_id)->firstOrFail();

        $this->assertSame('ahmad', $account->username);
        $this->assertSame('GENERUS', $account->peran);
        $this->assertSame($generus->ms_generus_id, $account->ms_generus_id);
        $this->assertTrue((bool) $account->is_active);
        $this->assertNull($account->email);
        $this->assertTrue((bool) $account->must_change_password);
    }

    public function test_generate_massal_seluruh_generus(): void
    {
        $desa = $this->makeDesa('Desa Massal');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Massal');

        $g1 = $this->makeGenerus($kelompok, 'Siti Aminah');
        $g2 = $this->makeGenerus($kelompok, 'Budi Santoso');
        $g3 = $this->makeGenerus($kelompok, 'Rina Wati');

        $this->actingAs($this->makeAdmin('ADMIN', [['kelompok', $kelompok->ms_kelompok_id]]));

        $component = Livewire::test(AkunGenerusCreate::class)
            ->call('generateAllMissing');

        $summary = $component->get('summary');

        $this->assertSame(3, $summary['processed']);
        $this->assertSame(3, $summary['created']);
        $this->assertSame(0, $summary['skipped']);
        $this->assertSame(0, $summary['failed']);
        $this->assertCount(3, $summary['credentials']);

        $this->assertNotNull($g1->fresh()->pengguna);
        $this->assertNotNull($g2->fresh()->pengguna);
        $this->assertNotNull($g3->fresh()->pengguna);
        $this->assertSame('siti', $g1->fresh()->pengguna->username);
        $this->assertSame('budi', $g2->fresh()->pengguna->username);
        $this->assertSame('rina', $g3->fresh()->pengguna->username);
    }

    public function test_generate_berdasarkan_filter_desa(): void
    {
        $desaA = $this->makeDesa('Desa Filter A');
        $desaB = $this->makeDesa('Desa Filter B');
        $kelompokA = $this->makeKelompok($desaA, 'Kelompok Filter Desa A');
        $kelompokB = $this->makeKelompok($desaB, 'Kelompok Filter Desa B');

        $generusA = $this->makeGenerus($kelompokA, 'Generus Desa A');
        $generusB = $this->makeGenerus($kelompokB, 'Generus Desa B');

        $this->actingAs($this->makeAdmin());

        $component = Livewire::test(AkunGenerusCreate::class)
            ->call('generateFiltered', $desaA->ms_desa_id);

        $summary = $component->get('summary');

        $this->assertSame(1, $summary['created']);
        $this->assertNotNull($generusA->fresh()->pengguna);
        $this->assertNull($generusB->fresh()->pengguna);
    }

    public function test_generate_berdasarkan_filter_kelompok(): void
    {
        $desa = $this->makeDesa('Desa Filter Kelompok');
        $kelompok1 = $this->makeKelompok($desa, 'Kelompok Pilihan');
        $kelompok2 = $this->makeKelompok($desa, 'Kelompok Lain');

        $generus1 = $this->makeGenerus($kelompok1, 'Generus Kelompok 1');
        $generus2 = $this->makeGenerus($kelompok2, 'Generus Kelompok 2');

        $this->actingAs($this->makeAdmin());

        Livewire::test(AkunGenerusCreate::class)
            ->call('generateFiltered', null, $kelompok1->ms_kelompok_id);

        $this->assertNotNull($generus1->fresh()->pengguna);
        $this->assertNull($generus2->fresh()->pengguna);
    }

    public function test_generus_yang_sudah_memiliki_akun_dilewati_dan_tidak_diubah(): void
    {
        $desa = $this->makeDesa('Desa Skip');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Skip');

        $sudah = $this->makeGenerus($kelompok, 'Generus Sudah');
        $belum = $this->makeGenerus($kelompok, 'Generus Belum');

        $account = $this->makeAccount($sudah, 'username.lama', 'password-lama');
        $oldHash = $account->password;

        $summary = $this->service()->generateBulkForGenerusIds([
            $sudah->ms_generus_id,
            $belum->ms_generus_id,
        ]);

        $this->assertSame(2, $summary['processed']);
        $this->assertSame(1, $summary['created']);
        $this->assertSame(1, $summary['skipped']);
        $this->assertSame(0, $summary['failed']);

        $account->refresh();
        $this->assertSame('username.lama', $account->username);
        $this->assertSame($oldHash, $account->password);
        $this->assertFalse(Hash::check('123456', $account->password));
        $this->assertNotNull($belum->fresh()->pengguna);
        $this->assertSame(1, User::where('ms_generus_id', $sudah->ms_generus_id)->count());
    }

    public function test_username_duplikat_mendapatkan_suffix(): void
    {
        $desa = $this->makeDesa('Desa Duplikat');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Duplikat');

        User::create([
            'nama' => 'Pemilik Ahmad',
            'username' => 'ahmad',
            'email' => 'pemilik.ahmad@example.test',
            'password' => 'secret-password',
            'peran' => 'ADMIN',
            'is_active' => true,
        ]);

        $g1 = $this->makeGenerus($kelompok, 'Ahmad Satu');
        $g2 = $this->makeGenerus($kelompok, 'Ahmad Dua');

        $credentials = $this->service()->generateForGenerusIds([
            $g1->ms_generus_id,
            $g2->ms_generus_id,
        ]);

        $usernames = collect($credentials)->pluck('username')->all();

        $this->assertSame(['ahmad1', 'ahmad2'], $usernames);
    }

    public function test_nama_tidak_valid_mendapatkan_fallback_aman(): void
    {
        $desa = $this->makeDesa('Desa Fallback');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Fallback');

        $namaPertama = $this->makeGenerus($kelompok, 'Eva Dwi Lestari');
        $namaKedua = $this->makeGenerus($kelompok, 'Eva Dwi Lestari');
        $namaSimbol = $this->makeGenerus($kelompok, '!!!');

        $summary = $this->service()->generateBulkForGenerusIds([
            $namaPertama->ms_generus_id,
            $namaKedua->ms_generus_id,
            $namaSimbol->ms_generus_id,
        ]);

        $this->assertSame(3, $summary['created']);
        $this->assertCount(3, $summary['credentials']);

        $usernames = collect($summary['credentials'])->pluck('username')->values();

        $this->assertSame('eva', $usernames[0]);
        $this->assertSame('eva1', $usernames[1]);
        $this->assertSame('generus'.$namaSimbol->ms_generus_id, $usernames[2]);

        foreach ($summary['credentials'] as $credential) {
            $this->assertNotSame('', $credential['username']);
            $this->assertDoesNotMatchRegularExpression('/^GNR/i', $credential['username']);
        }

        $this->assertCount(3, $usernames->unique());
    }

    public function test_password_awal_dihash_dan_bukan_plaintext(): void
    {
        $desa = $this->makeDesa('Desa Password');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Password');
        $generus = $this->makeGenerus($kelompok, 'Generus Password');

        $credentials = $this->service()->generateForGenerusIds([$generus->ms_generus_id]);
        $account = User::where('ms_generus_id', $generus->ms_generus_id)->firstOrFail();

        $this->assertSame('123456', $credentials[0]['password']);
        $this->assertNotSame('123456', $account->password);
        $this->assertStringNotContainsString('123456', $account->password);
        $this->assertTrue(Hash::check('123456', $account->password));

        $rawPassword = DB::table('ms_pengguna')
            ->where('ms_pengguna_id', $account->ms_pengguna_id)
            ->value('password');

        $this->assertNotSame('123456', $rawPassword);
        $this->assertTrue(Hash::check('123456', $rawPassword));
    }

    public function test_generate_berulang_tidak_membuat_akun_ganda(): void
    {
        $desa = $this->makeDesa('Desa Idempoten');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Idempoten');

        $g1 = $this->makeGenerus($kelompok, 'Generus Idempoten 1');
        $g2 = $this->makeGenerus($kelompok, 'Generus Idempoten 2');

        $ids = [$g1->ms_generus_id, $g2->ms_generus_id];

        $first = $this->service()->generateBulkForGenerusIds($ids);
        $second = $this->service()->generateBulkForGenerusIds($ids);

        $this->assertSame(2, $first['created']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(2, $second['skipped']);
        $this->assertSame(0, $second['failed']);
        $this->assertSame(2, User::whereIn('ms_generus_id', $ids)->count());
        $this->assertSame(1, User::where('ms_generus_id', $g1->ms_generus_id)->count());
        $this->assertSame(1, User::where('ms_generus_id', $g2->ms_generus_id)->count());
    }

    public function test_reset_password_menggunakan_password_default(): void
    {
        $desa = $this->makeDesa('Desa Reset Default');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Reset Default');
        $generus = $this->makeGenerus($kelompok, 'Ahmad Fauzi');
        $account = $this->makeAccount($generus, 'ahmad', 'password-lama');

        $credential = $this->service()->resetPasswordForGenerus($generus->ms_generus_id);

        $this->assertNotNull($credential);
        $this->assertSame('123456', $credential['password']);
        $this->assertSame('ahmad', $credential['username']);

        $account->refresh();

        $this->assertTrue(Hash::check('123456', $account->password));
        $this->assertFalse(Hash::check('password-lama', $account->password));
        $this->assertTrue((bool) $account->must_change_password);
    }

    public function test_laporan_kredensial_menampilkan_default_dan_menyembunyikan_password_yang_sudah_diubah(): void
    {
        $desa = $this->makeDesa('Desa Laporan');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Laporan');

        $baru = $this->makeGenerus($kelompok, 'Ahmad Fauzi');
        $this->service()->generateForGenerusIds([$baru->ms_generus_id]);

        $diubah = $this->makeGenerus($kelompok, 'Budi Santoso');
        $this->makeAccount($diubah, 'budi', 'PasswordBaru123', [
            'must_change_password' => false,
        ]);

        $belum = $this->makeGenerus($kelompok, 'Citra Dewi');

        $rows = app(KredensialGenerusReportService::class)->buildRows([
            $baru->fresh(['ms_kelompok.ms_desa', 'pengguna']),
            $diubah->fresh(['ms_kelompok.ms_desa', 'pengguna']),
            $belum->fresh(['ms_kelompok.ms_desa', 'pengguna']),
        ]);

        $this->assertSame('123456', $rows[0]['password']);
        $this->assertSame('Wajib ganti password', $rows[0]['keterangan']);
        $this->assertSame('KELOMPOK LAPORAN', $rows[0]['kelompok']);
        $this->assertSame('Desa Laporan', $rows[0]['desa']);

        $this->assertSame('Sudah diganti', $rows[1]['password']);
        $this->assertSame('Password sudah diubah', $rows[1]['keterangan']);
        $this->assertStringNotContainsString('PasswordBaru123', json_encode($rows[1]));

        $this->assertSame('-', $rows[2]['password']);
        $this->assertSame('Belum ada akun', $rows[2]['keterangan']);
    }

    public function test_admin_dapat_mencetak_pdf_kredensial_generus(): void
    {
        $desa = $this->makeDesa('Desa Cetak PDF');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Cetak PDF');
        $generus = $this->makeGenerus($kelompok, 'Ahmad Fauzi');
        $this->service()->generateForGenerusIds([$generus->ms_generus_id]);

        $admin = $this->makeAdmin('SUPERADMIN');

        $response = $this->actingAs($admin)->get(route('administrasi.akun-generus.cetak-kredensial', [
            'kelompok' => $kelompok->ms_kelompok_id,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_generus_dapat_mengubah_username(): void
    {
        $desa = $this->makeDesa('Desa Ubah Username');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Ubah Username');
        $generus = $this->makeGenerus($kelompok, 'Generus Ubah Username');
        $account = $this->makeAccount($generus, 'ahmad', 'portal-password');

        $this->actingAs($account);

        Livewire::test(PengaturanAkun::class)
            ->assertSet('username', 'ahmad')
            ->set('username', 'Nama.Baru')
            ->call('updateUsername')
            ->assertHasNoErrors()
            ->assertSet('usernameSuccessMessage', 'Username berhasil diubah.');

        $account->refresh();

        $this->assertSame('nama.baru', $account->username);
        $this->assertSame($generus->ms_generus_id, $account->ms_generus_id);
    }

    public function test_generus_tidak_dapat_memakai_username_milik_orang_lain(): void
    {
        $desa = $this->makeDesa('Desa Unik');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Unik');
        $generus = $this->makeGenerus($kelompok, 'Generus Unik');
        $generusLain = $this->makeGenerus($kelompok, 'Generus Lain');
        $account = $this->makeAccount($generus, 'ahmad', 'portal-password');
        $this->makeAccount($generusLain, 'budi', 'portal-password-lain');

        $this->actingAs($account);

        Livewire::test(PengaturanAkun::class)
            ->set('username', 'BUDI')
            ->call('updateUsername')
            ->assertHasErrors(['username'])
            ->assertSee('Username sudah digunakan.');

        $this->assertSame('ahmad', $account->fresh()->username);
    }

    public function test_generus_dapat_mengubah_password_dengan_password_lama_benar(): void
    {
        $desa = $this->makeDesa('Desa Ubah Password');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Ubah Password');
        $generus = $this->makeGenerus($kelompok, 'Generus Ubah Password');
        $account = $this->makeAccount($generus, 'ahmad', '123456', [
            'must_change_password' => true,
        ]);

        $this->actingAs($account);

        Livewire::test(PengaturanAkun::class)
            ->set('current_password', '123456')
            ->set('password', 'PasswordBaru123')
            ->set('password_confirmation', 'PasswordBaru123')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSet('passwordSuccessMessage', 'Password berhasil diubah.')
            ->assertSet('current_password', '')
            ->assertSet('password', '')
            ->assertSet('password_confirmation', '');

        $account->refresh();

        $this->assertTrue(Hash::check('PasswordBaru123', $account->password));
        $this->assertFalse(Hash::check('123456', $account->password));
        $this->assertFalse((bool) $account->must_change_password);
    }

    public function test_password_lama_yang_salah_ditolak(): void
    {
        $desa = $this->makeDesa('Desa Password Salah');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Password Salah');
        $generus = $this->makeGenerus($kelompok, 'Generus Password Salah');
        $account = $this->makeAccount($generus, 'ahmad', '123456');
        $oldHash = $account->password;

        $this->actingAs($account);

        Livewire::test(PengaturanAkun::class)
            ->set('current_password', 'password-salah')
            ->set('password', 'PasswordBaru123')
            ->set('password_confirmation', 'PasswordBaru123')
            ->call('updatePassword')
            ->assertHasErrors(['current_password'])
            ->assertSee('Password lama tidak sesuai.');

        $account->refresh();

        $this->assertSame($oldHash, $account->password);
        $this->assertTrue(Hash::check('123456', $account->password));
    }

    public function test_akun_baru_dengan_password_default_tetap_dapat_mengakses_portal(): void
    {
        $desa = $this->makeDesa('Desa Wajib Ganti');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Wajib Ganti');
        $generus = $this->makeGenerus($kelompok, 'Generus Wajib Ganti');

        $credentials = $this->service()->generateForGenerusIds([$generus->ms_generus_id]);
        $account = User::where('ms_generus_id', $generus->ms_generus_id)->firstOrFail();

        $this->post(route('login.authenticate'), [
            'email' => $credentials[0]['username'],
            'password' => '123456',
        ])->assertRedirect(route('generus.dashboard'));

        $this->assertAuthenticatedAs($account);

        $this->get(route('generus.dashboard'))
            ->assertOk()
            ->assertSee($generus->nama_generus);

        $this->get(route('generus.riwayat'))
            ->assertOk();

        $this->get(route('generus.pengaturan-akun'))
            ->assertOk()
            ->assertSee('password awal')
            ->assertDontSee('123456');

        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertSee($generus->nama_generus);

        Livewire::test(PengaturanAkun::class)
            ->set('current_password', '123456')
            ->set('password', 'PasswordBaru123')
            ->set('password_confirmation', 'PasswordBaru123')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertDispatchedBrowserEvent('alertify-success', ['message' => 'Password berhasil diubah.']);

        $this->get(route('generus.dashboard'))
            ->assertOk()
            ->assertSee($generus->nama_generus);
    }

    public function test_akun_lama_tidak_terkena_kewajiban_ganti_password(): void
    {
        $desa = $this->makeDesa('Desa Akun Lama');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Akun Lama');
        $generus = $this->makeGenerus($kelompok, 'Generus Akun Lama');
        $account = $this->makeAccount($generus, 'akun.lama', 'password-lama');

        $this->assertFalse((bool) $account->fresh()->must_change_password);

        $this->actingAs($account)
            ->get(route('generus.dashboard'))
            ->assertOk();

        $this->actingAs($account)
            ->get(route('generus.pengaturan-akun'))
            ->assertOk()
            ->assertDontSee('password awal');
    }

    public function test_generus_tidak_dapat_mengubah_role_atau_relasi_identitas_akun(): void
    {
        $desa = $this->makeDesa('Desa Identitas');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Identitas');
        $generus = $this->makeGenerus($kelompok, 'Generus Identitas');
        $generusLain = $this->makeGenerus($kelompok, 'Generus Lain Identitas');
        $account = $this->makeAccount($generus, 'ahmad', '123456', [
            'must_change_password' => true,
        ]);

        $this->actingAs($account);

        Livewire::test(PengaturanAkun::class)
            ->set('username', 'nama.baru')
            ->call('updateUsername')
            ->assertHasNoErrors();

        Livewire::test(PengaturanAkun::class)
            ->set('current_password', '123456')
            ->set('password', 'PasswordBaru123')
            ->set('password_confirmation', 'PasswordBaru123')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $account->refresh();

        $this->assertSame('GENERUS', $account->peran);
        $this->assertSame($generus->ms_generus_id, $account->ms_generus_id);
        $this->assertNotSame($generusLain->ms_generus_id, $account->ms_generus_id);
        $this->assertTrue((bool) $account->is_active);
    }

    public function test_konfirmasi_generate_massal_tidak_membuat_akun_sebelum_dikonfirmasi(): void
    {
        $desa = $this->makeDesa('Desa Konfirmasi');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Konfirmasi');
        $generus = $this->makeGenerus($kelompok, 'Generus Konfirmasi');

        $this->actingAs($this->makeAdmin('ADMIN', [['kelompok', $kelompok->ms_kelompok_id]]));

        $component = Livewire::test(AkunGenerusCreate::class)
            ->call('prepareGenerateAll')
            ->assertSet('showConfirmation', true)
            ->assertSet('confirmationMissing', 1)
            ->assertSee('Konfirmasi Generate Akun Generus')
            ->assertSee('123456');

        $this->assertNull($generus->fresh()->pengguna);

        $component->call('confirmGenerate')
            ->assertSet('showConfirmation', false);

        $this->assertNotNull($generus->fresh()->pengguna);
        $this->assertSame(1, $component->get('summary')['created']);
    }
}

<?php

namespace Tests\Feature;

use App\Http\Livewire\GenerusPortal\Dashboard;
use App\Http\Livewire\GenerusPortal\PengaturanAkun;
use App\Http\Livewire\GenerusPortal\Riwayat;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;
use App\Models\PresensiKegiatanGenerus;
use App\Models\User;
use App\Services\QrPresensiTokenService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class GenerusPortalRefreshTest extends TestCase
{
    use DatabaseTransactions;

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
            'status_generus' => 'sambung',
        ], $overrides));
    }

    private function makeAccount(Generus $generus, array $overrides = []): User
    {
        $username = $overrides['username'] ?? 'GNR'.Str::upper(Str::random(8));

        return User::create(array_merge([
            'nama' => $username,
            'username' => $username,
            'email' => null,
            'password' => 'portal-password',
            'peran' => 'GENERUS',
            'ms_generus_id' => $generus->ms_generus_id,
            'is_active' => true,
            'must_change_password' => false,
        ], $overrides));
    }

    private function makeKegiatan(Kelompok $kelompok, string $name): KegiatanGenerus
    {
        return KegiatanGenerus::create([
            'scope' => 'kelompok',
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_kegiatan' => $name,
            'tanggal' => now()->toDateString(),
            'waktu' => '08:00:00',
            'status' => 'aktif',
            'tempat' => 'Masjid Test',
            'alamat' => 'Jl. Pengujian',
        ]);
    }

    private function makePresensi(
        Generus $generus,
        KegiatanGenerus $kegiatan,
        string $verifikasi,
        string $status = 'hadir'
    ): PresensiKegiatanGenerus {
        return PresensiKegiatanGenerus::create([
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'tanggal_presensi' => now()->toDateString(),
            'waktu_hadir' => now()->toDateString().' 08:05:00',
            'status_hadir' => $status,
            'tempat' => 'Masjid Test',
            'verifikasi' => $verifikasi,
        ]);
    }

    private function portalContext(string $name, array $accountOverrides = []): array
    {
        $desa = $this->makeDesa('Desa '.$name);
        $kelompok = $this->makeKelompok($desa, 'Kelompok '.$name);
        $generus = $this->makeGenerus($kelompok, $name);
        $user = $this->makeAccount($generus, $accountOverrides);

        return [$desa, $kelompok, $generus, $user];
    }

    public function test_login_generus_langsung_diarahkan_ke_dashboard_meski_password_default(): void
    {
        [, , $generus, $user] = $this->portalContext('Generus Login Default', [
            'username' => 'GNRLOGIN1',
            'password' => Hash::make('123456'),
            'must_change_password' => true,
        ]);

        $this->post(route('login.authenticate'), [
            'email' => 'GNRLOGIN1',
            'password' => '123456',
        ])->assertRedirect(route('generus.dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('generus.dashboard'))
            ->assertOk()
            ->assertSee($generus->nama_generus);
    }

    public function test_akun_password_default_dapat_membuka_semua_halaman_portal(): void
    {
        [, , , $user] = $this->portalContext('Generus Password Default Portal', [
            'must_change_password' => true,
        ]);

        $this->actingAs($user)->get(route('generus.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('generus.riwayat'))->assertOk();
        $this->actingAs($user)->get(route('generus.profil'))->assertOk();
        $this->actingAs($user)->get(route('generus.scan'))->assertOk();
        $this->actingAs($user)->get(route('generus.pengaturan-akun'))
            ->assertOk()
            ->assertSee('password awal')
            ->assertDontSee('123456');

        Livewire::test(Dashboard::class)->assertOk();
        Livewire::test(Riwayat::class)->assertOk();
    }

    public function test_portal_tetap_menolak_akun_nonaktif_dan_role_selain_generus(): void
    {
        [, , , $inactive] = $this->portalContext('Generus Refresh Nonaktif', ['is_active' => false]);
        $admin = User::create([
            'nama' => 'Admin Refresh Test',
            'username' => 'ADM'.Str::upper(Str::random(8)),
            'email' => null,
            'password' => Hash::make('secret-password'),
            'peran' => 'ADMIN',
            'is_active' => true,
        ]);

        $this->actingAs($inactive)->get(route('generus.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('generus.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('generus.riwayat'))->assertForbidden();
    }

    public function test_username_berhasil_diubah_mengirim_notifikasi_alertify(): void
    {
        [, , $generus, $user] = $this->portalContext('Generus Ubah Username Refresh', [
            'username' => 'gnrrefresh1',
        ]);

        $this->actingAs($user);

        Livewire::test(PengaturanAkun::class)
            ->assertSet('username', 'gnrrefresh1')
            ->set('username', 'Nama.Baru')
            ->call('updateUsername')
            ->assertHasNoErrors()
            ->assertDispatchedBrowserEvent('alertify-success', ['message' => 'Username berhasil diubah.']);

        $user->refresh();

        $this->assertSame('nama.baru', $user->username);
        $this->assertSame($generus->ms_generus_id, $user->ms_generus_id);
        $this->assertSame('GENERUS', $user->peran);
        $this->assertTrue((bool) $user->is_active);
    }

    public function test_username_duplikat_ditolak_dan_tidak_mengubah_password(): void
    {
        [$desa, $kelompok, $generus, $user] = $this->portalContext('Generus Duplikat Refresh', [
            'username' => 'gnrrefresh2',
        ]);
        $generusLain = $this->makeGenerus($kelompok, 'Generus Lain Refresh');
        $this->makeAccount($generusLain, ['username' => 'nama.lain']);

        $this->actingAs($user);

        Livewire::test(PengaturanAkun::class)
            ->assertSet('username', 'gnrrefresh2')
            ->set('username', 'NAMA.LAIN')
            ->call('updateUsername')
            ->assertHasErrors(['username'])
            ->assertDispatchedBrowserEvent('alertify-error');

        $user->refresh();

        $this->assertSame('gnrrefresh2', $user->username);
        $this->assertTrue(Hash::check('portal-password', $user->password));
        $this->assertSame($generus->ms_generus_id, $user->ms_generus_id);
    }

    public function test_password_berhasil_diubah_disimpan_hash_dan_menjadi_false_penanda(): void
    {
        [, , , $user] = $this->portalContext('Generus Ubah Password Refresh', [
            'password' => Hash::make('123456'),
            'must_change_password' => true,
        ]);

        $this->actingAs($user);

        Livewire::test(PengaturanAkun::class)
            ->set('current_password', '123456')
            ->set('password', 'PasswordBaru123')
            ->set('password_confirmation', 'PasswordBaru123')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertDispatchedBrowserEvent('alertify-success', ['message' => 'Password berhasil diubah.']);

        $user->refresh();

        $this->assertTrue(Hash::check('PasswordBaru123', $user->password));
        $this->assertNotSame('PasswordBaru123', $user->password);
        $this->assertFalse((bool) $user->must_change_password);
    }

    public function test_password_lama_salah_ditolak_dan_mengirim_notifikasi_alertify(): void
    {
        [, , , $user] = $this->portalContext('Generus Password Salah Refresh');
        $oldHash = $user->password;

        $this->actingAs($user);

        Livewire::test(PengaturanAkun::class)
            ->set('current_password', 'salah')
            ->set('password', 'PasswordBaru123')
            ->set('password_confirmation', 'PasswordBaru123')
            ->call('updatePassword')
            ->assertHasErrors(['current_password'])
            ->assertDispatchedBrowserEvent('alertify-error', ['message' => 'Password lama tidak sesuai.']);

        $user->refresh();

        $this->assertSame($oldHash, $user->password);
        $this->assertTrue(Hash::check('portal-password', $user->password));
    }

    public function test_riwayat_menampilkan_metode_verifikasi_qr_kartu_dan_manual(): void
    {
        [, $kelompok, $generus, $user] = $this->portalContext('Generus Verifikasi Refresh');

        foreach ([['qr', 'Kegiatan Verifikasi QR'], ['kartu', 'Kegiatan Verifikasi Kartu'], ['manual', 'Kegiatan Verifikasi Manual']] as [$verifikasi, $nama]) {
            $kegiatan = $this->makeKegiatan($kelompok, $nama);
            $this->makePresensi($generus, $kegiatan, $verifikasi);
        }

        $this->actingAs($user);

        $this->get(route('generus.riwayat'))
            ->assertOk()
            ->assertSee('Kegiatan Verifikasi QR')
            ->assertSee('Kegiatan Verifikasi Kartu')
            ->assertSee('Kegiatan Verifikasi Manual')
            ->assertSee('Manual')
            ->assertSee('Kartu')
            ->assertSee('QR');
    }

    public function test_halaman_tanpa_data_menampilkan_empty_state(): void
    {
        [, , , $user] = $this->portalContext('Generus Tanpa Data Refresh');

        $this->actingAs($user);

        $this->get(route('generus.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada presensi');

        $this->get(route('generus.riwayat'))
            ->assertOk()
            ->assertSee('Tidak ada catatan presensi');
    }

    public function test_layout_portal_memuat_alertify_sekali_dengan_posisi_kanan_atas(): void
    {
        [, , , $user] = $this->portalContext('Generus Alertify Layout');

        $response = $this->actingAs($user)->get(route('generus.dashboard'));

        $response->assertOk()
            ->assertSee('assets/libs/alertifyjs/build/css/alertify.min.css', false)
            ->assertSee('assets/libs/alertifyjs/build/alertify.min.js', false)
            ->assertSee("alertify.set('notifier', 'position', 'top-right')", false)
            ->assertSee("window.addEventListener('alertify-success'", false)
            ->assertSee("window.addEventListener('alertify-error'", false)
            ->assertSee("window.addEventListener('alertify-warning'", false)
            ->assertSee("window.addEventListener('alertify-message'", false);
    }

    public function test_layout_portal_menyediakan_tombol_fullscreen(): void
    {
        [, , , $user] = $this->portalContext('Generus Fullscreen Layout');

        $this->actingAs($user)
            ->get(route('generus.dashboard'))
            ->assertOk()
            ->assertSee('id="portal-fullscreen-toggle"', false)
            ->assertSee('ri-fullscreen-line', false)
            ->assertSee('requestFullscreen()', false)
            ->assertSee('exitFullscreen()', false)
            ->assertSee('fullscreenchange', false);
    }

    public function test_presensi_qr_tetap_dapat_digunakan_setelah_perubahan_portal(): void
    {
        [, $kelompok, $generus, $user] = $this->portalContext('Generus QR Refresh', [
            'must_change_password' => true,
        ]);
        $kegiatan = $this->makeKegiatan($kelompok, 'Kegiatan QR Refresh');
        $token = app(QrPresensiTokenService::class)->generate($kegiatan);

        $this->actingAs($user)
            ->postJson(route('generus.scan.qr'), ['token' => $token])
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'code' => 'created',
                'data' => [
                    'verifikasi' => 'qr',
                    'status_hadir' => 'hadir',
                ],
            ]);

        $this->assertDatabaseHas('presensi_kegiatan_generus', [
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'verifikasi' => 'qr',
            'status_hadir' => 'hadir',
        ]);
    }
}

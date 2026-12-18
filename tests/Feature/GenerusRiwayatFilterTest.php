<?php

namespace Tests\Feature;

use App\Http\Livewire\GenerusPortal\Riwayat;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;
use App\Models\PresensiKegiatanGenerus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class GenerusRiwayatFilterTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-18 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function portalContext(string $name): array
    {
        $desa = Desa::create(['nama_desa' => 'Desa '.$name]);
        $kelompok = Kelompok::create([
            'ms_desa_id' => $desa->ms_desa_id,
            'nama_kelompok' => 'Kelompok '.$name,
        ]);
        $generus = Generus::create([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_generus' => $name,
            'status_generus' => 'sambung',
        ]);
        $username = 'GNR'.Str::upper(Str::random(8));
        $user = User::create([
            'nama' => $username,
            'username' => $username,
            'email' => null,
            'password' => 'portal-password',
            'peran' => 'GENERUS',
            'ms_generus_id' => $generus->ms_generus_id,
            'is_active' => true,
        ]);

        return [$kelompok, $generus, $user];
    }

    private function makePresensi(
        Generus $generus,
        Kelompok $kelompok,
        string $namaKegiatan,
        string $tanggalPresensi,
        string $status = 'hadir',
        string $verifikasi = 'manual'
    ): PresensiKegiatanGenerus {
        $kegiatan = KegiatanGenerus::create([
            'scope' => 'kelompok',
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_kegiatan' => $namaKegiatan,
            'tanggal' => $tanggalPresensi,
            'waktu' => '08:00:00',
            'status' => 'aktif',
            'tempat' => 'Masjid Test',
            'alamat' => 'Jl. Pengujian',
        ]);

        return PresensiKegiatanGenerus::create([
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'tanggal_presensi' => $tanggalPresensi,
            'waktu_hadir' => $tanggalPresensi.' 08:05:00',
            'status_hadir' => $status,
            'tempat' => 'Masjid Test',
            'alamat' => 'Jl. Pengujian',
            'verifikasi' => $verifikasi,
        ]);
    }

    public function test_default_riwayat_menampilkan_enam_bulan_terakhir(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Default Periode');

        $this->makePresensi($generus, $kelompok, 'Kegiatan Dalam Enam Bulan', '2026-07-01');
        $this->makePresensi($generus, $kelompok, 'Kegiatan Luar Enam Bulan', '2026-06-17');

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->assertSet('periode', '6')
            ->assertSee('Kegiatan Dalam Enam Bulan')
            ->assertDontSee('Kegiatan Luar Enam Bulan');
    }

    public function test_filter_satu_bulan_terakhir_menghitung_mundur_dari_hari_ini(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Periode Satu');

        $this->makePresensi($generus, $kelompok, 'Kegiatan Batas Satu Bulan', '2026-11-18');
        $this->makePresensi($generus, $kelompok, 'Kegiatan Sebelum Batas Satu Bulan', '2026-11-17');
        $this->makePresensi($generus, $kelompok, 'Kegiatan Hari Ini', '2026-12-18');

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->set('periode', '1')
            ->assertSee('Kegiatan Batas Satu Bulan')
            ->assertSee('Kegiatan Hari Ini')
            ->assertDontSee('Kegiatan Sebelum Batas Satu Bulan');
    }

    public function test_filter_tiga_bulan_terakhir_menghitung_mundur_dari_hari_ini(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Periode Tiga');

        $this->makePresensi($generus, $kelompok, 'Kegiatan Batas Tiga Bulan', '2026-09-18');
        $this->makePresensi($generus, $kelompok, 'Kegiatan Sebelum Batas Tiga Bulan', '2026-09-17');

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->set('periode', '3')
            ->assertSee('Kegiatan Batas Tiga Bulan')
            ->assertDontSee('Kegiatan Sebelum Batas Tiga Bulan');
    }

    public function test_filter_enam_bulan_terakhir_menghitung_mundur_dari_hari_ini(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Periode Enam');

        $this->makePresensi($generus, $kelompok, 'Kegiatan Batas Enam Bulan', '2026-06-18');
        $this->makePresensi($generus, $kelompok, 'Kegiatan Sebelum Batas Enam Bulan', '2026-06-17');

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->set('periode', '6')
            ->assertSee('Kegiatan Batas Enam Bulan')
            ->assertDontSee('Kegiatan Sebelum Batas Enam Bulan');
    }

    public function test_pencarian_nama_kegiatan_dan_pencarian_kosong(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Pencarian');

        $this->makePresensi($generus, $kelompok, 'Pengajian Remaja', '2026-12-01');
        $this->makePresensi($generus, $kelompok, 'Olahraga Pagi', '2026-12-02');

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->assertSee('Pengajian Remaja')
            ->assertSee('Olahraga Pagi')
            ->set('search', 'Pengajian')
            ->assertSee('Pengajian Remaja')
            ->assertDontSee('Olahraga Pagi')
            ->set('search', '')
            ->assertSee('Pengajian Remaja')
            ->assertSee('Olahraga Pagi');
    }

    public function test_filter_status_hanya_semua_hadir_dan_izin(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Status');

        $this->makePresensi($generus, $kelompok, 'Kegiatan Status Hadir', '2026-12-01', 'hadir');
        $this->makePresensi($generus, $kelompok, 'Kegiatan Status Izin', '2026-12-02', 'izin');
        $this->makePresensi($generus, $kelompok, 'Kegiatan Status Alpha', '2026-12-03', 'alpha');

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->set('status', '')
            ->assertSee('Kegiatan Status Hadir')
            ->assertSee('Kegiatan Status Izin')
            ->assertSee('Kegiatan Status Alpha')
            ->set('status', 'hadir')
            ->assertSee('Kegiatan Status Hadir')
            ->assertDontSee('Kegiatan Status Izin')
            ->assertDontSee('Kegiatan Status Alpha')
            ->set('status', 'izin')
            ->assertSee('Kegiatan Status Izin')
            ->assertDontSee('Kegiatan Status Hadir')
            ->assertDontSee('Kegiatan Status Alpha')
            ->set('status', 'alpha')
            ->assertSet('status', '')
            ->assertSee('Kegiatan Status Alpha');
    }

    public function test_kombinasi_pencarian_periode_dan_status(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Kombinasi');

        $this->makePresensi($generus, $kelompok, 'Pengajian Kombinasi', '2026-10-18', 'hadir');
        $this->makePresensi($generus, $kelompok, 'Pengajian Lama', '2026-08-18', 'izin');
        $this->makePresensi($generus, $kelompok, 'Pengajian Luar Periode', '2026-05-01', 'hadir');
        $this->makePresensi($generus, $kelompok, 'Olahraga Kombinasi', '2026-10-18', 'izin');

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->set('search', 'Pengajian')
            ->set('periode', '3')
            ->set('status', 'hadir')
            ->assertSee('Pengajian Kombinasi')
            ->assertDontSee('Pengajian Lama')
            ->assertDontSee('Pengajian Luar Periode')
            ->assertDontSee('Olahraga Kombinasi')
            ->set('status', 'izin')
            ->assertDontSee('Pengajian Kombinasi')
            ->assertDontSee('Pengajian Lama')
            ->set('periode', '6')
            ->assertSee('Pengajian Lama')
            ->assertDontSee('Pengajian Kombinasi')
            ->set('search', 'Olahraga')
            ->set('status', 'izin')
            ->assertSee('Olahraga Kombinasi');
    }

    public function test_reset_filter_mengembalikan_default_dan_halaman_pertama(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Reset Filter');

        for ($i = 1; $i <= 12; $i++) {
            $this->makePresensi(
                $generus,
                $kelompok,
                'Kegiatan Reset '.$i,
                '2026-12-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'hadir'
            );
        }

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->call('setPage', 2)
            ->assertSet('page', 2)
            ->set('search', 'Reset')
            ->assertSet('page', 1)
            ->set('periode', '1')
            ->set('status', 'izin')
            ->call('resetFilter')
            ->assertSet('search', '')
            ->assertSet('periode', '6')
            ->assertSet('status', '')
            ->assertSet('page', 1)
            ->assertSee('Kegiatan Reset 1');
    }

    public function test_filter_berubah_mereset_pagination_ke_halaman_pertama(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Pagination Filter');

        for ($i = 1; $i <= 12; $i++) {
            $this->makePresensi(
                $generus,
                $kelompok,
                'Kegiatan Halaman '.$i,
                '2026-12-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'hadir'
            );
        }

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->call('setPage', 2)
            ->assertSet('page', 2)
            ->set('status', 'hadir')
            ->assertSet('page', 1)
            ->call('setPage', 2)
            ->assertSet('page', 2)
            ->set('periode', '3')
            ->assertSet('page', 1)
            ->call('setPage', 2)
            ->set('search', 'Halaman')
            ->assertSet('page', 1);
    }

    public function test_riwayat_tidak_pernah_menampilkan_data_generus_lain(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Sendiri');
        [$kelompokLain, $generusLain] = $this->portalContext('Generus Lain');

        $this->makePresensi($generus, $kelompok, 'Kegiatan Milik Sendiri', '2026-12-01');
        $this->makePresensi($generusLain, $kelompokLain, 'Kegiatan Milik Orang Lain', '2026-12-01');

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->assertSee('Kegiatan Milik Sendiri')
            ->assertDontSee('Kegiatan Milik Orang Lain')
            ->set('search', 'Orang Lain')
            ->assertDontSee('Kegiatan Milik Orang Lain');
    }

    public function test_riwayat_menampilkan_metode_manual_kartu_dan_qr(): void
    {
        [$kelompok, $generus, $user] = $this->portalContext('Generus Metode Verifikasi');

        $this->makePresensi($generus, $kelompok, 'Kegiatan Metode Manual', '2026-12-01', 'hadir', 'manual');
        $this->makePresensi($generus, $kelompok, 'Kegiatan Metode Kartu', '2026-12-02', 'hadir', 'kartu');
        $this->makePresensi($generus, $kelompok, 'Kegiatan Metode QR', '2026-12-03', 'hadir', 'qr');

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->assertSee('Kegiatan Metode Manual')
            ->assertSee('Kegiatan Metode Kartu')
            ->assertSee('Kegiatan Metode QR')
            ->assertSee('Manual')
            ->assertSee('Kartu')
            ->assertSee('QR');
    }
}

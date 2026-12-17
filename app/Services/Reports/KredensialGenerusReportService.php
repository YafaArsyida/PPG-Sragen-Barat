<?php

namespace App\Services\Reports;

use App\Models\Generus;
use App\Services\KredensialGenerator;

class KredensialGenerusReportService
{
    public function buildRows(iterable $generusList): array
    {
        $rows = [];

        foreach ($generusList as $generus) {
            if (! $generus instanceof Generus) {
                continue;
            }

            $account = $generus->pengguna;
            $mustChangePassword = $account ? (bool) $account->must_change_password : false;

            if (! $account) {
                $password = '-';
                $keterangan = 'Belum ada akun';
            } elseif ($mustChangePassword) {
                $password = KredensialGenerator::DEFAULT_PASSWORD;
                $keterangan = 'Wajib ganti password';
            } else {
                $password = 'Sudah diganti';
                $keterangan = 'Password sudah diubah';
            }

            $rows[] = [
                'nama_generus' => $generus->nama_generus,
                'kelompok' => optional($generus->ms_kelompok)->nama_kelompok ?? '-',
                'desa' => optional(optional($generus->ms_kelompok)->ms_desa)->nama_desa ?? '-',
                'username' => $account->username ?? '-',
                'password' => $password,
                'keterangan' => $keterangan,
            ];
        }

        return $rows;
    }
}

<?php

namespace App\Services;

use App\Models\Generus;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class GenerusAccountService
{
    private const CHUNK_SIZE = 100;

    public function __construct(
        private UsernameGenerator $usernameGenerator,
        private KredensialGenerator $kredensialGenerator
    ) {}

    /**
     * Buat akun untuk Generus yang belum memiliki akun.
     * Mengembalikan kredensial plaintext hanya untuk hasil operasi saat ini.
     */
    public function generateForGenerusIds(array $generusIds, int $maxAttempts = 3): array
    {
        return $this->generateBulkForGenerusIds($generusIds, $maxAttempts)['credentials'];
    }

    /**
     * Generate akun secara bertahap dan kembalikan ringkasan lengkap.
     */
    public function generateBulkForGenerusIds(array $generusIds, int $maxAttempts = 3): array
    {
        $ids = $this->normalizeIds($generusIds);

        $summary = [
            'processed' => count($ids),
            'created' => 0,
            'skipped' => 0,
            'failed' => 0,
            'failures' => [],
            'credentials' => [],
        ];

        if (empty($ids) || $maxAttempts < 1) {
            return $summary;
        }

        $existingGenerusIds = Generus::query()
            ->whereIn('ms_generus_id', $ids)
            ->pluck('ms_generus_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $existingGenerusMap = array_flip($existingGenerusIds);

        $validIds = [];

        foreach ($ids as $id) {
            if (isset($existingGenerusMap[$id])) {
                $validIds[] = $id;

                continue;
            }

            $summary['failures'][] = [
                'ms_generus_id' => $id,
                'nama_generus' => null,
                'reason' => 'Data Generus tidak ditemukan atau sudah dihapus.',
            ];
        }

        if (empty($validIds)) {
            $summary['failed'] = count($summary['failures']);

            return $summary;
        }

        $havingAccountIds = User::query()
            ->whereIn('ms_generus_id', $validIds)
            ->pluck('ms_generus_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $havingAccountMap = array_flip($havingAccountIds);

        $summary['skipped'] += count($havingAccountIds);

        $targetIds = array_values(array_filter(
            $validIds,
            fn ($id) => ! isset($havingAccountMap[$id])
        ));

        foreach (array_chunk($targetIds, self::CHUNK_SIZE) as $chunkIds) {
            try {
                $chunkResult = $this->generateChunk($chunkIds, $maxAttempts);

                $summary['created'] += count($chunkResult['credentials']);
                $summary['skipped'] += $chunkResult['skipped'];
                $summary['credentials'] = array_merge(
                    $summary['credentials'],
                    $chunkResult['credentials']
                );

                foreach ($chunkResult['failures'] as $failure) {
                    $summary['failures'][] = $failure;
                }
            } catch (\Throwable $e) {
                Log::error('Gagal membuat akun generus', [
                    'exception' => get_class($e),
                    'generus_ids' => $chunkIds,
                ]);

                $names = Generus::query()
                    ->whereIn('ms_generus_id', $chunkIds)
                    ->pluck('nama_generus', 'ms_generus_id');

                foreach ($chunkIds as $id) {
                    $summary['failures'][] = [
                        'ms_generus_id' => $id,
                        'nama_generus' => $names[$id] ?? null,
                        'reason' => 'Terjadi kesalahan saat membuat akun.',
                    ];
                }
            }
        }

        $summary['failed'] = count($summary['failures']);

        return $summary;
    }

    /**
     * Reset password akun Generus tanpa mengubah username, relasi, atau peran.
     */
    public function resetPasswordForGenerus(int $generusId): ?array
    {
        return DB::transaction(function () use ($generusId) {
            $generus = Generus::query()
                ->with('pengguna')
                ->whereKey($generusId)
                ->lockForUpdate()
                ->first();

            if (! $generus || ! $generus->pengguna) {
                return null;
            }

            $account = $generus->pengguna;
            $password = $this->kredensialGenerator->defaultPassword();

            DB::table('ms_pengguna')
                ->where('ms_pengguna_id', $account->ms_pengguna_id)
                ->update([
                    'password' => Hash::make($password),
                    'must_change_password' => 1,
                    'updated_at' => now()->toDateTimeString(),
                ]);

            return [
                'ms_generus_id' => $generus->ms_generus_id,
                'nama_generus' => $generus->nama_generus,
                'username' => $account->username,
                'password' => $password,
            ];
        });
    }

    private function generateChunk(array $chunkIds, int $maxAttempts): array
    {
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($chunkIds) {
                    $targets = Generus::query()
                        ->whereIn('ms_generus_id', $chunkIds)
                        ->whereDoesntHave('pengguna')
                        ->orderBy('ms_generus_id')
                        ->lockForUpdate()
                        ->get(['ms_generus_id', 'nama_generus']);


                    $foundCount = Generus::query()
                        ->whereIn('ms_generus_id', $chunkIds)
                        ->count();

                    $skipped = max(0, $foundCount - $targets->count());

                    if ($targets->isEmpty()) {
                        return [
                            'credentials' => [],
                            'skipped' => $skipped,
                            'failures' => [],
                        ];
                    }

                    $taken = [];
                    $password = $this->kredensialGenerator->defaultPassword();
                    $passwordHash = Hash::make($password);
                    $now = now()->toDateTimeString();
                    $rows = [];
                    $credentials = [];

                    foreach ($targets as $generus) {
                        $base = UsernameGenerator::normalize($generus->nama_generus);

                        if ($base === null) {
                            $base = 'generus'.$generus->ms_generus_id;
                        }

                        $username = $this->availableUsername($base, $taken);

                        $rows[] = [
                            'nama' => $username,
                            'username' => $username,
                            'email' => null,
                            'password' => $passwordHash,
                            'peran' => 'GENERUS',
                            'ms_generus_id' => $generus->ms_generus_id,
                            'is_active' => 1,
                            'must_change_password' => 1,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];

                        $credentials[] = [
                            'ms_generus_id' => $generus->ms_generus_id,
                            'nama_generus' => $generus->nama_generus,
                            'username' => $username,
                            'password' => $password,
                        ];
                    }

                    foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                        DB::table('ms_pengguna')->insert($chunk);
                    }

                    return [
                        'credentials' => $credentials,
                        'skipped' => $skipped,
                        'failures' => [],
                    ];
                });
            } catch (QueryException $e) {
                if (! $this->isDuplicateKey($e) || $attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        return [
            'credentials' => [],
            'skipped' => 0,
            'failures' => [],
        ];
    }

    private function availableUsername(string $base, array &$taken): string
    {
        $base = substr($base, 0, UsernameGenerator::MAX_LENGTH);
        $candidate = $base;
        $suffix = 0;

        while ($this->usernameIsTaken($candidate, $taken)) {
            $suffix++;
            $suffixText = (string) $suffix;
            $maxBaseLength = max(1, UsernameGenerator::MAX_LENGTH - strlen($suffixText));
            $trimmedBase = rtrim(substr($base, 0, $maxBaseLength), '.-_');
            $candidate = ($trimmedBase !== '' ? $trimmedBase : 'generus') . $suffixText;
        }

        $taken[strtolower($candidate)] = true;

        return $candidate;
    }

    private function usernameIsTaken(string $candidate, array $taken): bool
    {
        $key = strtolower($candidate);

        return isset($taken[$key]) || $this->usernameExists($key);
    }

    private function usernameExists(string $lowerUsername): bool
    {
        return User::query()
            ->whereRaw('LOWER(username) = ?', [$lowerUsername])
            ->exists();
    }

    private function normalizeIds(array $generusIds): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', $generusIds),
            fn ($id) => $id > 0
        )));
    }

    private function isDuplicateKey(QueryException $e): bool
    {
        return (string) $e->getCode() === '23000'
            || str_contains(strtolower($e->getMessage()), 'duplicate');
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class UsernameGenerator
{
    public const PREFIX = 'GNR';

    public const SEQUENCE_NAME = 'generus_username';

    public const MIN_DIGITS = 4;

    public const MAX_LENGTH = 50;

    /**
     * Normalisasi nama menjadi username yang aman.
     * Contoh: "Eva Dwi Lestari" => "eva".
     */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $value = Str::lower(Str::ascii($value));
        $parts = preg_split('/\s+/u', $value) ?: [];
        $token = '';

        foreach ($parts as $part) {
            $part = preg_replace('/[^a-z0-9._-]/', '', $part) ?? '';
            $part = trim($part, '.-_');

            if ($part !== '') {
                $token = $part;
                break;
            }
        }

        if ($token === '') {
            return null;
        }

        $token = preg_replace('/\.{2,}/', '.', $token) ?? '';
        $token = substr($token, 0, self::MAX_LENGTH);
        $token = trim($token, '.-_');

        return $token === '' ? null : $token;
    }

    public function next(): string
    {
        return $this->reserve(1)[0];
    }

    /**
     * Reserve a contiguous block of usernames atomically.
     *
     * @return array<int, string>
     */
    public function reserve(int $count): array
    {
        if ($count < 1) {
            throw new InvalidArgumentException('Jumlah username harus lebih dari 0.');
        }

        $end = DB::transaction(function () use ($count) {
            $now = now()->toDateTimeString();

            DB::table('ms_sequence')->insertOrIgnore([
                'name' => self::SEQUENCE_NAME,
                'value' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::statement(
                'UPDATE ms_sequence
                 SET value = LAST_INSERT_ID(value + ?), updated_at = ?
                 WHERE name = ?',
                [$count, $now, self::SEQUENCE_NAME]
            );

            return (int) DB::selectOne('SELECT LAST_INSERT_ID() AS value')->value;
        });

        $start = $end - $count + 1;
        $usernames = [];

        for ($number = $start; $number <= $end; $number++) {
            $usernames[] = self::format($number);
        }

        return $usernames;
    }

    public static function format(int $number): string
    {
        return self::PREFIX . str_pad((string) $number, self::MIN_DIGITS, '0', STR_PAD_LEFT);
    }
}

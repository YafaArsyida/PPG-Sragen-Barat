<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ms_pengguna', 'must_change_password')) {
            $after = Schema::hasColumn('ms_pengguna', 'is_active') ? ' AFTER is_active' : '';

            DB::statement(
                'ALTER TABLE ms_pengguna ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0' . $after
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ms_pengguna', 'must_change_password')) {
            DB::statement('ALTER TABLE ms_pengguna DROP COLUMN must_change_password');
        }
    }
};

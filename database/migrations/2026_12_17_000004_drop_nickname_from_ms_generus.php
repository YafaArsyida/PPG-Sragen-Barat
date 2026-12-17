<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ms_generus', 'nickname')) {
            DB::statement('ALTER TABLE ms_generus DROP COLUMN nickname');
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('ms_generus', 'nickname')) {
            DB::statement(
                'ALTER TABLE ms_generus ADD COLUMN nickname VARCHAR(100) NULL AFTER nama_generus'
            );
        }
    }
};

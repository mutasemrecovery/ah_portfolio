<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE agency_media MODIFY COLUMN type ENUM('video','image','visual_identity','website','events','exhibitions','production','mobile_app','ads') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("DELETE FROM agency_media WHERE type = 'ads'");
        DB::statement("ALTER TABLE agency_media MODIFY COLUMN type ENUM('video','image','visual_identity','website','events','exhibitions','production','mobile_app') NOT NULL");
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agency_media', function (Blueprint $table) {
            $table->string('url_secondary', 500)->nullable()->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('agency_media', function (Blueprint $table) {
            $table->dropColumn('url_secondary');
        });
    }
};

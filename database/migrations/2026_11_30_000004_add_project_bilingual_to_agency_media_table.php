<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agency_media', function (Blueprint $table) {
            if (!Schema::hasColumn('agency_media', 'project_ar')) {
                $table->string('project_ar', 200)->nullable()->after('project');
            }
            if (!Schema::hasColumn('agency_media', 'project_en')) {
                $table->string('project_en', 200)->nullable()->after('project_ar');
            }
        });
    }

    public function down(): void
    {
        Schema::table('agency_media', function (Blueprint $table) {
            $table->dropColumn(['project_ar', 'project_en']);
        });
    }
};

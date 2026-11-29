<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_service_areas', function (Blueprint $table) {
            if (! Schema::hasColumn('provider_service_areas', 'pincodes')) {
                $table->json('pincodes')->nullable()->after('radius_km');
            }
        });
    }

    public function down(): void
    {
        Schema::table('provider_service_areas', function (Blueprint $table) {
            if (Schema::hasColumn('provider_service_areas', 'pincodes')) {
                $table->dropColumn('pincodes');
            }
        });
    }
};


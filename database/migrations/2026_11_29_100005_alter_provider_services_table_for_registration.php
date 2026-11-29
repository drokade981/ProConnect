<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_services', function (Blueprint $table) {
            if (! Schema::hasColumn('provider_services', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('service_id')->constrained('categories')->nullOnDelete();
            }
            if (! Schema::hasColumn('provider_services', 'experience_months')) {
                $table->integer('experience_months')->default(0)->after('category_id');
            }
            if (! Schema::hasColumn('provider_services', 'pricing_model')) {
                $table->string('pricing_model', 30)->nullable()->after('experience_months');
            }
            if (! Schema::hasColumn('provider_services', 'license_number')) {
                $table->string('license_number', 100)->nullable()->after('pricing_model');
            }
        });
    }

    public function down(): void
    {
        Schema::table('provider_services', function (Blueprint $table) {
            if (Schema::hasColumn('provider_services', 'category_id')) {
                $table->dropConstrainedForeignId('category_id');
            }
            $cols = array_filter([
                Schema::hasColumn('provider_services', 'experience_months') ? 'experience_months' : null,
                Schema::hasColumn('provider_services', 'pricing_model') ? 'pricing_model' : null,
                Schema::hasColumn('provider_services', 'license_number') ? 'license_number' : null,
            ]);
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};


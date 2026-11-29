<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            if (! Schema::hasColumn('providers', 'dob')) {
                $table->date('dob')->nullable()->after('bio');
            }
            if (! Schema::hasColumn('providers', 'gender')) {
                $table->string('gender', 20)->nullable()->after('dob');
            }
            if (! Schema::hasColumn('providers', 'verification_status')) {
                $table->enum('verification_status', ['pending', 'in_review', 'approved', 'rejected', 'expired'])
                    ->default('pending')
                    ->after('verification');
            }
            if (! Schema::hasColumn('providers', 'emergency_available')) {
                $table->boolean('emergency_available')->default(false)->after('acceptance_rate');
            }
            if (! Schema::hasColumn('providers', 'travel_other_cities')) {
                $table->boolean('travel_other_cities')->default(false)->after('emergency_available');
            }
        });
    }

    public function down(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('providers', 'dob') ? 'dob' : null,
                Schema::hasColumn('providers', 'gender') ? 'gender' : null,
                Schema::hasColumn('providers', 'verification_status') ? 'verification_status' : null,
                Schema::hasColumn('providers', 'emergency_available') ? 'emergency_available' : null,
                Schema::hasColumn('providers', 'travel_other_cities') ? 'travel_other_cities' : null,
            ]);
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};


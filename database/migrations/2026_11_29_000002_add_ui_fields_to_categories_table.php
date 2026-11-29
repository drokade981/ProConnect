<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->integer('avg_arrival_mins')->default(35)->after('icon_url');
            $table->string('icon_key')->default('sparkles')->after('avg_arrival_mins');
            $table->string('icon_bg')->default('#1F2A6B')->after('icon_key');
            $table->string('tile_bg')->nullable()->after('icon_bg');
            $table->string('row_subtitle')->nullable()->after('tile_bg');
            $table->boolean('show_in_rows')->default(false)->after('row_subtitle');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn([
                'avg_arrival_mins',
                'icon_key',
                'icon_bg',
                'tile_bg',
                'row_subtitle',
                'show_in_rows',
            ]);
        });
    }
};


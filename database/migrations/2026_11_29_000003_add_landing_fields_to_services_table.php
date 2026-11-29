<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->decimal('base_price', 10, 2)->default(499.00)->after('duration_min');
            $table->decimal('rating', 3, 2)->default(4.80)->after('base_price');
            $table->string('reviews_label')->default('1.2k')->after('rating');
            $table->string('icon_key')->nullable()->after('reviews_label');
            $table->string('card_gradient')->nullable()->after('icon_key');
            $table->boolean('is_most_booked')->default(false)->after('card_gradient');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'base_price',
                'rating',
                'reviews_label',
                'icon_key',
                'card_gradient',
                'is_most_booked',
            ]);
        });
    }
};


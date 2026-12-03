<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'credit_balance')) {
                $table->unsignedInteger('credit_balance')->default(0)->after('referred_by');
            }
        });

        if (! Schema::hasTable('referral_transactions')) {
            Schema::create('referral_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignUuid('related_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignUuid('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
                $table->enum('type', ['earned', 'redeemed']);
                $table->integer('points');
                $table->string('description');
                $table->timestamps();

                $table->index(['user_id', 'created_at'], 'idx_ref_tx_user');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_transactions');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'credit_balance')) {
                $table->dropColumn('credit_balance');
            }
        });
    }
};

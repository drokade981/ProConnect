<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_bank_accounts', function (Blueprint $table) {
            if (! Schema::hasColumn('provider_bank_accounts', 'account_holder')) {
                $table->string('account_holder', 100)->nullable()->after('account_name');
            }
            if (! Schema::hasColumn('provider_bank_accounts', 'account_number_encrypted')) {
                $table->text('account_number_encrypted')->nullable()->after('account_no_enc');
            }
            if (! Schema::hasColumn('provider_bank_accounts', 'account_last4')) {
                $table->string('account_last4', 4)->nullable()->after('account_number_encrypted');
            }
        });
    }

    public function down(): void
    {
        Schema::table('provider_bank_accounts', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('provider_bank_accounts', 'account_holder') ? 'account_holder' : null,
                Schema::hasColumn('provider_bank_accounts', 'account_number_encrypted') ? 'account_number_encrypted' : null,
                Schema::hasColumn('provider_bank_accounts', 'account_last4') ? 'account_last4' : null,
            ]);
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};


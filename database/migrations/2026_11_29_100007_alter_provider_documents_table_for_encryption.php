<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('provider_documents', 'doc_number_encrypted')) {
                $table->text('doc_number_encrypted')->nullable()->after('doc_number');
            }
            if (! Schema::hasColumn('provider_documents', 'doc_number_last4')) {
                $table->string('doc_number_last4', 4)->nullable()->after('doc_number_encrypted');
            }
            if (! Schema::hasColumn('provider_documents', 'doc_number_hash')) {
                $table->string('doc_number_hash', 64)->nullable()->unique()->after('doc_number_last4');
            }
            if (! Schema::hasColumn('provider_documents', 'file_path')) {
                $table->string('file_path')->nullable()->after('file_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('provider_documents', function (Blueprint $table) {
            if (Schema::hasColumn('provider_documents', 'doc_number_hash')) {
                $table->dropUnique(['doc_number_hash']);
            }
            $cols = array_filter([
                Schema::hasColumn('provider_documents', 'doc_number_encrypted') ? 'doc_number_encrypted' : null,
                Schema::hasColumn('provider_documents', 'doc_number_last4') ? 'doc_number_last4' : null,
                Schema::hasColumn('provider_documents', 'doc_number_hash') ? 'doc_number_hash' : null,
                Schema::hasColumn('provider_documents', 'file_path') ? 'file_path' : null,
            ]);
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};


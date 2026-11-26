<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('external_payment_id')->nullable()->after('note');
            $table->string('payment_sync_status', 10)->nullable()->index()->after('external_payment_id'); // pending|synced|failed
            $table->timestamp('payment_synced_at')->nullable()->after('payment_sync_status');
            $table->string('payment_sync_error', 500)->nullable()->after('payment_synced_at');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('crm_contact_id')->nullable()->after('address');
            $table->string('crm_sync_status', 10)->nullable()->index()->after('crm_contact_id'); // pending|synced|failed
            $table->timestamp('crm_synced_at')->nullable()->after('crm_sync_status');
            $table->string('crm_sync_error', 500)->nullable()->after('crm_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['external_payment_id', 'payment_sync_status', 'payment_synced_at', 'payment_sync_error']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['crm_contact_id', 'crm_sync_status', 'crm_synced_at', 'crm_sync_error']);
        });
    }
};

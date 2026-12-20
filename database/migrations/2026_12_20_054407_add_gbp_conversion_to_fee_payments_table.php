<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->decimal('gbp_amount', 12, 2)->nullable()->after('amount');
            $table->decimal('gbp_rate_pkr', 12, 4)->nullable()->after('gbp_amount');
            $table->decimal('gbp_pkr_amount', 12, 2)->nullable()->after('gbp_rate_pkr');
        });
    }

    public function down(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropColumn(['gbp_amount', 'gbp_rate_pkr', 'gbp_pkr_amount']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->decimal('admission_tuition_total', 12, 2)->nullable()->after('picture_path');
            $table->json('admission_fund_rows')->nullable()->after('admission_tuition_total');
            $table->json('admission_installments')->nullable()->after('admission_fund_rows');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'admission_tuition_total',
                'admission_fund_rows',
                'admission_installments',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->decimal('admission_concession_amount', 12, 2)->nullable()->after('admission_tuition_total');
            $table->decimal('admission_final_fee', 12, 2)->nullable()->after('admission_concession_amount');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['admission_concession_amount', 'admission_final_fee']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('application_number', 32)->nullable()->after('institute_id');
            $table->unique(['institute_id', 'application_number'], 'enquiries_institute_application_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropUnique('enquiries_institute_application_number_unique');
            $table->dropColumn('application_number');
        });
    }
};

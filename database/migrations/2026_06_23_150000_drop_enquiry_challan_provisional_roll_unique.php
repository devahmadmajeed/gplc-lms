<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->index('institute_id', 'enquiry_challans_institute_id_index');
        });

        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->dropUnique(['institute_id', 'provisional_roll_no']);
        });

        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->string('provisional_roll_no', 32)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->string('provisional_roll_no', 32)->nullable(false)->change();
        });

        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->unique(['institute_id', 'provisional_roll_no']);
        });

        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->dropIndex('enquiry_challans_institute_id_index');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->dropForeign(['enquiry_id']);
        });

        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->unsignedBigInteger('enquiry_id')->nullable()->change();
            $table->string('applicant_name', 255)->nullable()->after('enquiry_id');
            $table->string('father_name', 255)->nullable()->after('applicant_name');
        });

        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->foreign('enquiry_id')->references('id')->on('enquiries')->nullOnDelete();
        });

        if (DB::getSchemaBuilder()->hasTable('enquiries')) {
            $rows = DB::table('enquiry_challans')
                ->whereNull('applicant_name')
                ->whereNotNull('enquiry_id')
                ->get(['id', 'enquiry_id']);

            foreach ($rows as $row) {
                $enquiry = DB::table('enquiries')
                    ->where('id', $row->enquiry_id)
                    ->first(['child_name', 'father_name']);

                if ($enquiry === null) {
                    continue;
                }

                DB::table('enquiry_challans')
                    ->where('id', $row->id)
                    ->update([
                        'applicant_name' => $enquiry->child_name,
                        'father_name' => $enquiry->father_name,
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->dropForeign(['enquiry_id']);
            $table->dropColumn(['applicant_name', 'father_name']);
        });

        Schema::table('enquiry_challans', function (Blueprint $table) {
            $table->unsignedBigInteger('enquiry_id')->nullable(false)->change();
            $table->foreign('enquiry_id')->references('id')->on('enquiries')->cascadeOnDelete();
        });
    }
};

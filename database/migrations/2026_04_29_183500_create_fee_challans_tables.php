<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_challans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained('student_batch_enrollments')->nullOnDelete();
            $table->string('challan_no', 64)->unique();
            $table->string('semester_label', 128)->nullable();
            $table->date('due_on')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->string('mode', 16)->default('individual');
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('fee_challan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challan_id')->constrained('fee_challans')->cascadeOnDelete();
            $table->foreignId('charge_id')->nullable()->constrained('fee_charges')->nullOnDelete();
            $table->string('label', 255);
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_challan_items');
        Schema::dropIfExists('fee_challans');
    }
};

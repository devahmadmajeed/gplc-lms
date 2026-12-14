<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiry_challans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provisional_roll_no', 32);
            $table->string('challan_no', 64)->unique();
            $table->date('due_on');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['institute_id', 'provisional_roll_no']);
        });

        Schema::create('enquiry_challan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_challan_id')->constrained()->cascadeOnDelete();
            $table->string('label', 255);
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_challan_items');
        Schema::dropIfExists('enquiry_challans');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('institutes', 'brand_offer_letter_signature_path')) {
            return;
        }

        Schema::table('institutes', function (Blueprint $table) {
            $table->string('brand_offer_letter_signature_path', 512)->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('institutes', 'brand_offer_letter_signature_path')) {
            return;
        }

        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn('brand_offer_letter_signature_path');
        });
    }
};

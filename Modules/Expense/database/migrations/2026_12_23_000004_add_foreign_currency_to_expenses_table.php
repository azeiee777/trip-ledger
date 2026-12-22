<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Adds columns only. Existing expenses keep their rupee amounts unchanged.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->char('currency', 3)->nullable()->after('amount');
            $table->decimal('original_amount', 14, 2)->nullable()->after('currency');
            $table->decimal('exchange_rate', 14, 6)->nullable()->after('original_amount');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['currency', 'original_amount', 'exchange_rate']);
        });
    }
};

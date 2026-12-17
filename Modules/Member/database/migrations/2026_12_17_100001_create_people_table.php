<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per human being. Whoever has an account is linked through user_id;
     * everyone else is a person somebody added to a trip.
     */
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->nullable()->index();
            $table->string('phone', 20)->nullable();
            $table->string('upi_id', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('food_preference', 20)->nullable();
            $table->string('emergency_contact')->nullable();
            $table->timestamps();

            $table->index(['created_by', 'name']);
        });

        Schema::table('trip_members', function (Blueprint $table) {
            $table->foreignId('person_id')->nullable()->after('user_id')->constrained('people')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('trip_members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('person_id');
        });

        Schema::dropIfExists('people');
    }
};

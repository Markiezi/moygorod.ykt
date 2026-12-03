<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('coins')->default(0);
        });

        Schema::create('geoguessr_rounds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('location_slug');
            $table->decimal('guess_latitude', 10, 7)->nullable();
            $table->decimal('guess_longitude', 10, 7)->nullable();
            $table->unsignedInteger('score')->nullable();
            $table->unsignedInteger('coins_earned')->default(0);
            $table->unsignedInteger('distance_meters')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('currency_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source');
            $table->string('event_id')->unique();
            $table->integer('amount');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('currency_transactions');
        Schema::dropIfExists('geoguessr_rounds');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('coins');
        });
    }
};

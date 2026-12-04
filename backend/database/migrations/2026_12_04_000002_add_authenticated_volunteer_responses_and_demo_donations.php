<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('volunteer_signups', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('activity')->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->timestamp('data_consent_at')->nullable();
            $table->unique(['user_id', 'activity']);
        });

        Schema::create('fundraising_donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('campaign_slug');
            $table->unsignedInteger('amount');
            $table->string('status')->default('simulated');
            $table->timestamps();
            $table->index(['campaign_slug', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fundraising_donations');

        Schema::table('volunteer_signups', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'activity']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['activity', 'age', 'data_consent_at']);
        });
    }
};

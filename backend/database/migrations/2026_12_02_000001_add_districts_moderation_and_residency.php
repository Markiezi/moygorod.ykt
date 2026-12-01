<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ru');
            $table->string('name_sah');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('resident');
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('residency_verified_at')->nullable();
        });

        Schema::table('initiatives', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('ballots', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->index(['initiative_id', 'district_id']);
        });

        Schema::table('proposals', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('pending');
            $table->index('status');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('moderation_note')->nullable();
            $table->string('ai_suggested_category')->nullable();
            $table->string('ai_classification_status')->nullable();
        });

        Schema::table('volunteer_signups', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('pending');
            $table->index('status');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('moderation_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('volunteer_signups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewer_id');
            $table->dropConstrainedForeignId('district_id');
            $table->dropColumn(['status', 'reviewed_at', 'moderation_note']);
        });

        Schema::table('proposals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewer_id');
            $table->dropConstrainedForeignId('district_id');
            $table->dropColumn([
                'status', 'reviewed_at', 'moderation_note', 'ai_suggested_category', 'ai_classification_status',
            ]);
        });

        Schema::table('ballots', function (Blueprint $table) {
            $table->dropIndex(['initiative_id', 'district_id']);
            $table->dropConstrainedForeignId('district_id');
        });

        Schema::table('initiatives', function (Blueprint $table) {
            $table->dropConstrainedForeignId('district_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('district_id');
            $table->dropColumn(['role', 'residency_verified_at']);
        });

        Schema::dropIfExists('districts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('initiatives', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title_ru');
            $table->string('title_sah');
            $table->string('summary_ru');
            $table->string('summary_sah');
            $table->string('image');
            $table->string('status');
            $table->boolean('featured')->default(false);
            $table->unsignedInteger('support_count')->default(0);
            $table->unsignedInteger('against_count')->default(0);
            $table->unsignedInteger('abstain_count')->default(0);
            $table->date('closed_on')->nullable();
            $table->timestamps();
        });

        Schema::create('ballots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('initiative_id')->constrained()->cascadeOnDelete();
            $table->string('choice');
            $table->timestamps();
            $table->unique(['user_id', 'initiative_id']);
        });

        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('topic');
            $table->string('title_ru');
            $table->string('title_sah');
            $table->string('excerpt_ru');
            $table->string('excerpt_sah');
            $table->text('body_ru');
            $table->text('body_sah');
            $table->string('image');
            $table->date('published_on');
            $table->timestamps();
        });

        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('category');
            $table->string('place')->nullable();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('proposal_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });

        Schema::create('volunteer_signups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_signups');
        Schema::dropIfExists('proposal_photos');
        Schema::dropIfExists('proposals');
        Schema::dropIfExists('news_articles');
        Schema::dropIfExists('ballots');
        Schema::dropIfExists('initiatives');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('identity_provider')->nullable();
            $table->string('demo_card_brand')->nullable();
            $table->string('demo_card_last_four', 4)->nullable();
            $table->timestamp('demo_card_bound_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'age',
                'identity_provider',
                'demo_card_brand',
                'demo_card_last_four',
                'demo_card_bound_at',
            ]);
        });
    }
};

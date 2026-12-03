<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('coins', 'diamonds');
        });

        Schema::table('geoguessr_rounds', function (Blueprint $table) {
            $table->renameColumn('coins_earned', 'diamonds_earned');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('diamonds', 'coins');
        });

        Schema::table('geoguessr_rounds', function (Blueprint $table) {
            $table->renameColumn('diamonds_earned', 'coins_earned');
        });
    }
};

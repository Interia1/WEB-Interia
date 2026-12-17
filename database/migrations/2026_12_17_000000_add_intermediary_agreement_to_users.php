<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_intermediary')->default(false);
            $table->text('intermediary_terms')->nullable();
            $table->text('intermediary_reward')->nullable();
            $table->boolean('allows_cutting_configurator')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_intermediary', 'intermediary_terms', 'intermediary_reward', 'allows_cutting_configurator']);
        });
    }
};

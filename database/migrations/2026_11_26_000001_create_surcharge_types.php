<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surcharge_types', function (Blueprint $table) {
            $table->string('name', 100)->primary();
        });

        DB::table('surcharge_types')->insertUsing(['name'], DB::table('products')
            ->select('surcharge_name')->whereNotNull('surcharge_name')->where('surcharge_name', '<>', '')->distinct());
        foreach (['Dovozný príplatok', 'Expresná výroba'] as $name) {
            DB::table('surcharge_types')->updateOrInsert(['name' => $name]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surcharge_types');
    }
};

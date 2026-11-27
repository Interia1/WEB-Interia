<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surcharge_price_suggestions', function (Blueprint $table) {
            $table->string('name', 100);
            $table->string('currency', 3);
            $table->decimal('net', 10, 2);
            $table->primary(['name', 'currency']);
        });

        DB::table('products')->whereNotNull('surcharge_name')->whereNotNull('surcharge_net')
            ->orderBy('updated_at')->orderBy('id')
            ->chunk(500, function ($products) {
                foreach ($products as $product) {
                    DB::table('surcharge_price_suggestions')->updateOrInsert(
                        ['name' => $product->surcharge_name, 'currency' => $product->currency],
                        ['net' => $product->surcharge_net],
                    );
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('surcharge_price_suggestions');
    }
};

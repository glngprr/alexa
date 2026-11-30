<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('weight_grams')->nullable()->after('weight');
        });

        // Backfill weight_grams from existing display weight strings (e.g. "±280g" -> 280)
        DB::table('products')
            ->select(['id', 'weight'])
            ->orderBy('id')
            ->chunkById(100, function ($products) {
                foreach ($products as $product) {
                    if (preg_match('/(\d+)/', (string) $product->weight, $matches)) {
                        $grams = (int) $matches[1];
                        if ($grams > 0) {
                            DB::table('products')
                                ->where('id', $product->id)
                                ->update(['weight_grams' => $grams]);
                        }
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('weight_grams');
        });
    }
};

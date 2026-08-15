<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestamps();
        });
        
        // Populate default test prices for existing tests
        $tests = DB::table('tests')->get();
        foreach ($tests as $t) {
            DB::table('test_prices')->insert([
                'test_id' => $t->id,
                'price' => $t->price,
                'effective_from' => now()->format('Y-m-d'),
                'is_current' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('test_prices');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->date('rate_date');
            $table->decimal('rate_to_uah', 10, 4);
            $table->timestamps();

            // одна валюта - один курс на дату
            $table->unique(['currency_id', 'rate_date']);
        });

        // індекс для швидкого пошуку найближчої попередньої дати
        DB::statement('CREATE INDEX exchange_rates_currency_date_desc ON exchange_rates (currency_id, rate_date DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};

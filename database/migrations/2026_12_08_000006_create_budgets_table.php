<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->char('month_year', 7);
            $table->decimal('limit_amount_uah', 14, 2);
            $table->timestamps();

            // один ліміт на категорію за місяць
            $table->unique(['user_id', 'category_id', 'month_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};

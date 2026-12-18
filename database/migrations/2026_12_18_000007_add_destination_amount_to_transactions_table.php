<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // сума, яка зарахована на рахунок-отримувач (у його валюті).
            // Зберігаємо, щоб при редагуванні/видаленні переказу точно скасувати
            // зарахування, навіть якщо курси в архіві потім оновили
            $table->decimal('destination_amount', 14, 2)->nullable()->after('destination_account_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('destination_amount');
        });
    }
};

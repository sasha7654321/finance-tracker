<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $fillable = [
        'user_id',
        'currency_id',
        'name',
        'initial_balance',
        'current_balance',
        'is_archived',
    ];

    protected $casts = [
        'initial_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_archived' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    // операції з цього рахунку
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // перекази, які надійшли на цей рахунок
    public function incomingTransfers()
    {
        return $this->hasMany(Transaction::class, 'destination_account_id');
    }
}

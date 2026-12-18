<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'account_id',
        'category_id',
        'type',
        'amount',
        'currency_id',
        'amount_in_uah',
        'rate_used',
        'transaction_date',
        'destination_account_id',
        'destination_amount',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_in_uah' => 'decimal:2',
        'rate_used' => 'decimal:4',
        'destination_amount' => 'decimal:2',
        'transaction_date' => 'date',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    // рахунок-отримувач (для переказів)
    public function destinationAccount()
    {
        return $this->belongsTo(Account::class, 'destination_account_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }
}

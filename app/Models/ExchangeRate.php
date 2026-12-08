<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $fillable = [
        'currency_id',
        'rate_date',
        'rate_to_uah',
    ];

    // decimal:4 повертає курс рядком з 4 знаками
    protected $casts = [
        'rate_date' => 'date',
        'rate_to_uah' => 'decimal:4',
    ];

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }
}

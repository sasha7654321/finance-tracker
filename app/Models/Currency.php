<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $fillable = [
        'code',
        'name',
        'symbol',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // архів курсів цієї валюти
    public function exchangeRates()
    {
        return $this->hasMany(ExchangeRate::class);
    }

    // рахунки в цій валюті
    public function accounts()
    {
        return $this->hasMany(Account::class);
    }
}

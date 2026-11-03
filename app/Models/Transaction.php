<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'type',
        'category',
        'description',
        'amount',
        'transaction_date',
        'notes',
    ];

    protected $casts = [
        'amount' => 'integer',
        'transaction_date' => 'date',
    ];
}
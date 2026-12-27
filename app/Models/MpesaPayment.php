<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MpesaPayment extends Model
{
    protected $fillable = [
        'user_id', 'sale_id', 'checkout_request_id', 'phone', 'amount',
        'status', 'message', 'receipt', 'is_test', 'checked_at',
    ];

    protected $attributes = ['status' => 'pending'];

    protected $casts = ['amount' => 'integer', 'is_test' => 'boolean', 'checked_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}

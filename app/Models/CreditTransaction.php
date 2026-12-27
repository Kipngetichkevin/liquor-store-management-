<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditTransaction extends Model
{
    public const TYPE_CREDIT = 'credit';   // customer took drinks on debt
    public const TYPE_PAYMENT = 'payment'; // customer paid back

    protected $fillable = [
        'customer_id',
        'daily_sheet_id',
        'sale_id',
        'transaction_date',
        'type',
        'amount',
        'note',
        'recorded_by',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function sheet()
    {
        return $this->belongsTo(DailySheet::class, 'daily_sheet_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

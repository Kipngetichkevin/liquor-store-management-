<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailySheet extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'sheet_date',
        'attendant_id',
        'status',
        'is_count_day',
        'total_sales',
        'total_cost',
        'gross_profit',
        'till_amount',
        'cash_amount',
        'expenses_total',
        'credit_given',
        'credit_received',
        'expected_money',
        'shortage',
        'missing_value',
        'card_sales',
        'shortage_reason',
        'notes',
        'closed_at',
        'closed_by',
    ];

    protected $casts = [
        'sheet_date' => 'date',
        'closed_at' => 'datetime',
        'total_sales' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'gross_profit' => 'decimal:2',
        'till_amount' => 'decimal:2',
        'cash_amount' => 'decimal:2',
        'expenses_total' => 'decimal:2',
        'credit_given' => 'decimal:2',
        'credit_received' => 'decimal:2',
        'expected_money' => 'decimal:2',
        'shortage' => 'decimal:2',
        'missing_value' => 'decimal:2',
        'is_count_day' => 'boolean',
        'card_sales' => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(DailySheetItem::class);
    }

    /** Sales made at the till during this day. */
    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function creditTransactions()
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function receipts()
    {
        return $this->hasMany(StockReceipt::class)->latest();
    }

    public function attendant()
    {
        return $this->belongsTo(User::class, 'attendant_id');
    }

    public function closer()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    /** Money counted at closing (till + cash). */
    public function getCountedMoneyAttribute(): float
    {
        return (float) $this->till_amount + (float) $this->cash_amount;
    }

    /** Profit after the day's expenses. */
    public function getNetProfitAttribute(): float
    {
        return (float) $this->gross_profit - (float) $this->expenses_total;
    }
}

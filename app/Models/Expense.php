<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public const CATEGORIES = [
        'shop' => 'Shop / supplies',
        'transport' => 'Transport / boda',
        'tokens' => 'Electricity tokens',
        'internet' => 'Internet / data',
        'salary' => 'Salary / wages',
        'stock_replacement' => 'Stock replacement',
        'other' => 'Other',
    ];

    protected $fillable = [
        'daily_sheet_id',
        'expense_date',
        'category',
        'description',
        'amount',
        'paid_from',
        'recorded_by',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function sheet()
    {
        return $this->belongsTo(DailySheet::class, 'daily_sheet_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}

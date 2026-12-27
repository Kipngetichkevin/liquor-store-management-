<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailySheetItem extends Model
{
    protected $fillable = [
        'daily_sheet_id',
        'product_id',
        'opening_qty',
        'added_qty',
        'closing_qty',
        'counted_qty',
        'variance_qty',
        'sold_qty',
        'selling_price',
        'cost_price',
        'amount',
        'profit',
        'note',
        'pos_qty',
        'pos_amount',
        'other_qty',
    ];

    protected $casts = [
        'opening_qty' => 'integer',
        'added_qty' => 'integer',
        'closing_qty' => 'integer',
        'counted_qty' => 'integer',
        'variance_qty' => 'integer',
        'sold_qty' => 'integer',
        'selling_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'profit' => 'decimal:2',
        'pos_qty' => 'integer',
        'pos_amount' => 'decimal:2',
        'other_qty' => 'integer',
    ];

    public function sheet()
    {
        return $this->belongsTo(DailySheet::class, 'daily_sheet_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** Stock available during the day. */
    public function getAvailableQtyAttribute(): int
    {
        return (int) $this->opening_qty + (int) $this->added_qty + (int) $this->other_qty;
    }
}

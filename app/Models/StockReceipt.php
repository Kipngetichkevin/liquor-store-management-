<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReceipt extends Model
{
    protected $fillable = [
        'daily_sheet_id',
        'path',
        'original_name',
        'mime_type',
        'supplier',
        'amount',
        'note',
        'uploaded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function sheet()
    {
        return $this->belongsTo(DailySheet::class, 'daily_sheet_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}

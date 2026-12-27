<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Shop settings entered on screen. Every value is stored encrypted, so M-Pesa keys can't be
 * read from a copy of the database alone.
 */
class Setting extends Model
{
    protected $primaryKey = 'name';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['name', 'value'];

    public static function read(string $name, ?string $default = null): ?string
    {
        $value = static::find($name)?->value;

        try {
            return $value === null ? $default : Crypt::decryptString($value);
        } catch (DecryptException) {
            return $default; // saved with a different APP_KEY: has to be entered again
        }
    }

    /** The name on receipts, the sign-in page and the top bar. */
    public static function shop(): string
    {
        return static::read('shop_name') ?: 'Liquor Store';
    }

    public static function store(string $name, ?string $value): void
    {
        static::updateOrCreate(['name' => $name], ['value' => blank($value) ? null : Crypt::encryptString($value)]);
    }
}

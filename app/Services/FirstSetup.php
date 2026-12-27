<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Support\Facades\DB;

/** Names the shop and creates its administrator. Used by the installer and by the first-run page. */
class FirstSetup
{
    public static function rules(): array
    {
        return self::shopRules() + [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    public static function shopRules(): array
    {
        return [
            'shop_name' => 'required|string|max:60',
            'till' => 'nullable|digits_between:5,8',
        ];
    }

    public function shop(array $data): void
    {
        Setting::store('shop_name', $data['shop_name']);
        Setting::store('mpesa_till', $data['till'] ?? null);
    }

    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $this->shop($data);
            if (! Category::exists()) {
                (new CategorySeeder)->run();
            }

            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]);
        });
    }
}

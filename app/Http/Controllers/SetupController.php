<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// First run of the Windows app: names the shop and creates its administrator.
class SetupController extends Controller
{
    public function show()
    {
        $this->ensureAvailable();

        return view('auth.setup', ['till' => config('mpesa.till')]);
    }

    public function store(Request $request)
    {
        $this->ensureAvailable();

        $data = $request->validate([
            'shop_name' => 'required|string|max:60',
            'till' => 'nullable|digits_between:5,8',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $admin = DB::transaction(function () use ($data) {
            Setting::store('shop_name', $data['shop_name']);
            Setting::store('mpesa_till', $data['till'] ?? null);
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

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('products.create')->with('success', 'Your shop is ready. Add your first product here.');
    }

    private function ensureAvailable(): void
    {
        abort_unless(config('app.desktop') && User::doesntExist(), 404);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FirstSetup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// First run of the Windows app, when the installer was not given the details: names the shop and creates its administrator.
class SetupController extends Controller
{
    public function show()
    {
        $this->ensureAvailable();

        return view('auth.setup', ['till' => config('mpesa.till')]);
    }

    public function store(Request $request, FirstSetup $setup)
    {
        $this->ensureAvailable();

        $admin = $setup->create($request->validate(FirstSetup::rules()));

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('products.create')->with('success', 'Your shop is ready. Add your first product here.');
    }

    private function ensureAvailable(): void
    {
        abort_unless(config('app.desktop') && User::doesntExist(), 404);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\MpesaPayment;
use App\Models\Setting;
use App\Services\GoogleSheet;
use App\Services\MpesaException;
use App\Services\MpesaService;
use App\Traits\RoleCheckTrait;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    use RoleCheckTrait;

    public function edit()
    {
        $check = $this->checkRole('admin');
        if ($check !== true) return $check;

        return view('pages.settings.edit', [
            'shopName' => Setting::read('shop_name', 'Liquor Store'),
            'till' => MpesaService::till(),
            'storeNumber' => Setting::read('mpesa_store_number'),
            'mode' => Setting::read('mpesa_mode', 'live'),
            // The keys themselves never go back to the screen, only whether there is one.
            'saved' => collect(MpesaService::KEYS)->mapWithKeys(fn ($key) => [$key => filled(Setting::read("mpesa_$key"))]),
            'ready' => MpesaService::ready(),
            'sheet' => GoogleSheet::connected(),
            'unused' => MpesaPayment::with('user')->where('status', 'paid')->whereNull('sale_id')->latest()->limit(20)->get(),
        ]);
    }

    public function update(Request $request)
    {
        $check = $this->checkRole('admin');
        if ($check !== true) return $check;

        $data = $request->validate([
            'shop_name' => 'required|string|max:60',
            'till' => 'nullable|digits_between:5,8',
            'store_number' => 'nullable|digits_between:5,8',
            'mode' => 'required|in:live,sandbox',
            'consumer_key' => 'nullable|string|max:255',
            'consumer_secret' => 'nullable|string|max:255',
            'passkey' => 'nullable|string|max:255',
        ]);

        Setting::store('shop_name', $data['shop_name']);
        Setting::store('mpesa_till', $data['till'] ?? null);
        Setting::store('mpesa_store_number', $data['store_number'] ?? null);
        Setting::store('mpesa_mode', $data['mode']);

        foreach (MpesaService::KEYS as $key) {
            if ($request->boolean('remove_keys')) {
                Setting::store("mpesa_$key", null);
            } elseif (filled($data[$key] ?? null)) {
                Setting::store("mpesa_$key", trim($data[$key]));
            }
        }

        auth()->user()->logActivity('update', 'settings', 'Changed the shop and M-Pesa settings');

        return redirect()->route('settings.edit')->with('success', 'Settings saved.');
    }

    /** Signs in to Safaricom with the saved keys. No money moves and nobody gets a message. */
    public function check(MpesaService $mpesa)
    {
        $check = $this->checkRole('admin');
        if ($check !== true) return $check;

        try {
            $mpesa->token();
        } catch (MpesaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Safaricom accepted the consumer key and secret. Now test the store number and passkey with a KSh 1 sale.');
    }
}

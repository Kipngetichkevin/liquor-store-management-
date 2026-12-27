<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\GoogleSheet;
use App\Services\SheetException;
use App\Traits\RoleCheckTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// The owner's Google Sheet backup. Admin only: cashiers never see that page, the link or the code.
class GoogleSheetController extends Controller
{
    use RoleCheckTrait;

    public function show()
    {
        $check = $this->checkRole('admin');
        if ($check !== true) return $check;

        $last = Setting::read('sheet_last_sent');

        return view('pages.settings.google-sheet', [
            'connected' => GoogleSheet::connected(),
            'script' => GoogleSheet::connected() ? null : GoogleSheet::script(),
            'last' => $last ? Carbon::parse($last) : null,
            'problem' => Setting::read('sheet_problem'),
            'waiting' => DB::table('sheet_changes')->count(),
        ]);
    }

    public function connect(Request $request, GoogleSheet $sheet)
    {
        $check = $this->checkRole('admin');
        if ($check !== true) return $check;

        $request->merge(['url' => trim((string) $request->url)]);
        $request->validate(
            ['url' => ['required', 'regex:#^https://script\.google\.com/(a/macros/[\w.-]+|macros)/s/[\w-]+/exec$#']],
            ['url.*' => 'Paste the Web app URL. It starts with https://script.google.com and ends with /exec.'],
        );

        Setting::store('sheet_url', $request->url);
        try {
            $sheet->send();
        } catch (SheetException $e) {
            Setting::store('sheet_url', null);

            return back()->withInput()->with('error', $e->getMessage());
        }

        GoogleSheet::everythingChanged();
        Setting::store('sheet_problem', null);
        auth()->user()->logActivity('update', 'settings', 'Connected the Google Sheet backup');

        return redirect()->route('settings.sheet')->with('success', 'Connected. Your sales and stock will appear in the sheet within a few minutes.');
    }

    public function send(Request $request, GoogleSheet $sheet)
    {
        $check = $this->checkRole('admin');
        if ($check !== true) return $check;

        if ($request->boolean('everything')) {
            GoogleSheet::everythingChanged();

            return back()->with('success', 'Everything will be sent again within a few minutes.');
        }

        try {
            $sheet->send();
            $sheet->sync(1);
        } catch (SheetException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'The sheet is working.');
    }

    /** Also makes a new secret word, so the old code stops accepting rows from here. */
    public function disconnect()
    {
        $check = $this->checkRole('admin');
        if ($check !== true) return $check;

        foreach (['sheet_url', 'sheet_secret', 'sheet_problem', 'sheet_last_sent'] as $name) {
            Setting::store($name, null);
        }
        DB::table('sheet_changes')->delete();
        auth()->user()->logActivity('update', 'settings', 'Disconnected the Google Sheet backup');

        return back()->with('success', 'Disconnected. What is already in your sheet stays there.');
    }
}

<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

const SHEET = 'https://script.google.com/macros/s/AKfy-test_1/exec';

beforeEach(function () {
    Http::preventStrayRequests();
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->product = Product::create(['sku' => '007', 'name' => '=Gin', 'category_id' => Category::create(['name' => 'Gin'])->id, 'price' => 1160, 'cost_price' => 600, 'stock_quantity' => 10]);
    $this->actingAs($this->admin);
    $this->sell = function () {
        $this->postJson('/pos/cart/add', ['product_id' => $this->product->id, 'quantity' => 2])->assertOk();
        $this->post('/pos/checkout', ['payment_method' => 'cash', 'amount_paid' => 2320]);
    };
    $this->tabs = fn () => collect(Http::recorded()->last()[0]['tabs'])->keyBy('name');
});

it('connects, then sends old and new sales and stock', function () {
    Http::fake([SHEET => Http::response(['ok' => true])]);
    ($this->sell)();
    expect(DB::table('sheet_changes')->count())->toBe(0);

    $this->post('/settings/google-sheet', ['url' => ' '.SHEET.' '])->assertSessionHas('success');
    $this->artisan('sheet:sync')->assertSuccessful();

    $tabs = ($this->tabs)();
    expect($tabs->keys()->all())->toBe(['Till totals', 'Till sales', 'Till items', 'Daily sheets', 'Stock changes', 'Stock now'])
        ->and($tabs['Till totals']['rows'][0])->toEqual([now()->toDateString(), 1, 2320, 2320, 0, 0, 0, 320, 800])
        ->and($tabs['Till sales']['rows'][0][3])->toBe('2 x =Gin')
        ->and($tabs['Stock now']['rows'][0][4])->toBe(8)
        ->and(DB::table('sheet_changes')->count())->toBe(0);
    foreach ($tabs as $tab) {
        foreach ($tab['rows'] as $row) {
            expect(count($row))->toBe(count($tab['headers']));
        }
    }

    // Nothing new, nothing sent. A voided sale is sent again.
    $sent = count(Http::recorded());
    $this->artisan('sheet:sync')->assertSuccessful();
    Http::assertSentCount($sent);
    $this->post('/sales/'.Sale::sole()->id.'/void');
    $this->artisan('sheet:sync')->assertSuccessful();
    expect(($this->tabs)()['Till sales']['rows'][0][9])->toBe('Cancelled')->and(($this->tabs)()['Till totals']['rows'][0][2])->toEqual(0);
});

it('keeps selling and keeps every sale when the internet is off', function () {
    Setting::store('sheet_url', SHEET);
    $online = false;
    Http::fake([SHEET => function () use (&$online) { return $online ? Http::response(['ok' => true]) : throw new ConnectionException('off'); }]);

    ($this->sell)();
    $waiting = DB::table('sheet_changes')->count();
    $this->artisan('sheet:sync')->assertFailed();
    expect($waiting)->toBeGreaterThan(0)->and(DB::table('sheet_changes')->count())->toBe($waiting);
    $this->get('/settings/google-sheet')->assertSee('No internet');
    $this->travel(2)->days();
    $this->get('/dashboard')->assertSee('not reached your Google Sheet');

    $online = true;
    $this->artisan('sheet:sync')->assertSuccessful();
    expect(DB::table('sheet_changes')->count())->toBe(0);
    $this->get('/settings/google-sheet')->assertDontSee('No internet');
});

it('sends a record again if it changed while it was being sent', function () {
    Setting::store('sheet_url', SHEET);
    ($this->sell)();
    Http::fake([SHEET => function () { GoogleSheet::changed('sale', 1); return Http::response(['ok' => true]); }]);
    (new GoogleSheet)->sync(1);
    expect(DB::table('sheet_changes')->pluck('type')->all())->toBe(['sale']);
});

it('explains a wrong set-up and does not stay half connected', function ($reply, string $message) {
    Http::fake([SHEET => $reply]);
    $this->post('/settings/google-sheet', ['url' => SHEET])->assertSessionHas('error', fn ($e) => str_contains($e, $message));
    expect(GoogleSheet::connected())->toBeFalse();
})->with([
    [fn () => Http::response(['ok' => false, 'error' => 'secret']), 'Copy it again'],
    [fn () => Http::response('<html>Sign in</html>'), 'Who has access'],
    [fn () => Http::response('', 404), 'Web app URL'],
]);

it('only sends to Google', function (string $url) {
    $this->post('/settings/google-sheet', ['url' => $url])->assertSessionHasErrors('url');
})->with(['https://example.com/macros/s/x/exec', 'http://script.google.com/macros/s/x/exec', 'https://script.google.com.evil.com/macros/s/x/exec', 'https://script.google.com/macros/s/x/dev', 'https://docs.google.com/spreadsheets/d/x/edit']);

it('hides the sheet from everyone but the admin', function (string $role) {
    GoogleSheet::secret();
    $this->actingAs(User::factory()->create(['role' => $role]));
    $this->get('/settings/google-sheet')->assertRedirect('/dashboard');
    foreach (['', '/send', '/disconnect'] as $page) {
        $this->post('/settings/google-sheet'.$page, ['url' => SHEET])->assertRedirect('/dashboard');
    }
    expect(GoogleSheet::connected())->toBeFalse();
})->with(['manager', 'cashier', 'stock_keeper']);

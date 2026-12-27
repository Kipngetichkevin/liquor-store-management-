<?php

use App\Models\Category;
use App\Models\CreditTransaction;
use App\Models\Customer;
use App\Models\DailySheet;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\GoogleSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-12-28 12:00'); // a Monday, so not the stock count day
    $this->cashier = User::factory()->create(['role' => 'cashier']);
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->gin = Product::create(['sku' => 'G', 'name' => 'Gin', 'category_id' => Category::create(['name' => 'Gin'])->id, 'price' => 1000, 'cost_price' => 600, 'stock_quantity' => 20]);
    $this->beer = Product::create(['sku' => 'B', 'name' => 'Beer', 'category_id' => $this->gin->category_id, 'price' => 250, 'cost_price' => 150, 'stock_quantity' => 50]);
    $this->actingAs($this->cashier);

    $this->sell = function (Product $product, int $quantity, array $pay = []) {
        $this->postJson('/pos/cart/add', ['product_id' => $product->id, 'quantity' => $quantity])->assertOk();
        $this->post('/pos/checkout', $pay + ['payment_method' => 'cash', 'amount_paid' => 100000])->assertSessionMissing('error');

        return Sale::latest('id')->first();
    };
    $this->sheet = fn () => DailySheet::where('status', 'open')->sole();
    $this->row = fn (Product $product) => DailySheet::latest('id')->first()->items()->where('product_id', $product->id)->sole();
    $this->type = fn (Product $product, array $row) => $this->post('/daily-sheets/'.($this->sheet)()->id.'/counts', ['items' => [($this->row)($product)->id => $row]]);
    $this->stock = fn (Product $product) => $product->fresh()->stock_quantity;
});

it('counts till sales and typed sales together, once', function () {
    ($this->sell)($this->gin, 2);
    $sheet = ($this->sheet)();
    ($this->type)($this->gin, ['sold_qty' => 3, 'added_qty' => 0])->assertSessionMissing('error');
    ($this->sell)($this->gin, 1);
    // Saving the page again must not lose or repeat anything.
    ($this->type)($this->gin, ['sold_qty' => 3, 'added_qty' => 0]);

    $row = ($this->row)($this->gin);
    expect($row->only('opening_qty', 'pos_qty', 'sold_qty', 'closing_qty'))->toBe(['opening_qty' => 20, 'pos_qty' => 3, 'sold_qty' => 6, 'closing_qty' => 14])
        ->and((float) $row->amount)->toBe(6000.0)->and((float) $row->profit)->toBe(2400.0)
        ->and(($this->stock)($this->gin))->toBe(14)
        ->and((float) $sheet->fresh()->expected_money)->toBe(6000.0);
    $this->get("/daily-sheets/{$sheet->id}")->assertOk()->assertSee('+ 3 till')->assertSee('value="3"', false);
});

it('completes the day with the right stock and records, and opens the next', function () {
    ($this->sell)($this->gin, 2, ['payment_method' => 'mobile_money', 'mpesa_code' => 'SLR4K7T2QX']);
    ($this->type)($this->beer, ['sold_qty' => 10]);
    $sheet = ($this->sheet)();
    $this->post("/daily-sheets/{$sheet->id}/expenses", ['category' => 'transport', 'amount' => 200, 'paid_from' => 'takings']);
    $this->post("/daily-sheets/{$sheet->id}/cash-up", ['till_amount' => 2000, 'cash_amount' => 2300]);
    $this->post("/daily-sheets/{$sheet->id}/close")->assertSessionHas('success');

    $sheet->refresh();
    expect($sheet->status)->toBe('closed')->and((float) $sheet->total_sales)->toBe(4500.0)->and((float) $sheet->shortage)->toBe(0.0)
        ->and(($this->stock)($this->gin))->toBe(18)->and(($this->stock)($this->beer))->toBe(40)
        ->and((int) StockMovement::where('product_id', $this->gin->id)->sum('quantity_change'))->toBe(-2)
        ->and((int) StockMovement::where('product_id', $this->beer->id)->sum('quantity_change'))->toBe(-10)
        ->and(($this->sheet)()->sheet_date->toDateString())->toBe('2026-12-29')
        ->and(($this->row)($this->gin)->opening_qty)->toBe(18);

    // A sale later the same evening goes to the new open day, and the old day stays as it was.
    ($this->sell)($this->gin, 1);
    expect(($this->row)($this->gin)->closing_qty)->toBe(17)->and((float) $sheet->fresh()->total_sales)->toBe(4500.0);
    $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertSee('4,500');
});

it('keeps a sale after midnight on the day that is still open', function () {
    ($this->sell)($this->gin, 1);
    $this->travelTo('2026-12-29 01:30');
    ($this->sell)($this->gin, 1);
    expect(DailySheet::count())->toBe(1)->and(($this->row)($this->gin)->pos_qty)->toBe(2);
});

it('lets the till sell a delivery as soon as it is typed', function () {
    $this->post('/daily-sheets', ['sheet_date' => '2026-12-28']);
    ($this->type)($this->gin, ['added_qty' => 12, 'sold_qty' => 0]);
    expect(($this->stock)($this->gin))->toBe(32);
    ($this->sell)($this->gin, 25);
    expect(($this->row)($this->gin)->closing_qty)->toBe(7)->and(($this->stock)($this->gin))->toBe(7);
});

it('does not lose stock changed on other pages when the day is completed', function () {
    ($this->sell)($this->gin, 1);
    $this->gin->fresh()->updateStock(6, 'purchase', 'PO-1', 'Order received');
    $new = Product::create(['sku' => 'N', 'name' => 'New Rum', 'category_id' => $this->gin->category_id, 'price' => 900, 'cost_price' => 500, 'stock_quantity' => 5]);
    ($this->sell)($new, 1);
    $sheet = ($this->sheet)();
    expect(($this->row)($this->gin)->other_qty)->toBe(6)->and(($this->row)($new)->closing_qty)->toBe(4);
    $this->get("/daily-sheets/{$sheet->id}")->assertSee('+6 other');

    $this->post("/daily-sheets/{$sheet->id}/cash-up", ['till_amount' => 0, 'cash_amount' => 1900]);
    $this->post("/daily-sheets/{$sheet->id}/close")->assertSessionHas('success');
    expect(($this->stock)($this->gin))->toBe(25)->and(($this->stock)($new))->toBe(4)
        ->and(StockMovement::where('product_id', $this->gin->id)->latest('id')->first()->new_quantity)->toBe(25);
});

it('takes a voided sale off the day, but not off a completed day', function () {
    $sale = ($this->sell)($this->gin, 2);
    $this->actingAs($this->admin)->post("/sales/{$sale->id}/void")->assertSessionHas('success');
    expect(($this->row)($this->gin)->sold_qty)->toBe(0)->and(($this->stock)($this->gin))->toBe(20)->and((float) ($this->sheet)()->expected_money)->toBe(0.0);

    $sale = ($this->sell)($this->gin, 2);
    $sheet = ($this->sheet)();
    $this->post("/daily-sheets/{$sheet->id}/cash-up", ['till_amount' => 0, 'cash_amount' => 2000]);
    $this->post("/daily-sheets/{$sheet->id}/close");
    $this->post("/sales/{$sale->id}/void")->assertSessionHas('error');
    expect($sale->fresh()->status)->toBe('completed')->and(($this->stock)($this->gin))->toBe(18);

    // Reopening allows it.
    $this->post("/daily-sheets/{$sheet->id}/reopen")->assertSessionHas('success');
    $this->post("/sales/{$sale->id}/void")->assertSessionHas('success');
    expect(($this->stock)($this->gin))->toBe(20);
});

it('puts a till sale on credit into customer debts', function () {
    $this->postJson('/pos/cart/add', ['product_id' => $this->gin->id, 'quantity' => 1]);
    $this->post('/pos/checkout', ['payment_method' => 'credit'])->assertSessionHas('error');
    $this->post('/pos/checkout', ['payment_method' => 'credit', 'credit_customer_name' => 'Made Up Customer'])->assertSessionMissing('error');

    $customer = Customer::sole();
    $sheet = ($this->sheet)();
    expect($customer->credit_balance)->toBe(1000.0)->and((float) $sheet->total_sales)->toBe(1000.0)->and((float) $sheet->expected_money)->toBe(0.0);

    // Only voiding the sale removes that debt.
    $this->delete("/daily-sheets/{$sheet->id}/credit/".CreditTransaction::sole()->id)->assertSessionHas('error');
    $this->actingAs($this->admin)->post('/sales/'.Sale::sole()->id.'/void');
    expect($customer->fresh()->credit_balance)->toBe(0.0);
});

it('leaves card payments and discounts out of the expected money', function () {
    ($this->sell)($this->gin, 1, ['payment_method' => 'card']);
    $gold = Customer::create(['customer_code' => 'C1', 'name' => 'Gold', 'tier' => 'platinum']);
    $this->post('/pos/select-customer', ['customer_id' => $gold->id])->assertOk();
    ($this->sell)($this->gin, 1);

    $sheet = ($this->sheet)();
    expect((float) $sheet->total_sales)->toBe(1900.0)->and((float) $sheet->expected_money)->toBe(900.0);
});

it('needs a delivery photo, and shows it to staff only', function () {
    Storage::fake('local');
    $this->post('/daily-sheets', ['sheet_date' => '2026-12-28']);
    ($this->type)($this->gin, ['added_qty' => 5]);
    $sheet = ($this->sheet)();
    $this->post("/daily-sheets/{$sheet->id}/cash-up", ['till_amount' => 0, 'cash_amount' => 0]);
    $this->post("/daily-sheets/{$sheet->id}/close")->assertSessionHas('error');
    $this->post("/daily-sheets/{$sheet->id}/receipts", ['photo' => UploadedFile::fake()->image('r.jpg')])->assertSessionHas('success');
    $photo = "/daily-sheets/{$sheet->id}/receipts/".$sheet->receipts()->sole()->id;
    $this->get($photo)->assertOk();
    $this->post("/daily-sheets/{$sheet->id}/close")->assertSessionHas('success');
    auth()->logout();
    $this->get($photo)->assertRedirect('/login');
});

it('sends completed days to the Google Sheet', function () {
    Setting::store('sheet_url', 'https://script.google.com/macros/s/x/exec');
    Http::fake(['*' => Http::response(['ok' => true])]);
    ($this->sell)($this->gin, 2);
    $sheet = ($this->sheet)();
    $this->post("/daily-sheets/{$sheet->id}/cash-up", ['till_amount' => 0, 'cash_amount' => 1500, 'shortage_reason' => 'Made up']);
    $this->post("/daily-sheets/{$sheet->id}/close");
    (new GoogleSheet)->sync();

    $tabs = Http::recorded()->flatMap(fn ($sent) => $sent[0]['tabs'])->keyBy('name');
    $day = collect($tabs['Daily sheets']['rows'])->firstWhere(0, '2026-12-28');
    expect(array_combine($tabs['Daily sheets']['headers'], $day))->toMatchArray(['Sales' => 2000.0, 'Cash' => 1500.0, 'Short (+) or over (-)' => 500.0, 'Status' => 'Closed'])
        ->and($tabs['Daily stock']['rows'])->toHaveCount(2)->and(count($tabs['Daily stock']['rows'][0]))->toBe(count($tabs['Daily stock']['headers']))
        ->and(DB::table('sheet_changes')->count())->toBe(0);
    // Looking at a page sends nothing.
    $this->get('/daily-sheets/'.($this->sheet)()->id);
    expect(DB::table('sheet_changes')->count())->toBe(0);
});

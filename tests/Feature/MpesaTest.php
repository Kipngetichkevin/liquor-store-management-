<?php

use App\Models\Category;
use App\Models\MpesaPayment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Services\MpesaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    $this->cashier = User::factory()->create(['role' => 'cashier']);
    $this->product = Product::create(['sku' => 'M-1', 'name' => 'Test Gin', 'category_id' => Category::create(['name' => 'Gin'])->id, 'price' => 1160, 'cost_price' => 600, 'stock_quantity' => 10]);
    Setting::store('mpesa_till', '123456');
    $this->actingAs($this->cashier);
    $this->fillCart = fn (int $quantity = 2) => $this->postJson('/pos/cart/add', ['product_id' => $this->product->id, 'quantity' => $quantity])->assertOk();
    $this->turnOnPrompts = function () {
        foreach (['store_number' => '7654321', 'consumer_key' => 'key', 'consumer_secret' => 'secret', 'passkey' => 'pass'] as $name => $value) {
            Setting::store("mpesa_$name", $value);
        }
    };
    $this->safaricom = fn ($query, $push = null) => Http::fake([
        '*/oauth/*' => Http::response(['access_token' => 'token', 'expires_in' => '3599']),
        '*/stkpush/*' => $push ?? Http::response(['ResponseCode' => '0', 'CheckoutRequestID' => 'ws_1']),
        '*/stkpushquery/*' => $query,
    ]);
});

it('completes a sale with the code from the customer\'s message', function () {
    ($this->fillCart)();

    $this->get('/pos')->assertOk()->assertSee('123456')->assertSee('KSh 2,320')->assertDontSee('Send request');
    $this->post('/pos/checkout', ['payment_method' => 'mobile_money', 'mpesa_code' => ' slr4k 7t2qx '])->assertSessionHasNoErrors();

    $sale = Sale::sole();
    expect($sale->mpesa_receipt)->toBe('SLR4K7T2QX')
        ->and((float) $sale->amount_paid)->toBe(2320.0)
        ->and((float) $sale->change)->toBe(0.0)
        ->and($this->product->fresh()->stock_quantity)->toBe(8);
    $this->get("/pos/receipt/{$sale->id}")->assertOk()->assertSee('SLR4K7T2QX')->assertSee('M-Pesa');
    Http::assertNothingSent();
});

it('refuses a missing, wrong or already used code', function () {
    ($this->fillCart)();
    foreach (['', 'ABC', 'ABCDEFGHIJ', '1234567890', 'SLR4K7T2QX1'] as $code) {
        $this->post('/pos/checkout', ['payment_method' => 'mobile_money', 'mpesa_code' => $code])->assertSessionHas('error');
    }
    expect(Sale::count())->toBe(0);

    $this->post('/pos/checkout', ['payment_method' => 'mobile_money', 'mpesa_code' => 'SLR4K7T2QX']);
    ($this->fillCart)();
    $this->post('/pos/checkout', ['payment_method' => 'mobile_money', 'mpesa_code' => 'slr4k7t2qx'])->assertSessionHas('error');
    expect(Sale::count())->toBe(1);
});

it('sends a till payment request for the amount in the cart, and sells only when it is paid', function () {
    ($this->turnOnPrompts)();
    ($this->safaricom)(Http::sequence()
        ->push(['errorCode' => '500.001.1001', 'errorMessage' => 'The transaction is being processed'], 500)
        ->push(['ResponseCode' => '0', 'ResultCode' => '0', 'ResultDesc' => 'ok']));
    ($this->fillCart)();

    $id = $this->postJson('/mpesa/initiate', ['phone' => '0712 345 678', 'amount' => 1])->assertOk()->assertJson(['status' => 'pending', 'amount' => 2320])->json('id');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'api.safaricom.co.ke/mpesa/stkpush/v1') && $r['TransactionType'] === 'CustomerBuyGoodsOnline'
        && $r['Amount'] === 2320 && $r['PartyB'] === '123456' && $r['BusinessShortCode'] === '7654321' && $r['PartyA'] === '254712345678'
        && base64_decode($r['Password']) === '7654321pass'.$r['Timestamp']);

    $checkout = ['payment_method' => 'mobile_money', 'mpesa_payment_id' => $id];
    $this->getJson("/mpesa/query/$id")->assertJson(['status' => 'pending']);
    $this->post('/pos/checkout', $checkout)->assertSessionHas('error');
    expect(Sale::count())->toBe(0);

    $this->travel(5)->seconds();
    $this->getJson("/mpesa/query/$id")->assertJson(['status' => 'paid']);
    expect($this->get('/pos')->viewData('openPayment')->status)->toBe('paid');
    $this->post('/pos/checkout', $checkout);
    expect(Sale::sole()->mobile_number)->toBe('254712345678')->and(MpesaPayment::sole()->sale_id)->toBe(Sale::sole()->id);

    // The same payment can't buy anything else.
    ($this->fillCart)();
    $this->post('/pos/checkout', $checkout)->assertSessionHas('error');
    expect(Sale::count())->toBe(1);
});

it('does not sell a different cart with a payment', function () {
    $payment = MpesaPayment::create(['user_id' => $this->cashier->id, 'checkout_request_id' => 'ws_2', 'phone' => '254712345678', 'amount' => 1160, 'status' => 'paid']);
    ($this->fillCart)(2);

    $this->post('/pos/checkout', ['payment_method' => 'mobile_money', 'mpesa_payment_id' => $payment->id])->assertSessionHas('error');
    expect(Sale::count())->toBe(0);

    $this->actingAs(User::factory()->create(['role' => 'cashier']))->getJson("/mpesa/query/{$payment->id}")->assertNotFound();
});

it('tells the cashier why a payment failed', function (string $code, string $message) {
    ($this->turnOnPrompts)();
    ($this->safaricom)(Http::response(['ResultCode' => $code, 'ResultDesc' => 'x']));
    $payment = MpesaPayment::create(['user_id' => $this->cashier->id, 'checkout_request_id' => 'ws_3', 'phone' => '254712345678', 'amount' => 10]);

    $this->getJson("/mpesa/query/{$payment->id}")->assertJson(['status' => 'failed'])->assertSee($message);
})->with([['1032', 'cancelled'], ['1', 'not have enough money'], ['1037', 'did not answer'], ['2001', 'wrong M-Pesa PIN']]);

it('sends a request once only when the internet drops', function () {
    ($this->turnOnPrompts)();
    ($this->safaricom)(null, fn () => throw new ConnectionException('timeout'));
    ($this->fillCart)();

    $this->postJson('/mpesa/initiate', ['phone' => '0712345678'])->assertStatus(502)->assertSee('check their phone');
    Http::assertSentCount(1); // the sign-in; the failed request itself is not counted
    expect(MpesaPayment::count())->toBe(0);
});

it('does not believe a forged message from the internet', function () {
    ($this->turnOnPrompts)();
    ($this->safaricom)(Http::response(['ResultCode' => '1032', 'ResultDesc' => 'cancelled']));
    $payment = MpesaPayment::create(['user_id' => $this->cashier->id, 'checkout_request_id' => 'ws_4', 'phone' => '254712345678', 'amount' => 10]);
    auth()->logout();

    $this->postJson('/mpesa/callback', ['Body' => ['stkCallback' => ['CheckoutRequestID' => 'ws_4', 'ResultCode' => 0,
        'CallbackMetadata' => ['Item' => [['Name' => 'MpesaReceiptNumber', 'Value' => 'FAKE123456']]]]]])->assertOk();
    expect($payment->fresh()->status)->toBe('failed')->and($payment->fresh()->receipt)->toBeNull();
});

it('reads Kenyan phone numbers', function () {
    foreach (['0712345678', '+254 712 345 678', '712345678'] as $phone) {
        expect(MpesaService::phone($phone))->toBe('254712345678');
    }
    expect(MpesaService::phone('0110345678'))->toBe('254110345678')
        ->and(MpesaService::phone('12345'))->toBeNull()->and(MpesaService::phone(null))->toBeNull()
        ->and(MpesaService::amountDue(99.01))->toBe(100)->and(MpesaService::amountDue(100.0))->toBe(100);
});

it('lets only an admin see or change the settings, and never shows a key', function () {
    $this->get('/settings')->assertRedirect('/dashboard');
    $this->post('/settings', ['shop_name' => 'X', 'mode' => 'live', 'till' => '999999'])->assertRedirect('/dashboard');
    expect(MpesaService::till())->toBe('123456');

    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->post('/settings', ['shop_name' => 'Corner Shop', 'mode' => 'live', 'till' => '123456', 'store_number' => '7654321',
        'consumer_key' => 'my-key', 'consumer_secret' => 'my-secret', 'passkey' => 'my-passkey'])->assertSessionHas('success');
    $this->get('/settings')->assertOk()->assertSee('Corner Shop')->assertDontSee('my-key')->assertDontSee('my-secret')->assertDontSee('my-passkey');
    expect(MpesaService::ready())->toBeTrue()->and(Setting::pluck('value')->implode(' '))->not->toContain('my-');

    // Empty boxes keep the keys; the tick box removes them.
    $this->post('/settings', ['shop_name' => 'Corner Shop', 'mode' => 'live', 'till' => '123456', 'store_number' => '7654321']);
    expect(MpesaService::ready())->toBeTrue();
    $this->post('/settings', ['shop_name' => 'Corner Shop', 'mode' => 'live', 'till' => '123456', 'store_number' => '7654321', 'remove_keys' => 1]);
    expect(MpesaService::ready())->toBeFalse();
});

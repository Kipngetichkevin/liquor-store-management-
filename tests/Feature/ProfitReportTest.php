<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function shopSale(User $user, string $status = 'completed'): Sale
{
    $category = Category::firstOrCreate(['name' => 'Whisky']);
    $product = Product::firstOrCreate(['sku' => 'T-1'], ['name' => 'Test Whisky', 'category_id' => $category->id, 'price' => 1160, 'cost_price' => 600, 'stock_quantity' => 10]);

    // Two bottles: 2,320 paid, of which 320 is tax. They cost the shop 1,200, so the profit is 800.
    $sale = Sale::create(['invoice_number' => 'T-'.uniqid(), 'user_id' => $user->id, 'subtotal' => 2000, 'tax_amount' => 320, 'total_amount' => 2320, 'payment_method' => 'cash', 'status' => $status]);
    SaleItem::create(['sale_id' => $sale->id, 'product_id' => $product->id, 'quantity' => 2, 'unit_price' => 1000, 'subtotal' => 2000, 'total_price' => 2320]);

    return $sale;
}

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    shopSale($this->admin);
    shopSale($this->admin, 'cancelled');
    $this->actingAs($this->admin);
});

it('takes tax and stock cost off the profit report, including today', function () {
    $totals = $this->get('/reports/profit')->assertOk()->viewData('totals');

    expect((float) $totals['revenue'])->toBe(2320.0)
        ->and((float) $totals['cost'])->toBe(1200.0)
        ->and((float) $totals['profit'])->toBe(800.0);
});

it('shows the same profit in the weekly and monthly reports', function () {
    expect((float) $this->get('/sales/weekly')->assertOk()->viewData('totalProfit'))->toBe(800.0)
        ->and((float) $this->get('/sales/monthly')->assertOk()->viewData('summary')['total_profit'])->toBe(800.0);
});

it('keeps payment pages behind the sign-in and has no test pages', function () {
    auth()->logout();

    $this->get('/mpesa/query/1')->assertRedirect('/login');
    foreach (['/test-stk', '/test-mpesa', '/test-connect', '/test'] as $page) {
        $this->get($page)->assertRedirect('/login');
    }
    $this->get('/login')->assertOk()->assertDontSee('admin@example.com');
});

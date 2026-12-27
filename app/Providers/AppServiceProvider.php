<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Services\GoogleSheet;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Whatever changes here is copied to the owner's Google Sheet, if there is one.
        Sale::saved(fn (Sale $sale) => GoogleSheet::changed('sale', $sale->id));
        SaleItem::saved(fn (SaleItem $item) => GoogleSheet::changed('sale', $item->sale_id));
        StockMovement::saved(fn (StockMovement $move) => GoogleSheet::changed('movement', $move->id));
        Product::saved(fn () => GoogleSheet::changed('stock', 0));
        Product::deleted(fn () => GoogleSheet::changed('stock', 0));
    }
}

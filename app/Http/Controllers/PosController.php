<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Customer;
use App\Models\CreditTransaction;
use App\Models\MpesaPayment;
use App\Services\DailySheetService;
use App\Services\MpesaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Traits\RoleCheckTrait;

class PosController extends Controller
{
    use RoleCheckTrait;

    public function index(Request $request)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $selectedCustomer = session('pos_customer');
        $products = Product::with('category')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
        $cart = session()->get('pos_cart', []);
        $breadcrumbs = [
            ['title' => 'Dashboard', 'url' => route('dashboard')],
            ['title' => 'Point of Sale', 'url' => route('pos.index')],
        ];

        $totals = self::totals();
        $mpesa = [
            'till'  => MpesaService::till(),
            'ready' => MpesaService::ready(),
            'test'  => MpesaService::isTest(),
            'due'   => MpesaService::amountDue($totals['total']),
        ];
        // Money already asked for or received but not on a sale yet, for example after the page was closed.
        $openPayment = MpesaPayment::where('user_id', auth()->id())->whereNull('sale_id')
            ->whereIn('status', ['pending', 'paid'])
            ->where('created_at', '>', now()->subHours(12))
            ->orderByRaw("status = 'paid' desc")->latest('id')->first();

        return view('pages.pos.index', compact('products', 'cart', 'breadcrumbs', 'selectedCustomer', 'totals', 'mpesa', 'openPayment') + [
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    /**
     * Search for customers (AJAX)
     */
    public function searchCustomers(Request $request)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $query = $request->get('q', '');
        $customers = Customer::where('name', 'like', "%{$query}%")
            ->orWhere('email', 'like', "%{$query}%")
            ->orWhere('phone', 'like', "%{$query}%")
            ->orWhere('customer_code', 'like', "%{$query}%")
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'customer_code', 'name', 'email', 'phone', 'tier', 'loyalty_points']);

        foreach ($customers as $customer) {
            $customer->tier_badge = $customer->tier_badge;
            $customer->discount = method_exists($customer, 'getDiscountPercentage') ? $customer->getDiscountPercentage() : 0;
        }

        return response()->json($customers);
    }

    /**
     * Select a customer for the current POS session
     */
    public function selectCustomer(Request $request)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $request->validate(['customer_id' => 'required|exists:customers,id']);
        $customer = Customer::find($request->customer_id);
        session(['pos_customer' => $customer]);

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'code' => $customer->customer_code,
                'tier' => $customer->tier,
                'tier_badge' => $customer->tier_badge,
                'points' => $customer->loyalty_points,
                'discount' => $customer->getDiscountPercentage()
            ]
        ]);
    }

    /**
     * Clear selected customer
     */
    public function clearCustomer()
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        session()->forget('pos_customer');
        return response()->json(['success' => true]);
    }

    /**
     * Quick add customer from POS
     */
    public function quickAddCustomer(Request $request)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|unique:customers,email',
        ]);

        $validated['customer_code'] = Customer::generateCustomerCode();
        $validated['member_since'] = now();
        $validated['loyalty_points'] = 0;
        $validated['total_spent'] = 0;
        $validated['total_visits'] = 0;
        $validated['tier'] = 'bronze';
        $validated['country'] = 'Kenya';
        $validated['sms_opt_in'] = false;
        $validated['email_opt_in'] = false;

        try {
            $customer = Customer::create($validated);
            session(['pos_customer' => $customer]);

            // Log activity
            auth()->user()->logActivity('create', 'customers', 'Quick added customer from POS: ' . $customer->name);

            return response()->json([
                'success' => true,
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'code' => $customer->customer_code,
                    'tier' => $customer->tier,
                    'tier_badge' => $customer->tier_badge,
                    'points' => $customer->loyalty_points,
                    'discount' => $customer->getDiscountPercentage()
                ],
                'message' => 'Customer added successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Quick add customer failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to add customer'
            ], 500);
        }
    }

    public function addToCart(Request $request)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($request->product_id);

        if ($product->stock_quantity < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient stock. Available: ' . $product->stock_quantity
            ], 422);
        }

        $cart = session()->get('pos_cart', []);

        if (isset($cart[$product->id])) {
            $newQty = $cart[$product->id]['quantity'] + $request->quantity;
            if ($product->stock_quantity < $newQty) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient stock. Available: ' . $product->stock_quantity
                ], 422);
            }
            $cart[$product->id]['quantity'] = $newQty;
            $cart[$product->id]['subtotal'] = $newQty * $cart[$product->id]['unit_price'];
        } else {
            $cart[$product->id] = [
                'id'         => $product->id,
                'name'       => $product->name,
                'sku'        => $product->sku,
                'unit_price' => $product->price,
                'quantity'   => $request->quantity,
                'subtotal'   => $request->quantity * $product->price,
            ];
        }

        session()->put('pos_cart', $cart);

        return response()->json([
            'success' => true,
            'cart'    => $cart,
            'total'   => $this->calculateCartTotal($cart),
        ]);
    }

    public function updateCart(Request $request)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:0',
        ]);

        $cart = session()->get('pos_cart', []);

        if ($request->quantity == 0) {
            unset($cart[$request->product_id]);
        } else {
            $product = Product::findOrFail($request->product_id);
            if ($product->stock_quantity < $request->quantity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient stock. Available: ' . $product->stock_quantity
                ], 422);
            }
            $cart[$request->product_id]['quantity'] = $request->quantity;
            $cart[$request->product_id]['subtotal'] = $request->quantity * $cart[$request->product_id]['unit_price'];
        }

        session()->put('pos_cart', $cart);

        return response()->json([
            'success' => true,
            'cart'    => $cart,
            'total'   => $this->calculateCartTotal($cart),
        ]);
    }

    public function removeFromCart(Request $request)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $request->validate(['product_id' => 'required']);

        $cart = session()->get('pos_cart', []);
        unset($cart[$request->product_id]);
        session()->put('pos_cart', $cart);

        return response()->json([
            'success' => true,
            'cart'    => $cart,
            'total'   => $this->calculateCartTotal($cart),
        ]);
    }

    public function clearCart()
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        session()->forget('pos_cart');
        return response()->json(['success' => true]);
    }

    public function store(Request $request)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $request->validate([
            'payment_method'    => 'required|in:cash,card,mobile_money,credit',
            'amount_paid'       => 'nullable|required_unless:payment_method,mobile_money,credit|numeric|min:0',
            'notes'             => 'nullable|string',
            'mpesa_code'        => 'nullable|string|max:20',
            'mpesa_payment_id'  => 'nullable|integer',
            'credit_customer_id' => 'nullable|exists:customers,id',
            'credit_customer_name' => 'nullable|string|max:255',
        ]);

        $cart = session()->get('pos_cart', []);
        $selectedCustomer = session('pos_customer');

        if (empty($cart)) {
            return back()->with('error', 'Cart is empty.');
        }

        $taxRate = config('pos.tax_rate', 16);
        ['discount' => $discountAmount, 'total' => $totalInclusive, 'subtotal' => $subtotal, 'tax' => $tax] = self::totals();

        $byMpesa = $request->payment_method === 'mobile_money';
        $amountPaid = $byMpesa ? MpesaService::amountDue($totalInclusive) : $request->amount_paid;
        $prompt = null;
        $mpesaCode = null;

        if ($byMpesa && $request->filled('mpesa_payment_id')) {
            $prompt = MpesaPayment::where('user_id', auth()->id())->findOrFail($request->mpesa_payment_id);
            $problem = match (true) {
                $prompt->status !== 'paid' => 'This M-Pesa payment has not come in yet.',
                $prompt->sale_id !== null => 'This M-Pesa payment was already used for another sale.',
                $prompt->amount !== $amountPaid => "The customer paid KSh {$prompt->amount}, but the total is now KSh {$amountPaid}. Put the same items back in the cart.",
                default => null,
            };
            if ($problem) {
                return back()->with('error', $problem)->withInput();
            }
            $mpesaCode = $prompt->receipt;
        } elseif ($byMpesa) {
            $mpesaCode = strtoupper(preg_replace('/\s+/', '', (string) $request->mpesa_code));
            if (! preg_match('/^(?=.*[A-Z])(?=.*\d)[A-Z0-9]{10}$/', $mpesaCode)) {
                return back()->with('error', 'Type the M-Pesa code from the message: 10 letters and numbers, like SLR4K7T2QX.')->withInput();
            }
            if (Sale::where('mpesa_receipt', $mpesaCode)->exists() || MpesaPayment::where('receipt', $mpesaCode)->exists()) {
                return back()->with('error', "M-Pesa code {$mpesaCode} was already used for another sale.")->withInput();
            }
        }

        $onCredit = $request->payment_method === 'credit';
        if ($onCredit && ! $request->credit_customer_id && blank($request->credit_customer_name) && ! $selectedCustomer) {
            return back()->with('error', 'Choose the customer who is taking this on credit.')->withInput();
        }
        $amountPaid = $onCredit ? 0 : $amountPaid;

        if (! $onCredit && $amountPaid < $totalInclusive) {
            return back()->with('error', 'Amount paid is less than total.')->withInput();
        }

        $change = $onCredit ? 0 : round($amountPaid - $totalInclusive, 2);

        DB::beginTransaction();
        try {
            $days = app(DailySheetService::class);
            $sheet = $days->current(auth()->id());

            $debtor = $onCredit && ! $request->credit_customer_id && filled($request->credit_customer_name)
                ? Customer::create(['customer_code' => Customer::generateCustomerCode(), 'name' => $request->credit_customer_name, 'created_by' => auth()->id()])->id
                : $request->credit_customer_id;

            $sale = Sale::create([
                'daily_sheet_id'  => $sheet?->id,
                'invoice_number'  => Sale::generateInvoiceNumber(),
                'user_id'         => auth()->id(),
                'customer_id'     => ($onCredit ? $debtor : null) ?? $selectedCustomer?->id,
                'payment_status'  => $onCredit ? 'pending' : 'paid',
                'subtotal'        => $subtotal,
                'tax_amount'      => $tax,
                'discount_amount' => $discountAmount,
                'total_amount'    => $totalInclusive,
                'amount_paid'     => $amountPaid,
                'change'          => $change,
                'payment_method'  => $request->payment_method,
                'mobile_number'   => $prompt?->phone,
                'payment_reference' => $prompt?->checkout_request_id,
                'mpesa_receipt'   => $mpesaCode,
                'notes'           => $request->notes,
            ]);

            // One payment, one sale, even if the button is pressed twice.
            if ($prompt && ! MpesaPayment::whereKey($prompt->id)->whereNull('sale_id')->update(['sale_id' => $sale->id])) {
                throw new \RuntimeException('M-Pesa payment was already used for another sale');
            }

            foreach ($cart as $item) {
                $itemSubtotal = round($item['unit_price'] / (1 + ($taxRate / 100)), 2);

                SaleItem::create([
                    'sale_id'     => $sale->id,
                    'product_id'  => $item['id'],
                    'quantity'    => $item['quantity'],
                    'unit_price'  => $itemSubtotal,
                    'subtotal'    => $itemSubtotal * $item['quantity'],
                    'total_price' => $item['subtotal'],
                ]);

                $product = Product::find($item['id']);
                DailySheetService::quietly(fn () => $product->updateStock(
                    -$item['quantity'],
                    'sale',
                    $sale->invoice_number,
                    'Sold via POS'
                ));
            }

            if ($onCredit) {
                CreditTransaction::create([
                    'customer_id' => $sale->customer_id,
                    'daily_sheet_id' => $sheet?->id,
                    'sale_id' => $sale->id,
                    'transaction_date' => $sheet?->sheet_date ?? now(),
                    'type' => CreditTransaction::TYPE_CREDIT,
                    'amount' => $totalInclusive,
                    'note' => $sale->invoice_number,
                    'recorded_by' => auth()->id(),
                ]);
            }

            if ($sheet) {
                $days->syncTill($sheet);
            }

            if ($selectedCustomer) {
                $selectedCustomer->total_spent += $totalInclusive;
                $selectedCustomer->total_visits += 1;
                $selectedCustomer->last_visit = now();
                $selectedCustomer->addLoyaltyPoints($totalInclusive);
                $selectedCustomer->updateTier();
                $selectedCustomer->save();
            }

            DB::commit();

            // Log activity
            $customerText = $selectedCustomer ? " for customer {$selectedCustomer->name}" : "";
            auth()->user()->logActivity(
                'create',
                'pos',
                "Processed sale #{$sale->invoice_number} worth KSh {$totalInclusive}{$customerText}"
            );

            session()->forget('pos_cart');
            session()->forget('pos_customer');

            return redirect()->route('pos.receipt', $sale)
                ->with('success', 'Sale completed successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Sale failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to process sale.')->withInput();
        }
    }

    public function receipt(Sale $sale)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $sale->load('items.product', 'user', 'customer');
        $breadcrumbs = [
            ['title' => 'Dashboard', 'url' => route('dashboard')],
            ['title' => 'POS', 'url' => route('pos.index')],
            ['title' => 'Receipt', 'url' => route('pos.receipt', $sale)],
        ];

        return view('pages.pos.receipt', compact('sale', 'breadcrumbs'));
    }

    public function search(Request $request)
    {
        $check = $this->checkRole(['admin', 'manager', 'cashier']);
        if ($check !== true) return $check;

        $query = $request->get('q', '');

        $products = Product::with('category')
            ->where('status', 'active')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('sku', 'like', "%{$query}%")
                  ->orWhere('barcode', 'like', "%{$query}%");
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'sku', 'price', 'stock_quantity']);

        return response()->json($products);
    }

    private function calculateCartTotal(array $cart): float
    {
        return round(array_sum(array_column($cart, 'subtotal')), 2);
    }

    /** What the cart costs now, after the chosen customer's discount. Prices include tax. */
    public static function totals(): array
    {
        $items = round(array_sum(array_column(session('pos_cart', []), 'subtotal')), 2);
        $discount = round($items * (session('pos_customer')?->getDiscountPercentage() ?? 0) / 100, 2);
        $total = round($items - $discount, 2);
        $subtotal = round($total / (1 + config('pos.tax_rate', 16) / 100), 2);

        return ['items' => $items, 'discount' => $discount, 'total' => $total, 'subtotal' => $subtotal, 'tax' => round($total - $subtotal, 2)];
    }
}
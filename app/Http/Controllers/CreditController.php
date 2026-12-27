<?php

namespace App\Http\Controllers;

use App\Models\CreditTransaction;
use App\Models\Customer;
use Illuminate\Http\Request;

class CreditController extends Controller
{
    /** Everyone who owes money, biggest debt first. */
    public function index(Request $request)
    {
        $this->allow(['admin', 'manager', 'cashier']);

        $credit = CreditTransaction::TYPE_CREDIT;
        $payment = CreditTransaction::TYPE_PAYMENT;

        $customers = Customer::query()
            ->whereHas('creditTransactions')
            ->withSum(['creditTransactions as credit_total' => fn ($q) => $q->where('type', $credit)], 'amount')
            ->withSum(['creditTransactions as paid_total' => fn ($q) => $q->where('type', $payment)], 'amount')
            ->withMax('creditTransactions as last_activity', 'transaction_date')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->get()
            ->map(function ($c) {
                $c->balance = round((float) $c->credit_total - (float) $c->paid_total, 2);

                return $c;
            })
            ->sortByDesc('balance')
            ->values();

        return view('pages.credit.index', [
            'customers' => $customers,
            'totalOwed' => $customers->where('balance', '>', 0)->sum('balance'),
        ]);
    }

    /** One customer's debt history. */
    public function show(Customer $customer)
    {
        $this->allow(['admin', 'manager', 'cashier']);

        $transactions = $customer->creditTransactions()->with(['recorder', 'sheet'])->orderByDesc('transaction_date')->orderByDesc('id')->get();

        return view('pages.credit.show', [
            'customer' => $customer,
            'transactions' => $transactions,
            'balance' => $customer->credit_balance,
        ]);
    }

    private function allow(array $roles): void
    {
        abort_unless(in_array(auth()->user()->role, $roles, true), 403, 'You do not have access to this page.');
    }
}

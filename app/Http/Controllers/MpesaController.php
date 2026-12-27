<?php

namespace App\Http\Controllers;

use App\Models\MpesaPayment;
use App\Services\MpesaException;
use App\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MpesaController extends Controller
{
    public function __construct(private MpesaService $mpesa) {}

    /** Sends a payment prompt for what is in the cart now. The amount is never taken from the browser. */
    public function initiate(Request $request): JsonResponse
    {
        $this->allowTillStaff();

        $phone = MpesaService::phone($request->input('phone'));
        $total = PosController::totals()['total'];

        $problem = match (true) {
            ! MpesaService::ready() => 'Automatic prompts are not set up. Ask the customer to pay the till and type the M-Pesa code.',
            ! $phone => 'Enter a Safaricom number like 0712 345 678.',
            $total <= 0 => 'The cart is empty.',
            default => null,
        };
        if ($problem) {
            return response()->json(['message' => $problem], 422);
        }

        try {
            $payment = $this->mpesa->prompt($phone, MpesaService::amountDue($total), auth()->id());
        } catch (MpesaException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return $this->state($payment);
    }

    /** The till asks this every few seconds while it waits. */
    public function query(MpesaPayment $payment): JsonResponse
    {
        $this->allowTillStaff();
        abort_unless($payment->user_id === auth()->id(), 404);

        try {
            return $this->state($this->mpesa->check($payment));
        } catch (MpesaException $e) {
            return $this->state($payment, $e->getMessage());
        }
    }

    /**
     * Safaricom's own message, for shops on a public address. Anyone could send one, so it is only
     * a hint: whether the money came in is always asked from Safaricom.
     */
    public function callback(Request $request): JsonResponse
    {
        $payment = MpesaPayment::where('checkout_request_id', (string) $request->input('Body.stkCallback.CheckoutRequestID'))->first();

        if ($payment && ! $payment->receipt) {
            try {
                $this->mpesa->check($payment);
            } catch (MpesaException $e) {
                Log::warning('M-Pesa payment could not be confirmed', ['payment' => $payment->id]);
            }

            $receipt = collect($request->input('Body.stkCallback.CallbackMetadata.Item', []))->firstWhere('Name', 'MpesaReceiptNumber')['Value'] ?? '';
            if ($payment->status === 'paid' && is_string($receipt) && preg_match('/^[A-Z0-9]{10}$/', $receipt)) {
                $payment->update(['receipt' => $receipt]);
            }
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Success']);
    }

    private function state(MpesaPayment $payment, ?string $notice = null): JsonResponse
    {
        return response()->json($payment->only('id', 'status', 'amount', 'phone') + ['message' => $notice ?? $payment->message]);
    }

    private function allowTillStaff(): void
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'manager', 'cashier']), 403);
    }
}

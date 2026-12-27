<?php

namespace App\Services;

use App\Models\MpesaPayment;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Safaricom Daraja: sends a payment prompt to the customer's phone and asks if it was paid.
 */
class MpesaService
{
    public const KEYS = ['consumer_key', 'consumer_secret', 'passkey'];

    public static function till(): ?string
    {
        return Setting::read('mpesa_till', config('mpesa.till'));
    }

    public static function isTest(): bool
    {
        return Setting::read('mpesa_mode', 'live') === 'sandbox';
    }

    /** Can prompts be sent, or do cashiers type the M-Pesa code? */
    public static function ready(): bool
    {
        foreach (['store_number', ...self::KEYS] as $name) {
            if (blank(Setting::read("mpesa_$name"))) {
                return false;
            }
        }

        return filled(self::till());
    }

    /** 0712 345 678, +254712345678 and 712345678 all become 254712345678. Null if it isn't a Kenyan mobile number. */
    public static function phone(?string $phone): ?string
    {
        return preg_match('/^(?:254|0)?([17]\d{8})$/', preg_replace('/[\s+()-]/', '', (string) $phone), $m) ? "254$m[1]" : null;
    }

    /** M-Pesa takes whole shillings only. */
    public static function amountDue(float $total): int
    {
        return (int) ceil(round($total, 2));
    }

    /** Asks the customer to pay. Sent once only: trying again by itself could charge the customer twice. */
    public function prompt(string $phone, int $amount, int $userId): MpesaPayment
    {
        $store = Setting::read('mpesa_store_number');

        $reply = $this->send('/mpesa/stkpush/v1/processrequest', [
            // Safaricom's test system only has a paybill, not a till.
            'TransactionType' => self::isTest() ? 'CustomerPayBillOnline' : 'CustomerBuyGoodsOnline',
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => self::isTest() ? $store : self::till(),
            'PhoneNumber' => $phone,
            'CallBackURL' => config('mpesa.callback_url'),
            'AccountReference' => 'Shop',
            'TransactionDesc' => 'Shop sale',
        ], 'Safaricom did not answer. The customer may still get the message, so check their phone before you try again.');

        if ((string) ($reply['ResponseCode'] ?? '') !== '0' || empty($reply['CheckoutRequestID'])) {
            Log::warning('M-Pesa prompt refused', ['reply' => $reply]);
            throw new MpesaException('Safaricom refused the request: '.($reply['errorMessage'] ?? $reply['ResponseDescription'] ?? 'no reason given').'.');
        }

        return MpesaPayment::create([
            'user_id' => $userId,
            'checkout_request_id' => $reply['CheckoutRequestID'],
            'phone' => $phone,
            'amount' => $amount,
            'is_test' => self::isTest(),
        ]);
    }

    /** Asks Safaricom whether a pending payment went through, and saves the answer. */
    public function check(MpesaPayment $payment): MpesaPayment
    {
        if ($payment->status !== 'pending' || $payment->checked_at?->gt(now()->subSeconds(3))) {
            return $payment;
        }

        $payment->update(['checked_at' => now()]);
        $reply = $this->send('/mpesa/stkpushquery/v1/query', ['CheckoutRequestID' => $payment->checkout_request_id]);
        $code = (string) ($reply['ResultCode'] ?? '');

        // No result, or 4999: the customer has not answered yet.
        if ($code === '' || $code === '4999') {
            return $payment;
        }

        $payment->update($code === '0' ? ['status' => 'paid', 'message' => null] : [
            'status' => 'failed',
            'message' => match ($code) {
                '1' => 'The customer does not have enough money in M-Pesa.',
                '1032' => 'The customer cancelled the payment.',
                '1037' => 'The customer did not answer in time, or their phone is off.',
                '2001' => 'The customer entered a wrong M-Pesa PIN.',
                default => 'Not paid: '.mb_substr($reply['ResultDesc'] ?? "code $code", 0, 200),
            },
        ]);

        return $payment;
    }

    /** Signs in to Safaricom with the saved keys. */
    public function token(): string
    {
        $key = Setting::read('mpesa_consumer_key');
        $secret = Setting::read('mpesa_consumer_secret');
        $name = 'mpesa-token-'.hash('sha256', $this->host()."|$key|$secret");

        if ($token = Cache::get($name)) {
            return decrypt($token);
        }

        try {
            $reply = Http::withBasicAuth((string) $key, (string) $secret)->connectTimeout(8)->timeout(20)
                ->get($this->host().'/oauth/v1/generate', ['grant_type' => 'client_credentials']);
        } catch (ConnectionException) {
            throw new MpesaException('Cannot reach Safaricom. Check the internet connection.');
        }

        if (! $reply->successful() || ! $reply->json('access_token')) {
            Log::warning('M-Pesa sign-in refused', ['status' => $reply->status()]);
            throw new MpesaException('Safaricom did not accept the keys. Check them under Settings, M-Pesa.');
        }

        Cache::put($name, encrypt($reply->json('access_token')), max(60, (int) $reply->json('expires_in', 3599) - 120));

        return $reply->json('access_token');
    }

    private function send(string $path, array $data, string $noAnswer = 'Cannot reach Safaricom. Check the internet connection.'): array
    {
        $token = $this->token();
        $store = Setting::read('mpesa_store_number');
        $time = now('Africa/Nairobi')->format('YmdHis');

        try {
            return Http::withToken($token)->acceptJson()->connectTimeout(8)->timeout(25)->post($this->host().$path, [
                'BusinessShortCode' => $store,
                'Password' => base64_encode($store.Setting::read('mpesa_passkey').$time),
                'Timestamp' => $time,
            ] + $data)->json() ?? [];
        } catch (ConnectionException) {
            throw new MpesaException($noAnswer);
        }
    }

    private function host(): string
    {
        return self::isTest() ? 'https://sandbox.safaricom.co.ke' : 'https://api.safaricom.co.ke';
    }
}

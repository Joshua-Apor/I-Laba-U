<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class TextBeeSmsService
{
    public function sendReadyForPickupNotification(string $phoneNumber, string $customerName, int $orderId, bool $hasOutstandingBalance): void
    {
        $apiKey = config('services.textbee.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException('The TextBee API key is not configured.');
        }

        $recipient = $this->normalizePhilippinePhoneNumber($phoneNumber);

        if ($recipient === null) {
            throw new InvalidArgumentException('The customer phone number is not a valid Philippine mobile number.');
        }

        $messageEnding = ', your I Laba U laundry order is ready for pickup.'.($hasOutstandingBalance ? ' Please pay the remaining balance before claiming it.' : ' Please visit the shop to claim it.');
        $customerNameLength = max(0, 120 - mb_strlen('Hi '.$messageEnding));
        $customerName = mb_substr(trim($customerName), 0, $customerNameLength);
        $message = "Hi {$customerName}{$messageEnding}";
        $payload = [
            'recipients' => [$recipient],
            'message' => $message,
        ];
        $deviceId = config('services.textbee.device_id');

        if (is_string($deviceId) && trim($deviceId) !== '') {
            $payload['deviceId'] = $deviceId;
        }

        $response = Http::connectTimeout(3)
            ->timeout(8)
            ->withHeaders(['x-api-key' => $apiKey])
            ->acceptJson()
            ->post(
                rtrim((string) config('services.textbee.base_url'), '/').'/gateway/send-sms',
                $payload,
            )
            ->throw();

        if (! $response->successful()) {
            throw new RuntimeException('TextBee did not accept the order-ready SMS request.');
        }
    }

    private function normalizePhilippinePhoneNumber(string $phoneNumber): ?string
    {
        $digits = preg_replace('/\D+/', '', $phoneNumber);

        if (! is_string($digits)) {
            return null;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '09')) {
            $digits = '63'.substr($digits, 1);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '63'.$digits;
        }

        if (strlen($digits) !== 12 || ! str_starts_with($digits, '639')) {
            return null;
        }

        return '+'.$digits;
    }
}

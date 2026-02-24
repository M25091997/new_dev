<?php

namespace App\Helpers;

use App\Models\Setting;
use Exception;
use Illuminate\Support\Facades\Log;

class WhatsAppHelper
{
    /**
     * Check if WhatsApp is enabled in admin settings.
     */
    public static function isEnabled(): bool
    {
        $enabled = Setting::where('variable', 'whatsapp_method')->value('value');
        return (int) $enabled === 1;
    }

    /**
     * Send OTP via WhatsApp Business API (template: bringmart_otp).
     * POST https://graph.facebook.com/v24.0/{phone_number_id}/messages
     *
     * @param string $to Phone number with country code (e.g. 916299618528)
     * @param string $otp OTP code (e.g. 676878)
     * @return bool
     */
    public static function sendOtpTemplate(string $to, string $otp): bool
    {
        if (!self::isEnabled()) {
            Log::warning('WhatsAppHelper: WhatsApp is disabled in settings');
            return false;
        }

        $token = Setting::where('variable', 'whatsapp_token')->value('value');
        $phoneNumberId = Setting::where('variable', 'whatsapp_phone_number_id')->value('value');

        if (empty($token) || empty($phoneNumberId)) {
            Log::warning('WhatsAppHelper: Missing whatsapp_token or whatsapp_phone_number_id');
            return false;
        }

        // Ensure phone has no spaces/pluses
        $to = preg_replace('/[\s\+]/', '', $to);

        $url = 'https://graph.facebook.com/v24.0/' . $phoneNumberId . '/messages';

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => 'bringmart_otp',
                'language' => ['code' => 'en'],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $otp],
                        ],
                    ],
                    [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => '0',
                        'parameters' => [
                            ['type' => 'text', 'text' => $otp],
                        ],
                    ],
                ],
            ],
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            Log::error('WhatsAppHelper CURL error: ' . $error);
            return false;
        }

        $decoded = json_decode($response, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            Log::info('WhatsAppHelper: OTP sent successfully', ['to' => $to]);
            return true;
        }

        Log::error('WhatsAppHelper API error', [
            'http_code' => $httpCode,
            'response' => $decoded ?? $response,
            'to' => $to,
        ]);
        return false;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class MengantarWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $secret = config('services.mengantar.webhook_secret');
        $environment = config('services.mengantar.webhook_environment');
        $tolerance = config('services.mengantar.webhook_tolerance', 300);

        // 1. Pemeriksaan konfigurasi
        if (empty($secret) || empty($environment)) {
            Log::error('Konfigurasi webhook Mengantar belum lengkap.');

            return response()->json([
                'success' => false,
                'message' => 'Webhook configuration unavailable.',
            ], 503);
        }

        // 2. Ambil header dan raw body
        $timestamp = (string) $request->header('x-timestamp', '');
        $signature = (string) $request->header('x-signature', '');
        $requestEnvironment = $request->header('x-environment');

        $rawBody = $request->getContent();

        // 3. Pemeriksaan format header
        if (
            !preg_match('/^[0-9]{13}$/', $timestamp) ||
            !preg_match('/^[a-f0-9]{64}$/', $signature)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook headers.',
            ], 401);
        }

        // 4. Hitung signature
        $expected = hash_hmac(
            'sha256',
            $timestamp . '.' . $rawBody,
            $secret
        );

        // 5. Verifikasi signature
        if (!hash_equals($expected, $signature)) {
            Log::warning('Signature webhook Mengantar tidak valid.');

            return response()->json([
                'success' => false,
                'message' => 'Invalid signature.',
            ], 401);
        }

        // 6. Pemeriksaan timestamp
        $nowMilliseconds = (int) round(microtime(true) * 1000);

        if (
            abs($nowMilliseconds - (int) $timestamp)
            > ($tolerance * 1000)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid timestamp.',
            ], 401);
        }

        // 7. Pemeriksaan environment
        $validEnvironment = match ($environment) {
            'sandbox' => $requestEnvironment === 'sandbox',
            'production' => $requestEnvironment === null,
            default => false,
        };

        if (!$validEnvironment) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid environment.',
            ], 403);
        }

        // 8. Decode JSON setelah signature valid
        $payload = json_decode($rawBody, true);

        if (
            json_last_error() !== JSON_ERROR_NONE ||
            !is_array($payload)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid JSON payload.',
            ], 400);
        }

        // 9. Validasi payload
        $validator = Validator::make($payload, [
            'cnote_no' => 'required|string',
            'order_id' => 'required|string',
            'courier' => 'required|string',
            'service_code' => 'present|nullable|string',
            'status_category' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid payload.',
                'errors' => $validator->errors(),
            ], 422);
        }

        // 10. Catat webhook yang sudah terverifikasi
        Log::info('Webhook Mengantar berhasil diverifikasi', [
            'environment' => $environment,
            'timestamp' => $timestamp,
            'cnote_no' => $payload['cnote_no'],
            'order_id' => $payload['order_id'],
            'courier' => $payload['courier'],
            'service_code' => $payload['service_code'],
            'status_category' => $payload['status_category'],
        ]);

        // TODO: Simpan event dan proses status pesanan.

        return response()->json([
            'success' => true,
            'message' => 'Webhook received successfully.',
        ], 200);
    }
}
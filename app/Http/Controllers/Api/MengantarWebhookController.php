<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MengantarWebhookController extends Controller
{
    // PENERIMA WEBHOOK MENGANTAR
    public function handle(Request $request)
    {
        // Pemeriksaan awal koneksi webhook
        Log::info('Webhook Mengantar masuk', [
            'header_names' => array_keys($request->headers->all()),
            'payload_keys' => array_keys($request->all()),
        ]);

        // Belum memproses data sebelum verifikasi signature tersedia
        return response()->json([
            'success' => false,
            'message' => 'Webhook belum diaktifkan.',
        ], 503);
    }
}

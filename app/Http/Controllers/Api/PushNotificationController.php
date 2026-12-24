<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Firebase\PushNotificationService;
use Illuminate\Http\Request;

class PushNotificationController extends Controller
{
    public function send(Request $request, PushNotificationService $service)
    {
        $validated = $request->validate([
            'fid' => 'required|string',
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:1000',
            'data' => 'nullable|array',
        ]);

        try {
            $result = $service->send(
                $validated['fid'],
                $validated['title'],
                $validated['body'],
                $validated['data'] ?? [],
                false
            );

            return response()->json([
                'success' => true,
                'message' => 'Notifikasi berhasil dikirim ke Firebase.',
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim notifikasi.',
            ], 500);
        }
    }
}
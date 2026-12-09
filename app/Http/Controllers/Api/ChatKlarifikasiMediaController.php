<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PesanChatKlarifikasiPacking;
use App\Services\Api\FileGatorService;
use App\Services\Meta\ChatAccessService;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ChatKlarifikasiMediaController extends Controller
{
    public function __construct(
        protected ChatAccessService $accessService
    ) {}

    // MENAMPILKAN MEDIA BERDASARKAN HAK AKSES PERCAKAPAN
    public function show(Request $request, int $pesanId, FileGatorService $fileGatorService)
    {
        $user = $request->user();
        abort_unless($user, 401);
        abort_unless($this->accessService->canUseChat($user), 403);

        $message = PesanChatKlarifikasiPacking::with('chat.pesanan')->findOrFail($pesanId);
        $chat = $message->chat;

        // VALIDASI HAK AKSES CHAT
        abort_unless($chat && $this->accessService->canAccessChat($user, $chat), 403);
        abort_if(empty($message->media_path), 404, 'Media tidak ditemukan.');

        // VALIDASI LOKASI PENYIMPANAN
        $path = $message->media_path;
        abort_unless(str_starts_with($path, 'CHAT_KLARIFIKASI_PACKING/'), 404);
        abort_if(str_contains($path, '..') || str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path), 400);

        try {
            $file = $fileGatorService->downloadFile($path);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuka media percakapan.',
            ], 502);
        }

        // HANYA IZINKAN FORMAT GAMBAR YANG DIDUKUNG
        $allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
        ];

        $imageInfo = @getimagesizefromstring($file['content']);
        $mime = $imageInfo['mime'] ?? null;

        abort_unless(in_array($mime, $allowedTypes, true), 415, 'Format media tidak didukung.');

        return response($file['content'], 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

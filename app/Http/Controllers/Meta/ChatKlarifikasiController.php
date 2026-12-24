<?php

namespace App\Http\Controllers\Meta;

use App\Http\Controllers\Controller;
use App\Services\Meta\ChatAccessService;
use Illuminate\Http\Request;

class ChatKlarifikasiController extends Controller
{
    public function __construct(
        protected ChatAccessService $accessService
    ) {}

    // HALAMAN UTAMA CHAT KLARIFIKASI META
    public function index(Request $request)
    {
        abort_unless($this->accessService->canUseChat($request->user()), 403);

        return response()
            ->view('meta.chat.index')
            ->header('Cache-Control', 'no-store, private');
    }
}

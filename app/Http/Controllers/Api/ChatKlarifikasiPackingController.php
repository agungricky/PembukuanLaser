<?php

namespace App\Http\Controllers\Api;

use App\Events\ChatKlarifikasiPesanDibaca;
use App\Events\ChatKlarifikasiInboxBerubah;
use App\Events\ChatKlarifikasiPesanDikirim;
use App\Events\ChatKlarifikasiMentionDiterima;
use App\Events\ChatKlarifikasiNotifikasiBaru;
use App\Events\ChatKlarifikasiTyping;
use App\Http\Controllers\Controller;
use App\Models\ChatKlarifikasiPacking;
use App\Models\PesanChatKlarifikasiPacking;
use App\Models\Pesanan;
use App\Models\PesananPerProduk;
use App\Models\User;
use App\Services\Api\FileGatorService;
use App\Services\Meta\ChatAccessService;
use App\Services\Meta\ChatReadService;
use App\Services\Meta\ChatMentionService;
use App\Models\ChatKlarifikasiMention;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Http\UploadedFile;
use Throwable;

class ChatKlarifikasiPackingController extends Controller
{
    public function __construct(
        protected ChatAccessService $accessService,
        protected ChatReadService $readService,
        protected ChatMentionService $mentionService
    ) {}

    /** Kotak masuk berdasarkan hak akses pengguna. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$this->accessService->canUseChat($user)) return $this->forbidden();

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['menunggu_jawaban', 'dibalas', 'selesai'])],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'belum_dibaca_saja' => ['nullable', 'boolean'],
        ]);
        $scope = fn ($query) => $this->accessService->scopeChats($query, $user);
        $unreadScope = fn ($query) => $this->readService->scopeUnreadMessages($query, $user);
        $query = ChatKlarifikasiPacking::query()
            ->with(['packing:id,name', 'cs:id,name'])
            ->withCount(['pesan as jumlah_belum_dibaca' => $unreadScope]);
        $scope($query);

        // Total unread tetap mencakup seluruh chat yang dapat diakses.
        $totalQuery = PesanChatKlarifikasiPacking::query()->whereHas('chat', $scope);
        $jumlahBelumDibacaTotal = $unreadScope($totalQuery)->count();
        if ($request->boolean('belum_dibaca_saja')) $query->whereHas('pesan', $unreadScope);
        if (!empty($validated['status'])) $query->where('status', $validated['status']);
        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('no_pesanan', 'like', "%{$search}%")
                    ->orWhere('topik', 'like', "%{$search}%");
            });
        }
        $result = $query->orderByRaw('COALESCE(pesan_terakhir_at, created_at) DESC')
            ->orderByDesc('id')->paginate((int) ($validated['per_page'] ?? 20));
        // Hitung mention pada halaman ini dalam satu query, tanpa N+1.
        $mentionCounts = ChatKlarifikasiMention::query()
            ->join('pesan_chat_klarifikasi_packings as mp', 'mp.id', '=', 'chat_klarifikasi_mentions.pesan_id')
            ->where('chat_klarifikasi_mentions.user_id', $user->id)
            ->whereNull('chat_klarifikasi_mentions.read_at')
            ->whereIn('mp.chat_id', $result->getCollection()->pluck('id'))
            ->groupBy('mp.chat_id')->selectRaw('mp.chat_id, COUNT(*) as total')->pluck('total', 'chat_id');
        $result->getCollection()->each(function ($chat) use ($mentionCounts) {
            $chat->setAttribute('jumlah_mention_belum_dibaca', (int) ($mentionCounts[$chat->id] ?? 0));
        });
        return response()->json([
            'success' => true, 'data' => $result,
            'jumlah_belum_dibaca_total' => (int) $jumlahBelumDibacaTotal,
            'jumlah_mention_belum_dibaca_total' => $this->mentionService->countUnread($user),
        ]);
    }

    /** Ringkasan chat untuk badge notifikasi DDK Mobile. */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$this->accessService->canUseChat($user)) return $this->forbidden();

        $scope = fn ($query) => $this->accessService->scopeChats($query, $user);
        $unreadScope = fn ($query) => $this->readService->scopeUnreadMessages($query, $user);

        // SELURUH CHAT YANG DAPAT DIAKSES
        $chatQuery = ChatKlarifikasiPacking::query();
        $scope($chatQuery);

        // TOTAL CHAT
        $totalChat = (clone $chatQuery)->count();
        $totalAktif = (clone $chatQuery)->where('status', '!=', 'selesai')->count();
        $totalSelesai = (clone $chatQuery)->where('status', 'selesai')->count();

        // TOTAL CHAT DENGAN PESAN BELUM DIBACA
        $totalChatUnread = (clone $chatQuery)->whereHas('pesan', $unreadScope)->count();

        // TOTAL PESAN BELUM DIBACA
        $messageQuery = PesanChatKlarifikasiPacking::query()->whereHas('chat', $scope);
        $totalUnread = $unreadScope($messageQuery)->count();

        // TOTAL MENTION BELUM DIBACA
        $totalMention = $this->mentionService->countUnread($user);

        return response()->json([
            'success' => true,
            'data' => [
                'jumlah_chat' => (int) $totalChat,
                'jumlah_chat_aktif' => (int) $totalAktif,
                'jumlah_chat_selesai' => (int) $totalSelesai,
                'jumlah_chat_belum_dibaca' => (int) $totalChatUnread,
                'jumlah_pesan_belum_dibaca' => (int) $totalUnread,
                'jumlah_mention_belum_dibaca' => (int) $totalMention,
            ],
        ])->header('Cache-Control', 'no-store, private');
    }

    /** Cari percakapan berdasarkan nomor pesanan tanpa membuat chat baru. */
    public function findByOrder(Request $request, string $noPesanan): JsonResponse
    {
        $user = $request->user();
        if (!$this->accessService->canUseChat($user)) return $this->forbidden();
        $order = Pesanan::query()->where('no_pesanan', $noPesanan)
            ->where('platform', 'meta')->first();
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Pesanan Meta tidak ditemukan.'], 404);
        }
        $chat = ChatKlarifikasiPacking::query()->where('no_pesanan', $noPesanan)
            ->with(['packing:id,name', 'cs:id,name'])->first();
        if ($chat) {
            if (!$this->accessService->canAccessChat($user, $chat)) return $this->forbidden();
            $chat->unsetRelation('pesanan');
        } elseif (!$this->accessService->canAccessOrder($user, $order)) {
            return $this->forbidden('Tidak mempunyai akses ke pesanan ini.');
        }
        // HTTP 200 ketika chat belum ada, untuk kompatibilitas Flutter.
        return response()->json(['success' => true, 'exists' => $chat !== null, 'data' => $chat]);
    }

    /** Pengguna berizin membuat satu percakapan per nomor pesanan. */
    public function store(Request $request, FileGatorService $fileGatorService): JsonResponse
    {
        $user = $request->user();
        if (!$this->accessService->canUseChat($user)) return $this->forbidden();

        $validated = $request->validate([
            'no_pesanan' => ['required', 'string', 'max:50'],
            'id_per_produk' => ['nullable', 'integer', 'min:1'],
            'topik' => ['sometimes', 'nullable', 'string', 'max:255'],
            'pesan' => ['nullable', 'string', 'max:10000'],
            'media' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'client_request_id' => ['sometimes', 'nullable', 'uuid'],
            'mentions' => ['sometimes', 'array', 'max:20'],
            'mentions.*' => ['required', 'integer', 'min:1'],
        ]);
        $noPesanan = trim($validated['no_pesanan']);
        $topik = trim($validated['topik'] ?? '') ?: 'Klarifikasi Pesanan';
        $isiPesan = trim((string) ($validated['pesan'] ?? ''));
        $idPerProduk = isset($validated['id_per_produk']) ? (int) $validated['id_per_produk'] : null;
        $uuid = $validated['client_request_id'] ?? null;
        $mentionIds = $this->normalizeMentionIds($validated['mentions'] ?? []);
        $media = $request->file('media');
        if ($noPesanan === '' || ($isiPesan === '' && ! $media instanceof UploadedFile)) {
            return response()->json(['success' => false, 'message' => 'Isi pesan atau media wajib diisi.'], 422);
        }

        try {
            $result = DB::transaction(function () use ($user, $noPesanan, $topik, $isiPesan, $idPerProduk, $uuid, $media, $fileGatorService, $mentionIds) {
                // Lock baris pesanan: request simultan untuk nomor yang sama diserialkan.
                $order = Pesanan::query()->where('no_pesanan', $noPesanan)
                    ->lockForUpdate()->first();
                if (! $order || $order->platform !== 'meta') return ['state' => 'order_not_found'];
                // Jika chat sudah ada, cukup buka kembali. Pesan pertama tidak dikirim ulang.
                $existing = ChatKlarifikasiPacking::query()
                    ->where('no_pesanan', $noPesanan)->lockForUpdate()->first();
                if ($existing) {
                    if (!$this->accessService->canAccessChat($user, $existing)) {
                        return ['state' => 'forbidden'];
                    }
                    // Retry POST yang sama: kembalikan pesan pertama yang sudah
                    // tersimpan. Jangan membuat maupun mengirim pesan kedua.
                    if ($uuid !== null && $existing->client_request_id === $uuid) {
                        $firstMessage = $existing->pesan()->orderBy('id')->first();
                        if ($firstMessage
                            && (int) $firstMessage->pengirim_user_id === (int) $user->id
                            && $this->matchesRetry($firstMessage, $isiPesan, $media, $mentionIds)) {
                            return [
                                'state' => 'retry',
                                'chat' => $existing,
                                'message' => $firstMessage,
                            ];
                        }
                        return ['state' => 'request_conflict'];
                    }
                    return ['state' => 'existing', 'chat' => $existing];
                }

                if (!$order->id_user) return ['state' => 'owner_missing'];
                $cs = User::query()->find($order->id_user);
                if (!$cs || $cs->role !== 'cs' || $cs->platform !== 'meta') {
                    return ['state' => 'owner_invalid'];
                }
                // Editor tetap wajib memilih produk yang ditugaskan ketika membuat chat baru.
                if ($this->accessService->isEditor($user) && $idPerProduk === null) {
                    return ['state' => 'product_invalid'];
                }
                if (!$this->accessService->canAccessOrder($user, $order, $idPerProduk)) {
                    return ['state' => 'forbidden'];
                }
                if ($idPerProduk !== null && ! PesananPerProduk::query()
                    ->where('id_per_produk', $idPerProduk)
                    ->where('no_pesanan', $noPesanan)->exists()) {
                    return ['state' => 'product_invalid'];
                }

                // Pertahankan kontrak UUID idempoten untuk Packing versi lama.
                if ($uuid !== null && $user->role === 'packing'
                    && ChatKlarifikasiPacking::query()
                        ->where('packing_user_id', $user->id)
                        ->where('client_request_id', $uuid)->exists()) {
                    return ['state' => 'request_conflict'];
                }

                $chat = new ChatKlarifikasiPacking();
                $chat->no_pesanan = $noPesanan;
                $chat->id_per_produk = $idPerProduk;
                $chat->packing_user_id = $user->role === 'packing' ? $user->id : null;
                $chat->cs_user_id = $cs->id;
                $chat->client_request_id = $uuid;
                $chat->topik = $topik;
                $chat->status = $user->role === 'cs' && (int) $cs->id === (int) $user->id
                    ? 'dibalas' : 'menunggu_jawaban';
                $chat->save();

                $message = $chat->pesan()->create([
                    'pengirim_user_id' => $user->id, 'pesan' => $isiPesan,
                ]);
                $this->mentionService->storeMentions($user, $message, $mentionIds);
                $this->storeChatMedia($message, $media, $fileGatorService);
                $chat->update(['pesan_terakhir_at' => $message->created_at]);
                return ['state' => 'created', 'chat' => $chat, 'message' => $message];
            });
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first(), 'errors' => $e->errors()], 422);
        } catch (HttpExceptionInterface $e) {
            if ($e->getStatusCode() === 403) return $this->forbidden();
            throw $e;
        } catch (Throwable $e) {
            Log::error('Gagal membuat chat klarifikasi Meta', ['exception' => $e]);
            return response()->json([
                'success' => false, 'message' => 'Gagal membuat percakapan.',
            ], 500);
        }

        $rejected = [
            'order_not_found' => [404, 'Pesanan Meta tidak ditemukan.'],
            'owner_missing' => [422, 'Pesanan belum memiliki CS pemilik.'],
            'owner_invalid' => [422, 'CS pemilik bukan akun CS Meta.'],
            'product_invalid' => [422, 'Produk tidak termasuk pesanan.'],
            'forbidden' => [403, 'Tidak mempunyai akses ke pesanan atau chat ini.'],
            'request_conflict' => [409, 'client_request_id sudah dipakai untuk pesan berbeda.'],
        ];
        if (isset($rejected[$result['state']])) {
            [$status, $message] = $rejected[$result['state']];
            return response()->json(['success' => false, 'message' => $message], $status);
        }

        if ($result['state'] === 'created') {
            $this->broadcastSafely($result['message']);
            $this->broadcastInboxSafely($result['chat']);
            $this->broadcastMentionSafely($result['message']);
            $this->broadcastNotificationSafely($result['message']);
        }
        $chat = $result['chat']->fresh(['packing:id,name', 'cs:id,name']);
        $firstMessage = $result['message'] ?? null;
        if ($firstMessage) $this->prepareMessage($firstMessage);
        return response()->json([
            'success' => true,
            'message' => $result['state'] === 'existing'
                ? 'Percakapan sudah tersedia.'
                : ($result['state'] === 'retry' ? 'Pesan pertama sudah tercatat.' : 'Chat klarifikasi berhasil dibuat.'),
            'data' => $chat,
            'pesan_pertama' => $firstMessage,
        ], $result['state'] === 'created' ? 201 : 200);
    }

    /**
     * Detail chat beserta maksimal 50 pesan terakhir.
     * Query before_id dapat digunakan untuk mengambil pesan yang lebih lama.
     */
    public function show(Request $request, int $chatId): JsonResponse
    {
        if (!$this->accessService->canUseChat($request->user())) return $this->forbidden();
        $chat = ChatKlarifikasiPacking::with(['packing:id,name', 'cs:id,name'])->find($chatId);

        if (! $chat) {
            return response()->json(['success' => false, 'message' => 'Chat tidak ditemukan.'], 404);
        }

        if (! $this->accessService->canAccessChat($request->user(), $chat)) {
            return $this->forbidden();
        }

        $validated = $request->validate([
            'before_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $chat->unsetRelation('pesanan');
        $messagesQuery = $chat->pesan()->with([
            'pengirim:id,name',
            'mentions:id,pesan_id,user_id',
            'mentions.user:id,name,role',
            'replyTo' => fn ($query) => $query
                ->where('chat_id', $chatId)
                ->select('id', 'chat_id', 'pengirim_user_id', 'pesan', 'media_name', 'media_mime'),
            'replyTo.pengirim:id,name',
        ]);

        if (isset($validated['before_id'])) {
            $messagesQuery->where('id', '<', (int) $validated['before_id']);
        }

        $items = $messagesQuery->reorder('id', 'desc')->limit(51)->get();
        $hasMore = $items->count() > 50;
        $messages = $items->take(50)->reverse()->values();

        return response()->json([
            'success' => true,
            'data' => [
                'chat' => $chat,
                'pesan' => $messages,
                'has_more' => $hasMore,
                'before_id_berikutnya' => $hasMore ? $messages->first()?->id : null,
            ],
        ]);
    }

    /**
     * Pengguna yang berhak mengakses percakapan dapat mengirim pesan.
     */
    public function send(Request $request, int $chatId, FileGatorService $fileGatorService): JsonResponse
    {
        if (!$this->accessService->canUseChat($request->user())) return $this->forbidden();
        $chat = ChatKlarifikasiPacking::find($chatId);

        if (! $chat) {
            return response()->json(['success' => false, 'message' => 'Chat tidak ditemukan.'], 404);
        }

        if (! $this->accessService->canAccessChat($request->user(), $chat)) {
            return $this->forbidden();
        }

        $validated = $request->validate([
            'pesan' => ['nullable', 'string', 'max:10000'],
            'media' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            // Opsional supaya Flutter versi lama tetap bisa mengirim pesan.
            'client_message_id' => ['sometimes', 'nullable', 'uuid'],
            'reply_to_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'mentions' => ['sometimes', 'array', 'max:20'],
            'mentions.*' => ['required', 'integer', 'min:1'],
        ]);

        $isiPesan = trim((string) ($validated['pesan'] ?? ''));
        $media = $request->file('media');
        if ($isiPesan === '' && ! $media instanceof UploadedFile) {
            return response()->json([
                'success' => false,
                'message' => 'Pesan tidak boleh kosong.',
            ], 422);
        }

        $userId = (int) $request->user()->id;
        $uuid = $validated['client_message_id'] ?? null;
        $mentionIds = $this->normalizeMentionIds($validated['mentions'] ?? []);
        $replyToId = isset($validated['reply_to_id']) ? (int) $validated['reply_to_id'] : null;
        try {
            // Lock satu baris chat menyerialkan request kirim dan tutup chat.
            // Unique index di DB menjadi lapisan keamanan tambahan.
            $result = DB::transaction(function () use ($chatId, $userId, $isiPesan, $uuid, $request, $media, $fileGatorService, $mentionIds, $replyToId) {
                $lockedChat = ChatKlarifikasiPacking::query()
                    ->whereKey($chatId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$this->accessService->canAccessChat($request->user(), $lockedChat)) {
                    return ['state' => 'forbidden'];
                }

                // VALIDASI PESAN YANG DIBALAS
                if ($replyToId !== null) {
                    $replyExists = PesanChatKlarifikasiPacking::query()
                        ->where('id', $replyToId)
                        ->where('chat_id', $lockedChat->id)
                        ->exists();

                    if (!$replyExists) {
                        throw ValidationException::withMessages([
                            'reply_to_id' => ['Pesan yang dibalas tidak tersedia dalam percakapan ini.'],
                        ]);
                    }
                }

                // Retry ID yang sama: kembalikan pesan sebelumnya, bukan buat pesan baru.
                // Dicek SEBELUM status selesai agar retry tetap aman jika chat sudah ditutup.
                if ($uuid !== null) {
                    $existing = PesanChatKlarifikasiPacking::query()
                        ->where('chat_id', $chatId)
                        ->where('pengirim_user_id', $userId)
                        ->where('client_message_id', $uuid)
                        ->first();

                    if ($existing) {
                        if (!$this->matchesRetry($existing, $isiPesan, $media, $mentionIds)
                            || (int) $existing->reply_to_id !== (int) $replyToId) {
                            return ['state' => 'conflict'];
                        }

                        return ['state' => 'duplicate', 'message' => $existing];
                    }
                }

                if ($lockedChat->status === 'selesai') {
                    return ['state' => 'closed'];
                }
                if ($request->user()->role === 'packing') {
                    if ($lockedChat->packing_user_id !== null
                        && (int) $lockedChat->packing_user_id !== $userId) {
                        return ['state' => 'forbidden'];
                    }
                    if ($lockedChat->packing_user_id === null) {
                        $lockedChat->packing_user_id = $userId;
                        $lockedChat->save();
                    }
                }

                // Assignment langsung tidak membutuhkan perubahan $fillable model.
                $message = $lockedChat->pesan()->make([
                    'pengirim_user_id' => $userId,
                    'pesan' => $isiPesan,
                ]);
                $message->client_message_id = $uuid;
                $message->reply_to_id = $replyToId;
                $message->save();
                $this->mentionService->storeMentions($request->user(), $message, $mentionIds);
                $this->storeChatMedia($message, $media, $fileGatorService);

                $lockedChat->update([
                    'status' => $this->accessService->resolveChatStatus($request->user(), $lockedChat),
                    'pesan_terakhir_at' => $message->created_at,
                ]);

                return ['state' => 'created', 'message' => $message];
            });
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first(), 'errors' => $e->errors()], 422);
        } catch (HttpExceptionInterface $e) {
            if ($e->getStatusCode() === 403) return $this->forbidden();
            throw $e;
        } catch (Throwable $e) {
            Log::error('Gagal mengirim pesan klarifikasi', [
                'chat_id' => $chatId,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan pesan.',
            ], 500);
        }

        if ($result['state'] === 'conflict') {
            return response()->json([
                'success' => false,
                'message' => 'client_message_id sudah digunakan untuk pesan berbeda.',
            ], 409);
        }

        if ($result['state'] === 'forbidden') {
            return $this->forbidden('Tidak mempunyai akses ke chat ini atau chat sudah ditangani Packing lain.');
        }
        if ($result['state'] === 'closed') {
            return response()->json([
                'success' => false,
                'message' => 'Chat sudah selesai dan tidak menerima pesan baru.',
            ], 409);
        }

        $message = $result['message'];

        // PESAN RETRY TIDAK DI-BROADCAST ULANG
        if ($result['state'] === 'created') {
            $this->broadcastSafely($message);
            $this->broadcastInboxSafely($message->chat);
            $this->broadcastMentionSafely($message);
            $this->broadcastNotificationSafely($message);
        }

        // Jangan sertakan relasi chat/pesanan internal pada payload pesan.
        $message->unsetRelation('chat');
        // Struktur respons lama dipertahankan untuk kompatibilitas Flutter.
        return response()->json([
            'success' => true,
            'message' => 'Pesan terkirim.',
            'data' => $this->prepareMessage($message),
        ], 201);
    }

    /**
     * Simpan gambar chat ke FileGator dan catat metadata pada pesan.
     */
    private function storeChatMedia(
        PesanChatKlarifikasiPacking $message,
        ?UploadedFile $media,
        FileGatorService $fileGatorService
    ): void {
        if (! $media instanceof UploadedFile) {
            return;
        }

        $folder = 'CHAT_KLARIFIKASI_PACKING';
        $fileGatorService->login();

        // Folder dibuat otomatis pada pengiriman media pertama. Jika sudah ada,
        // FileGator akan menolak createFolder dan upload tetap dilanjutkan.
        try {
            $fileGatorService->createFolder($folder);
        } catch (Throwable $e) {
            Log::debug('Folder media chat sudah tersedia atau tidak perlu dibuat.', [
                'folder' => $folder,
                'exception' => $e->getMessage(),
            ]);
        }

        $extension = match ($media->getMimeType()) {
            'image/jpeg' => 'jpg', 'image/png' => 'png',
            'image/webp' => 'webp', 'image/gif' => 'gif',
            default => throw new \RuntimeException('Format media tidak didukung.'),
        };
        $filename = sprintf(
            'chat_%d_%d_%s.%s',
            $message->chat_id,
            $message->pengirim_user_id,
            Str::uuid(),
            $extension
        );
        $path = $fileGatorService->upload($media, $filename, $folder);

        $message->forceFill([
            'media_path' => $path,
            'media_name' => Str::limit($media->getClientOriginalName(), 255, ''),
            'media_mime' => $media->getMimeType(),
            'media_size' => $media->getSize(),
        ])->save();
    }

    /** Tandai posisi baca individual; last_message_id harus berasal dari chat ini. */
    public function markRead(Request $request, int $chatId): JsonResponse
    {
        $user = $request->user();
        if (!$this->accessService->canUseChat($user)) return $this->forbidden();
        $chat = ChatKlarifikasiPacking::find($chatId);
        if (!$chat) {
            return response()->json(['success' => false, 'message' => 'Chat tidak ditemukan.'], 404);
        }
        if (!$this->accessService->canAccessChat($user, $chat)) return $this->forbidden();
        $validated = $request->validate(['last_message_id' => ['required', 'integer', 'min:1']]);
        $lastMessageId = (int) $validated['last_message_id'];
        try {
            $result = DB::transaction(function () use ($user, $chat, $lastMessageId) {
                $result = $this->readService->markRead($user, $chat, $lastMessageId);
                $freshChat = $chat->fresh();
                $result['jumlah_mention_ditandai'] = $this->mentionService->markRead($user, $freshChat, $result['last_message_id']);
                $result['jumlah_mention_belum_dibaca'] = $this->mentionService->countUnreadByChat($user, $freshChat);
                return $result;
            });
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => $e->validator->errors()->first(), 'errors' => $e->errors()], 422);
        } catch (HttpExceptionInterface $e) {
            if ($e->getStatusCode() === 403) return $this->forbidden();
            throw $e;
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui status baca chat', ['chat_id' => $chatId, 'exception' => $e]);
            return response()->json(['success' => false, 'message' => 'Gagal memperbarui status baca pesan.'], 500);
        }
        // Event baca lama hanya untuk peserta utama agar Flutter lama tidak salah menafsirkan read receipt.
        if ($result['jumlah_ditandai_legacy'] > 0) {
            try {
                event(new ChatKlarifikasiPesanDibaca(
                    $chatId, (int) $user->id, $result['last_message_id'], $result['jumlah_ditandai_legacy']
                ));
            } catch (Throwable $e) {
                Log::warning('Status baca tersimpan tetapi event Reverb gagal', ['chat_id' => $chatId, 'error' => $e->getMessage()]);
            }
        }
        // Refresh inbox juga saat Packing baru mengklaim antrean.
        $freshChat = $chat->fresh();
        if ($freshChat) $this->broadcastInboxSafely($freshChat);
        return response()->json([
            'success' => true,
            'message' => 'Status baca pesan diperbarui.',
            'data' => [
                'chat_id' => $chatId,
                'last_message_id' => $result['last_message_id'],
                'jumlah_ditandai' => $result['jumlah_ditandai'],
                'jumlah_belum_dibaca' => $result['jumlah_belum_dibaca'],
                'jumlah_mention_ditandai' => $result['jumlah_mention_ditandai'],
                'jumlah_mention_belum_dibaca' => $result['jumlah_mention_belum_dibaca'],
            ],
        ]);
    }

    /**
     * Hanya Packing pembuat chat dapat menutup klarifikasi.
     */
    public function finish(Request $request, int $chatId): JsonResponse
    {
        if (!$this->accessService->canUseChat($request->user())) return $this->forbidden();
        $chat = ChatKlarifikasiPacking::find($chatId);

        if (! $chat) {
            return response()->json(['success' => false, 'message' => 'Chat tidak ditemukan.'], 404);
        }

        if (!$this->accessService->canFinishChat($request->user(), $chat)) {
            return $this->forbidden('Hanya Packing pembuat chat yang dapat menyelesaikannya.');
        }

        // Kunci baris chat agar penutupan tidak balapan dengan send().
        try {
            $chat = DB::transaction(function () use ($chatId, $request) {
                $lockedChat = ChatKlarifikasiPacking::query()
                    ->whereKey($chatId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$this->accessService->canFinishChat($request->user(), $lockedChat)) {
                    return null;
                }

                if ($lockedChat->status !== 'selesai') {
                    $lockedChat->update(['status' => 'selesai']);
                }

                return $lockedChat->fresh();
            });
        } catch (Throwable $e) {
            Log::error('Gagal menyelesaikan chat klarifikasi', [
                'chat_id' => $chatId,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyelesaikan klarifikasi.',
            ], 500);
        }

        if ($chat === null) {
            return $this->forbidden('Hanya Packing pembuat chat yang dapat menyelesaikannya.');
        }

        $this->broadcastInboxSafely($chat);
        $chat->unsetRelation('pesanan');

        return response()->json([
            'success' => true,
            'message' => 'Klarifikasi selesai.',
            'data' => $chat,
        ]);
    }

    /** Autocomplete pengguna berizin pada percakapan. */
    public function mentionableUsers(Request $request, int $chatId): JsonResponse
    {
        $user = $request->user();
        if (!$this->accessService->canUseChat($user)) return $this->forbidden();
        $chat = ChatKlarifikasiPacking::find($chatId);
        if (!$chat) return response()->json(['success' => false, 'message' => 'Chat tidak ditemukan.'], 404);
        if (!$this->accessService->canAccessChat($user, $chat)) return $this->forbidden();
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        return response()->json([
            'success' => true,
            'data' => $this->mentionService->getMentionableUsers($user, $chat, $validated['search'] ?? null),
        ]);
    }

    private function normalizeMentionIds(array $ids): array
    {
        return collect($ids)->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();
    }

    // Muat ulang relasi dengan kolom terbatas, termasuk setelah broadcast.
    private function prepareMessage(PesanChatKlarifikasiPacking $message): PesanChatKlarifikasiPacking
    {
        $message->unsetRelation('chat');

        return $message->load([
            'pengirim:id,name',
            'mentions:id,pesan_id,user_id',
            'mentions.user:id,name,role',
            'replyTo' => fn ($query) => $query
                ->where('chat_id', $message->chat_id)
                ->select('id', 'chat_id', 'pengirim_user_id', 'pesan', 'media_name', 'media_mime'),
            'replyTo.pengirim:id,name',
        ]);
    }

    // Cegah retry UUID yang jelas berbeda tanpa mengubah kontrak API lama.
    private function matchesRetry(PesanChatKlarifikasiPacking $message, string $text, ?UploadedFile $media, array $mentionIds): bool
    {
        if ((string) $message->pesan !== $text) return false;
        if ($this->normalizeMentionIds($message->mentions()->pluck('user_id')->all()) !== $mentionIds) return false;
        if (!$media) return !$message->media_path;
        return (bool) $message->media_path
            && (int) $message->media_size === (int) $media->getSize()
            && $message->media_mime === $media->getMimeType();
    }

    private function forbidden(string $message = 'Tidak dapat mengakses chat ini.'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], 403);
    }

    /** Sinyal refresh inbox, tanpa isi pesan. Semua Packing META tetap menerima refresh antrean. */
    private function broadcastInboxSafely(ChatKlarifikasiPacking $chat): void
    {
        try {
            $chat->loadMissing('pesanan');
            if ($chat->pesanan?->platform !== 'meta') return;
            $recipients = $this->accessService->eligibleUsers()->get()
                ->filter(fn (User $user) => $this->accessService->isPacking($user)
                    || $this->accessService->canAccessChat($user, $chat))
                ->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
            if ($recipients) event(new ChatKlarifikasiInboxBerubah((int) $chat->id, $recipients));
        } catch (Throwable $e) {
            Log::warning('Chat tersimpan tetapi sinyal inbox Reverb gagal', [
                'chat_id' => $chat->id, 'error' => $e->getMessage(),
            ]);
        }
    }

    /** Pesan tetap tersimpan jika broadcaster sementara tidak tersedia. */
    private function broadcastSafely(PesanChatKlarifikasiPacking $message): void
    {
        try {
            event(new ChatKlarifikasiPesanDikirim($message));
        } catch (Throwable $e) {
            Log::warning('Pesan tersimpan tetapi event Reverb gagal', [
                'chat_id' => $message->chat_id,
                'pesan_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    // BROADCAST NOTIFIKASI KHUSUS PENGGUNA YANG DI-MENTION
    private function broadcastMentionSafely(PesanChatKlarifikasiPacking $message): void
    {
        try {
            $message->loadMissing(['chat.pesanan', 'pengirim']);
            $chat = $message->chat;
            if (!$chat) return;

            $mentions = $message->mentions()->with('user')->get();

            foreach ($mentions as $mention) {
                $user = $mention->user;

                // VALIDASI ULANG HAK AKSES PENERIMA
                if (!$user || !$this->accessService->canSubscribeChat($user, $chat)) {
                    continue;
                }

                try {
                    event(new ChatKlarifikasiMentionDiterima(
                        (int) $mention->id,
                        (int) $mention->user_id,
                        (int) $chat->id,
                        (int) $message->id,
                        $chat->no_pesanan,
                        (int) $message->pengirim_user_id,
                        $message->pengirim?->name ?? 'Pengguna',
                        $message->created_at->toIso8601String()
                    ));
                } catch (Throwable $e) {
                    Log::warning('Broadcast mention gagal', [
                        'mention_id' => $mention->id,
                        'user_id' => $mention->user_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } catch (Throwable $e) {
            Log::warning('Gagal memproses broadcast mention', [
                'pesan_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    // NOTIFIKASI PESAN BARU
    private function broadcastNotificationSafely(PesanChatKlarifikasiPacking $message): void
    {
        try {
            $message->loadMissing('chat.pesanan');
            $chat = $message->chat;
            if (!$chat) return;

            $recipients = $this->accessService->eligibleUsers()->get()
                ->filter(fn (User $user) =>
                    (int) $user->id !== (int) $message->pengirim_user_id
                    && $this->accessService->canSubscribeChat($user, $chat)
                )
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if ($recipients) {
                event(new ChatKlarifikasiNotifikasiBaru(
                    (int) $chat->id,
                    (int) $message->id,
                    $recipients
                ));
            }
        } catch (Throwable $e) {
            Log::warning('Broadcast notifikasi chat gagal', [
                'pesan_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    // INDIKATOR SEDANG MENGETIK
    public function typing(Request $request, int $chatId): JsonResponse
    {
        $user = $request->user();

        if (!$user || !$this->accessService->canUseChat($user)) {
            return $this->forbidden();
        }

        $chat = ChatKlarifikasiPacking::find($chatId);

        if (!$chat) {
            return response()->json([
                'success' => false,
                'message' => 'Chat tidak ditemukan.',
            ], 404);
        }

        if (!$this->accessService->canSubscribeChat($user, $chat)) {
            return $this->forbidden();
        }

        if ($chat->status === 'selesai') {
            return response()->json([
                'success' => false,
                'message' => 'Chat sudah selesai.',
            ], 409);
        }

        $validated = $request->validate([
            'typing' => ['required', 'boolean'],
        ]);

        try {
            event(new ChatKlarifikasiTyping(
                (int) $chat->id,
                (int) $user->id,
                $user->name,
                (bool) $validated['typing']
            ));
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Realtime tidak tersedia.',
            ], 503);
        }

        return response()->json(['success' => true]);
    }
}

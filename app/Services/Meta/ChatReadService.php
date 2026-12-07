<?php

namespace App\Services\Meta;

use App\Models\User;
use App\Models\ChatKlarifikasiPacking;
use App\Models\ChatKlarifikasiRead;
use App\Models\PesanChatKlarifikasiPacking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChatReadService
{
    public function __construct(protected ChatAccessService $accessService) {}

    // VALIDASI HAK AKSES CHAT
    private function authorizeChat(User $user, ChatKlarifikasiPacking $chat): void
    {
        abort_unless($this->accessService->canAccessChat($user, $chat), 403, 'Tidak dapat mengakses chat ini.');
    }

    // MENGAMBIL STATUS BACA PENGGUNA
    public function getReadState(User $user, ChatKlarifikasiPacking $chat): ?ChatKlarifikasiRead
    {
        $this->authorizeChat($user, $chat);
        return ChatKlarifikasiRead::query()->where('chat_id', $chat->id)
            ->where('user_id', $user->id)->first();
    }

    // ID PESAN TERAKHIR YANG DIBACA
    public function getLastReadMessageId(User $user, ChatKlarifikasiPacking $chat): int
    {
        return (int) ($this->getReadState($user, $chat)?->last_message_id ?? 0);
    }

    // QUERY UNREAD TERPUSAT UNTUK INBOX DAN DETAIL
    // Peserta utama tanpa cursor masih menggunakan status baca lama.
    // Antrean Packing yang belum diklaim juga mempertahankan fallback lama.
    public function scopeUnreadMessages(Builder $query, User $user): Builder
    {
        $table = 'pesan_chat_klarifikasi_packings';
        return $query->where("{$table}.pengirim_user_id", '<>', $user->id)
            ->whereRaw("
                CASE
                    WHEN EXISTS (
                        SELECT 1 FROM chat_klarifikasi_reads AS cr
                        WHERE cr.chat_id = {$table}.chat_id AND cr.user_id = ?
                        AND cr.last_message_id IS NOT NULL
                    ) THEN {$table}.id > (
                        SELECT cr.last_message_id FROM chat_klarifikasi_reads AS cr
                        WHERE cr.chat_id = {$table}.chat_id AND cr.user_id = ?
                    )
                    WHEN EXISTS (
                        SELECT 1 FROM chat_klarifikasi_packings AS ck
                        WHERE ck.id = {$table}.chat_id AND (
                            (? = 'cs' AND ck.cs_user_id = ?)
                            OR (? = 'packing' AND (ck.packing_user_id = ? OR ck.packing_user_id IS NULL))
                        )
                    ) THEN {$table}.dibaca_at IS NULL
                    ELSE 1
                END = 1
            ", [$user->id, $user->id, $user->role, $user->id, $user->role, $user->id]);
    }

    // QUERY PESAN BELUM DIBACA DALAM SATU CHAT
    private function unreadQuery(User $user, ChatKlarifikasiPacking $chat): Builder
    {
        return $this->scopeUnreadMessages(PesanChatKlarifikasiPacking::query()
            ->where('chat_id', $chat->id), $user);
    }

    // MENGHITUNG PESAN BELUM DIBACA
    public function countUnread(User $user, ChatKlarifikasiPacking $chat): int
    {
        $this->authorizeChat($user, $chat);
        return $this->unreadQuery($user, $chat)->count();
    }

    // RINGKASAN STATUS BACA INDIVIDUAL
    public function getSummary(User $user, ChatKlarifikasiPacking $chat): array
    {
        $state = $this->getReadState($user, $chat);
        return [
            'chat_id' => (int) $chat->id,
            'user_id' => (int) $user->id,
            'last_message_id' => (int) ($state?->last_message_id ?? 0),
            'read_at' => $state?->read_at?->toDateTimeString(),
            'jumlah_belum_dibaca' => $this->unreadQuery($user, $chat)->count(),
        ];
    }

    // LAWAN BICARA UTAMA UNTUK READ RECEIPT FLUTTER LAMA
    private function legacyCounterpartId(User $user, ChatKlarifikasiPacking $chat): ?int
    {
        if ($user->role === 'cs' && (int) $chat->cs_user_id === (int) $user->id) {
            return $chat->packing_user_id !== null ? (int) $chat->packing_user_id : null;
        }
        if ($user->role === 'packing' && (int) $chat->packing_user_id === (int) $user->id) {
            return (int) $chat->cs_user_id;
        }
        return null;
    }

    // MENANDAI POSISI BACA TANPA BERGERAK MUNDUR
    public function markRead(User $user, ChatKlarifikasiPacking $chat, int $lastMessageId): array
    {
        return DB::transaction(function () use ($user, $chat, $lastMessageId) {
            // Lock chat menyerialkan klaim antrean, pengiriman pesan, dan status baca.
            $lockedChat = ChatKlarifikasiPacking::query()->whereKey($chat->id)->lockForUpdate()->firstOrFail();
            $this->authorizeChat($user, $lockedChat);
            if (!PesanChatKlarifikasiPacking::query()->where('chat_id', $lockedChat->id)->whereKey($lastMessageId)->exists()) {
                throw ValidationException::withMessages(['last_message_id' => ['Pesan tidak ditemukan pada percakapan ini.']]);
            }
            // Pertahankan sistem klaim Packing lama.
            if ($user->role === 'packing' && $lockedChat->packing_user_id === null) {
                $lockedChat->packing_user_id = $user->id;
                $lockedChat->save();
            }
            $state = ChatKlarifikasiRead::query()->where('chat_id', $lockedChat->id)
                ->where('user_id', $user->id)->lockForUpdate()->first();
            $previousId = (int) ($state?->last_message_id ?? 0);
            $targetId = max($previousId, $lastMessageId);
            $jumlahDitandai = $this->unreadQuery($user, $lockedChat)->where('id', '<=', $targetId)->count();

            if (!$state) {
                $state = ChatKlarifikasiRead::create([
                    'chat_id' => $lockedChat->id, 'user_id' => $user->id,
                    'last_message_id' => $targetId, 'read_at' => now(),
                ]);
            } elseif ($targetId > $previousId) {
                $state->update(['last_message_id' => $targetId, 'read_at' => now()]);
            }

            // DIBACA_AT LAMA HANYA UNTUK PESAN ANTARA CS DAN PACKING PEMILIK.
            // Pesan pihak ketiga tidak boleh ditandai global oleh pembaca lain.
            $counterpartId = $this->legacyCounterpartId($user, $lockedChat);
            $jumlahLegacy = 0;
            if ($counterpartId !== null) {
                $jumlahLegacy = PesanChatKlarifikasiPacking::query()
                    ->where('chat_id', $lockedChat->id)->where('pengirim_user_id', $counterpartId)
                    ->where('id', '<=', $targetId)->whereNull('dibaca_at')->update(['dibaca_at' => now()]);
            }
            return [
                'chat_id' => (int) $lockedChat->id,
                'user_id' => (int) $user->id,
                'last_message_id' => $targetId,
                'jumlah_ditandai' => $jumlahDitandai,
                'jumlah_ditandai_legacy' => $jumlahLegacy,
                'jumlah_belum_dibaca' => $this->unreadQuery($user, $lockedChat)->count(),
                'read_at' => $state->read_at?->toDateTimeString(),
            ];
        });
    }
}

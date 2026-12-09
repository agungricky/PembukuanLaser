<?php

namespace App\Services\Meta;

use App\Models\User;
use App\Models\ChatKlarifikasiPacking;
use App\Models\ChatKlarifikasiMention;
use App\Models\PesanChatKlarifikasiPacking;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ChatMentionService
{
    public function __construct(
        protected ChatAccessService $accessService
    ) {}

    // DAFTAR PENGGUNA YANG DAPAT DI-MENTION
    public function getMentionableUsers(
        User $sender,
        ChatKlarifikasiPacking $chat,
        ?string $search = null
    ): Collection {
        abort_unless($this->accessService->canAccessChat($sender, $chat), 403);

        $query = $this->accessService->eligibleUsers()
            ->where('id', '<>', $sender->id);

        $search = trim((string) $search);

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        return $query->orderBy('name')
            ->get(['id', 'name', 'role', 'platform', 'aktif', 'leader', 'deleted_at'])
            ->filter(fn ($user) => $this->accessService->canSubscribeChat($user, $chat))
            ->map(fn ($user) => [
                'id' => (int) $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ])->values();
    }

    // VALIDASI USER ID YANG DI-MENTION
    public function validateMentions(
        User $sender,
        ChatKlarifikasiPacking $chat,
        array $userIds
    ): array {
        abort_unless($this->accessService->canAccessChat($sender, $chat), 403);

        $userIds = collect($userIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($userIds)) {
            return [];
        }

        if (count($userIds) > 20) {
            throw ValidationException::withMessages([
                'mentions' => ['Maksimal 20 pengguna dalam satu pesan.'],
            ]);
        }

        $allowedIds = $this->getMentionableUsers($sender, $chat)
            ->pluck('id')
            ->all();

        if (! empty(array_diff($userIds, $allowedIds))) {
            throw ValidationException::withMessages([
                'mentions' => ['Terdapat pengguna yang tidak dapat di-mention.'],
            ]);
        }

        return $userIds;
    }

    // SIMPAN MENTION PADA PESAN
    public function storeMentions(
        User $sender,
        PesanChatKlarifikasiPacking $message,
        array $userIds
    ): Collection {
        abort_unless((int) $message->pengirim_user_id === (int) $sender->id, 403);

        $chat = $message->chat()->firstOrFail();
        $userIds = $this->validateMentions($sender, $chat, $userIds);

        foreach ($userIds as $userId) {
            ChatKlarifikasiMention::firstOrCreate([
                'pesan_id' => $message->id,
                'user_id' => $userId,
            ]);
        }

        return $message->mentions()
            ->with('user:id,name,role')
            ->get();
    }

    // QUERY MENTION YANG MASIH DAPAT DIAKSES USER
    private function accessibleMentions(User $user)
    {
        return ChatKlarifikasiMention::query()
            ->where('user_id', $user->id)
            ->whereHas('pesan.chat', function ($query) use ($user) {
                $this->accessService->scopeChats($query, $user);
            });
    }

    // HITUNG TOTAL MENTION BELUM DIBACA
    public function countUnread(User $user): int
    {
        return $this->accessibleMentions($user)
            ->whereNull('read_at')
            ->count();
    }

    // HITUNG MENTION BELUM DIBACA DALAM SATU CHAT
    public function countUnreadByChat(
        User $user,
        ChatKlarifikasiPacking $chat
    ): int {
        abort_unless($this->accessService->canAccessChat($user, $chat), 403);

        return $this->accessibleMentions($user)
            ->whereNull('read_at')
            ->whereHas('pesan', fn ($query) => $query->where('chat_id', $chat->id))
            ->count();
    }

    // TANDAI MENTION SUDAH DIBACA SAMPAI PESAN TERAKHIR
    public function markRead(
        User $user,
        ChatKlarifikasiPacking $chat,
        int $lastMessageId
    ): int {
        abort_unless($this->accessService->canAccessChat($user, $chat), 403);

        if (! $chat->pesan()->whereKey($lastMessageId)->exists()) {
            throw ValidationException::withMessages([
                'last_message_id' => ['Pesan tidak ditemukan dalam percakapan ini.'],
            ]);
        }

        return $this->accessibleMentions($user)
            ->whereNull('read_at')
            ->whereHas('pesan', function ($query) use ($chat, $lastMessageId) {
                $query->where('chat_id', $chat->id)
                    ->where('id', '<=', $lastMessageId);
            })->update([
                'read_at' => now(),
            ]);
    }
}

<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ChatKlarifikasiMentionDiterima implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public int $mentionId,
        public int $userId,
        public int $chatId,
        public int $pesanId,
        public string $noPesanan,
        public int $pengirimId,
        public string $pengirimNama,
        public string $createdAt
    ) {}

    // PRIVATE CHANNEL PENGGUNA YANG DI-MENTION
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat-inbox-user.' . $this->userId),
        ];
    }

    // NAMA EVENT REVERB
    public function broadcastAs(): string
    {
        return 'chat.mention.baru';
    }

    // PAYLOAD NOTIFIKASI
    public function broadcastWith(): array
    {
        return [
            'mention_id' => $this->mentionId,
            'user_id' => $this->userId,
            'chat_id' => $this->chatId,
            'pesan_id' => $this->pesanId,
            'no_pesanan' => $this->noPesanan,
            'pengirim_user_id' => $this->pengirimId,
            'pengirim_nama' => $this->pengirimNama,
            'created_at' => $this->createdAt,
        ];
    }
}

<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class ChatKlarifikasiNotifikasiBaru implements ShouldBroadcastNow
{
    public function __construct(
        public int $chatId,
        public int $pesanId,
        public array $userIds
    ) {}

    public function broadcastOn(): array
    {
        return array_map(
            fn ($id) => new PrivateChannel('chat-inbox-user.' . $id),
            $this->userIds
        );
    }

    public function broadcastAs(): string
    {
        return 'chat.notifikasi.baru';
    }

    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->chatId,
            'pesan_id' => $this->pesanId,
        ];
    }
}
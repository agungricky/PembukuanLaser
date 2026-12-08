<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class ChatKlarifikasiTyping implements ShouldBroadcastNow
{
    public function __construct(
        public int $chatId,
        public int $userId,
        public string $nama,
        public bool $typing
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('packing-chat.' . $this->chatId);
    }

    public function broadcastAs(): string
    {
        return 'chat.typing';
    }

    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->chatId,
            'user_id' => $this->userId,
            'nama' => $this->nama,
            'typing' => $this->typing,
        ];
    }
}

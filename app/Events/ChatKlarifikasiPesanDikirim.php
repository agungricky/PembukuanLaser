<?php

namespace App\Events;

use App\Models\PesanChatKlarifikasiPacking;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatKlarifikasiPesanDikirim implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $data;

    public function __construct(PesanChatKlarifikasiPacking $pesan)
    {
        $pesan->loadMissing('pengirim');

        $this->data = [
            'id' => (int) $pesan->id,
            'chat_id' => (int) $pesan->chat_id,
            'pengirim_user_id' => (int) $pesan->pengirim_user_id,
            'pengirim_nama' => $pesan->pengirim?->name,
            'pesan' => $pesan->pesan,
            'media_url' => $pesan->media_url,
            'media_api_url' => $pesan->media_api_url,
            'media_web_url' => $pesan->media_web_url,
            'media_name' => $pesan->media_name,
            'media_mime' => $pesan->media_mime,
            'mentions' => $pesan->mentions()
                ->with('user:id,name,role')
                ->get(['id', 'pesan_id', 'user_id'])
                ->toArray(),
            'dibaca_at' => $pesan->dibaca_at?->toDateTimeString(),
            'created_at' => $pesan->created_at?->toDateTimeString(),
        ];
    }

    /**
     * Channel privat untuk satu percakapan.
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('packing-chat.' . $this->data['chat_id']);
    }

    /**
     * Nama event yang diterima Flutter dan Website.
     */
    public function broadcastAs(): string
    {
        return 'chat.pesan.baru';
    }

    /**
     * Data yang dikirim melalui WebSocket.
     */
    public function broadcastWith(): array
    {
        return $this->data;
    }
}

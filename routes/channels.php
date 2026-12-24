<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\ChatKlarifikasiPacking;
use App\Services\Meta\ChatAccessService;

// CHANNEL NOTIFIKASI USER
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// CHANNEL PERCAKAPAN CHAT
Broadcast::channel('packing-chat.{chatId}', function ($user, $chatId) {
    if (!ctype_digit((string) $chatId)) {
        return false;
    }

    $chat = ChatKlarifikasiPacking::with('pesanan')->find((int) $chatId);

    if (!$chat) {
        return false;
    }

    return app(ChatAccessService::class)->canSubscribeChat($user, $chat);
}, ['guards' => ['web', 'sanctum']]);

// CHANNEL NOTIFIKASI INBOX CHAT
Broadcast::channel('chat-inbox-user.{userId}', function ($user, $userId) {
    if ((int) $user->id !== (int) $userId) {
        return false;
    }

    return app(ChatAccessService::class)->canUseChat($user);
}, ['guards' => ['web', 'sanctum']]);

// CHANNEL STATUS ONLINE CHAT
Broadcast::channel('chat-presence', function ($user) {
    if (!app(ChatAccessService::class)->canUseChat($user)) {
        return false;
    }

    return [
        'id' => (int) $user->id,
        'name' => $user->name,
        'role' => $user->role,
    ];
}, ['guards' => ['web', 'sanctum']]);

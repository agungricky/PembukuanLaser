<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatKlarifikasiRead extends Model
{
    protected $table = 'chat_klarifikasi_reads';

    protected $fillable = [
        'chat_id',
        'user_id',
        'last_message_id',
        'read_at',
    ];

    protected $casts = [
        'chat_id' => 'integer',
        'user_id' => 'integer',
        'last_message_id' => 'integer',
        'read_at' => 'datetime',
    ];

    // RELASI PERCAKAPAN
    public function chat(): BelongsTo
    {
        return $this->belongsTo(ChatKlarifikasiPacking::class, 'chat_id');
    }

    // RELASI PENGGUNA
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    // RELASI PESAN TERAKHIR YANG DIBACA
    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(PesanChatKlarifikasiPacking::class, 'last_message_id');
    }
}

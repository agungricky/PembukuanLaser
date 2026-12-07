<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatKlarifikasiMention extends Model
{
    protected $table = 'chat_klarifikasi_mentions';

    protected $fillable = [
        'pesan_id',
        'user_id',
        'read_at',
    ];

    protected $casts = [
        'pesan_id' => 'integer',
        'user_id' => 'integer',
        'read_at' => 'datetime',
    ];

    // RELASI PESAN
    public function pesan(): BelongsTo
    {
        return $this->belongsTo(PesanChatKlarifikasiPacking::class, 'pesan_id');
    }

    // RELASI PENGGUNA YANG DI-MENTION
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    // STATUS MENTION SUDAH DIBACA
    public function getSudahDibacaAttribute(): bool
    {
        return $this->read_at !== null;
    }
}

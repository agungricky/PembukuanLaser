<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

class PesanChatKlarifikasiPacking extends Model
{
    protected $table = 'pesan_chat_klarifikasi_packings';

    protected $primaryKey = 'id';

    protected $fillable = [
        'chat_id',
        'pengirim_user_id',
        'pesan',
        'media_path',
        'media_name',
        'media_mime',
        'media_size',
        'dibaca_at',
        'reply_to_id',
    ];

    protected $casts = [
        'chat_id' => 'integer',
        'pengirim_user_id' => 'integer',
        'media_size' => 'integer',
        'dibaca_at' => 'datetime',
    ];

    protected $appends = [
        'media_url',
        'media_api_url',
        'media_web_url',
    ];

    // RELASI KE PERCAKAPAN UTAMA
    public function chat(): BelongsTo
    {
        return $this->belongsTo(ChatKlarifikasiPacking::class, 'chat_id', 'id');
    }

    // RELASI KE PENGIRIM PESAN
    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengirim_user_id', 'id');
    }

    // RELASI PENGGUNA YANG DI-MENTION
    public function mentions(): HasMany
    {
        return $this->hasMany(ChatKlarifikasiMention::class, 'pesan_id', 'id');
    }

    // STATUS PESAN SUDAH DIBACA
    public function getSudahDibacaAttribute(): bool
    {
        return $this->dibaca_at !== null;
    }

    // URL MEDIA UTAMA DAN KOMPATIBILITAS APK LAMA
    public function getMediaUrlAttribute(): ?string
    {
        if (!$this->media_path) return null;

        if (config('chat.legacy_media_enabled', false)) {
            return URL::signedRoute('file', [
                'path' => $this->media_path,
            ]);
        }

        return $this->media_api_url;
    }

    // URL MEDIA UNTUK DDK MOBILE
    public function getMediaApiUrlAttribute(): ?string
    {
        if (!$this->media_path || !$this->id) return null;

        return route('api.chat-klarifikasi-packing.media', [
            'pesanId' => $this->id,
        ]);
    }

    // URL MEDIA UNTUK WEBSITE
    public function getMediaWebUrlAttribute(): ?string
    {
        if (!$this->media_path || !$this->id) return null;

        return route('meta.chat.media', [
            'pesanId' => $this->id,
        ]);
    }

    // PESAN ASLI YANG DIBALAS
    public function replyTo()
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    // DAFTAR BALASAN TERHADAP PESAN
    public function replies()
    {
        return $this->hasMany(self::class, 'reply_to_id');
    }
}

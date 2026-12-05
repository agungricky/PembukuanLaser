<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
    ];

    protected $casts = [
        'chat_id' => 'integer',
        'pengirim_user_id' => 'integer',
        'media_size' => 'integer',
        'dibaca_at' => 'datetime',
    ];

    protected $appends = [
        'media_url',
    ];

    /**
     * Relasi ke percakapan utama.
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(
            ChatKlarifikasiPacking::class,
            'chat_id',
            'id'
        );
    }

    /**
     * Relasi ke pengguna yang mengirim pesan.
     */
    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'pengirim_user_id',
            'id'
        );
    }

    /**
     * Mengetahui apakah pesan sudah dibaca.
     */
    public function getSudahDibacaAttribute(): bool
    {
        return $this->dibaca_at !== null;
    }

    /**
     * URL sementara untuk membuka media dari FileGator.
     */
    public function getMediaUrlAttribute(): ?string
    {
        if (! $this->media_path) {
            return null;
        }

        return URL::signedRoute('file', [
            'path' => $this->media_path,
        ]);
    }
}

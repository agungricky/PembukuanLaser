<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanEditor extends Model
{
    protected $table = 'laporan_editor';
    protected $fillable = [
        'user_id',
        'terselesaikan',
        'tanggal',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'terselesaikan' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

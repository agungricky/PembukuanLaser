<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MetaAdsTopup extends Model
{
    use SoftDeletes;

    protected $table = 'meta_ads_topups';

    protected $fillable = [
        'tanggal',
        'nominal',
        'catatan',
        'bukti',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'nominal' => 'decimal:2',
    ];

    // Pengguna yang membuat top up
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by')
            ->withTrashed();
    }

    // Pengguna yang terakhir mengubah top up
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by')
            ->withTrashed();
    }
}

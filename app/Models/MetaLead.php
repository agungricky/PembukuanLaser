<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetaLead extends Model
{
    protected $table = 'meta_leads';

    protected $fillable = [
        'tanggal',
        'cs_id',
        'lead_cs',
        'lead_ads',
        'spend',
        'cs_input_at',
        'cs_input_by',
        'ads_input_at',
        'ads_input_by',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'lead_cs'      => 'integer',
        'lead_ads'     => 'integer',
        'spend'        => 'decimal:2',
        'cs_input_at'  => 'datetime',
        'ads_input_at' => 'datetime',
    ];

    // Customer Service
    public function cs()
    {
        return $this->belongsTo(User::class, 'cs_id')
            ->withTrashed();
    }

    // Pengguna yang mengisi Lead CS
    public function csInputBy()
    {
        return $this->belongsTo(User::class, 'cs_input_by')
            ->withTrashed();
    }

    // Pengguna yang mengisi Lead Ads dan Spend
    public function adsInputBy()
    {
        return $this->belongsTo(User::class, 'ads_input_by')
            ->withTrashed();
    }
}

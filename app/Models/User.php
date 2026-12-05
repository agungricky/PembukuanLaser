<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'leader',
        'platform',
        'aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function pesanan()
    {
        return $this->hasMany(
            Pesanan::class,
            'id_user',
            'id'
        );
    }

    public function pesananKirim()
    {
        return $this->hasMany(
            Pesanan::class,
            'id_user_kirim',
            'id'
        );
    }

    public function mutasi_stok()
    {
        return $this->hasMany(
            mutasi_stok::class,
            'user_id',
            'id'
        );
    }

    public function editorRequests()
    {
        return $this->hasMany(
            EditorRequest::class,
            'editor_imported_by',
            'id'
        );
    }

    public function resiImports()
    {
        return $this->hasMany(
            ResiImport::class,
            'user_id',
            'id'
        );
    }

    public function resiPrints()
    {
        return $this->hasMany(
            Pesanan::class,
            'resi_printed_by',
            'id'
        );
    }

    public function pencairans()
    {
        return $this->hasMany(Pencairan::class, 'user_id');
    }

    public function komplain()
    {
        return $this->hasMany(Komplain::class, 'user_id');
    }

    public function metaLeads()
    {
        return $this->hasMany(
            MetaLead::class,
            'cs_id',
            'id'
        );
    }

    public function metaLeadCSInputs()
    {
        return $this->hasMany(
            MetaLead::class,
            'cs_input_by',
            'id'
        );
    }

    public function metaLeadAdsInputs()
    {
        return $this->hasMany(
            MetaLead::class,
            'ads_input_by',
            'id'
        );
    }

    public function metaAdsTopups()
    {
        return $this->hasMany(
            MetaAdsTopup::class,
            'created_by',
            'id'
        );
    }

    public function metaAdsTopupUpdates()
    {
        return $this->hasMany(
            MetaAdsTopup::class,
            'updated_by',
            'id'
        );
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function scopeNonaktif($query)
    {
        return $query->where('aktif', false);
    }

    public function scopeCsMeta($query)
    {
        return $query->where('role', 'cs')
            ->where('platform', 'meta');
    }

    public function scopeAdvertiserMeta($query)
    {
        return $query->where('role', 'advertiser')
            ->where('platform', 'meta');
    }

    public function laporanEditor()
    {
        return $this->hasMany(LaporanEditor::class, 'user_id', 'id');
    }
}

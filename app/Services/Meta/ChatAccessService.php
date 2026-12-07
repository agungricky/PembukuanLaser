<?php

namespace App\Services\Meta;

use App\Models\User;
use App\Models\Pesanan;
use App\Models\PesananPerProduk;
use App\Models\ChatKlarifikasiPacking;
use Illuminate\Database\Eloquent\Builder;

class ChatAccessService
{
    // ROLE YANG DIIZINKAN MENGGUNAKAN CHAT META
    private const META_ROLES = ['packing', 'cs', 'editor', 'advertiser', 'pegawai'];

    // VALIDASI PENGGUNA AKTIF
    public function isActiveUser(?User $user): bool
    {
        return $user !== null && (bool) $user->aktif && $user->deleted_at === null;
    }

    // VALIDASI AKSES FITUR CHAT
    public function canUseChat(?User $user): bool
    {
        if (!$this->isActiveUser($user)) return false;
        if ($user->role === 'manager') return true;

        return $user->platform === 'meta'
            && in_array($user->role, self::META_ROLES, true);
    }

    // VALIDASI CS LEADER META
    public function isCSLeader(?User $user): bool
    {
        return $this->canUseChat($user)
            && $user->role === 'cs'
            && $user->platform === 'meta'
            && (bool) $user->leader;
    }

    // PENGGUNA YANG DAPAT MENGAKSES SELURUH CHAT META
    public function canAccessAllChats(?User $user): bool
    {
        if (!$this->canUseChat($user)) return false;
        if ($this->isCSLeader($user)) return true;

        return in_array($user->role, ['manager', 'advertiser', 'pegawai'], true);
    }

    // VALIDASI ROLE PACKING
    public function isPacking(?User $user): bool
    {
        return $this->canUseChat($user) && $user->role === 'packing';
    }

    // VALIDASI ROLE EDITOR
    public function isEditor(?User $user): bool
    {
        return $this->canUseChat($user) && $user->role === 'editor';
    }

    // VALIDASI PENUGASAN EDITOR
    public function editorOwnsOrder(User $user, string $noPesanan, ?int $idPerProduk = null): bool
    {
        if (!$this->isEditor($user)) return false;

        return PesananPerProduk::query()
            ->where('no_pesanan', $noPesanan)
            ->where('editor_id', $user->id)
            ->when($idPerProduk !== null, fn ($query) => $query->where('id_per_produk', $idPerProduk))
            ->exists();
    }

    // VALIDASI AKSES PESANAN
    public function canAccessOrder(?User $user, Pesanan $order, ?int $idPerProduk = null): bool
    {
        if (!$this->canUseChat($user) || $order->platform !== 'meta') return false;
        if ($this->canAccessAllChats($user)) return true;
        if ($this->isPacking($user)) return true;

        if ($user->role === 'cs') {
            return (int) $order->id_user === (int) $user->id;
        }

        if ($this->isEditor($user)) {
            return $this->editorOwnsOrder($user, $order->no_pesanan, $idPerProduk);
        }

        return false;
    }

    // VALIDASI AKSES PERCAKAPAN
    public function canAccessChat(?User $user, ChatKlarifikasiPacking $chat): bool
    {
        if (!$this->canUseChat($user)) return false;
        if ($chat->pesanan?->platform !== 'meta') return false;
        if ($this->canAccessAllChats($user)) return true;

        if ($this->isPacking($user)) {
            return $chat->packing_user_id === null
                || (int) $chat->packing_user_id === (int) $user->id;
        }

        if ($user->role === 'cs') {
            return (int) $chat->cs_user_id === (int) $user->id;
        }

        if ($this->isEditor($user)) {
            return $this->editorOwnsOrder($user, $chat->no_pesanan, $chat->id_per_produk);
        }

        return false;
    }

    // VALIDASI AKSES CHANNEL REALTIME
    public function canSubscribeChat(?User $user, ChatKlarifikasiPacking $chat): bool
    {
        if (!$this->canAccessChat($user, $chat)) return false;

        // PACKING HARUS MENJADI PEMILIK CHAT UNTUK SUBSCRIBE CHANNEL
        if ($this->isPacking($user)) {
            return $chat->packing_user_id !== null
                && (int) $chat->packing_user_id === (int) $user->id;
        }

        return true;
    }

    // FILTER INBOX BERDASARKAN HAK AKSES
    public function scopeChats(Builder $query, ?User $user): Builder
    {
        if (!$this->canUseChat($user)) {
            return $query->whereRaw('1 = 0');
        }

        $query->whereHas('pesanan', fn ($order) => $order->where('platform', 'meta'));

        if ($this->canAccessAllChats($user)) return $query;

        if ($this->isPacking($user)) {
            return $query->where(function ($q) use ($user) {
                $q->where('packing_user_id', $user->id)->orWhereNull('packing_user_id');
            });
        }

        if ($user->role === 'cs') {
            return $query->where('cs_user_id', $user->id);
        }

        if ($this->isEditor($user)) {
            return $query->where(function ($q) use ($user) {
                $q->where(function ($boundChat) use ($user) {
                    $boundChat->whereNotNull('id_per_produk')
                        ->whereHas('produkPesanan', function ($product) use ($user) {
                            $product->where('editor_id', $user->id);
                        });
                })->orWhere(function ($unboundChat) use ($user) {
                    $unboundChat->whereNull('id_per_produk')
                        ->whereHas('pesanan.produk', function ($product) use ($user) {
                            $product->where('editor_id', $user->id);
                        });
                });
            });
        }

        return $query->whereRaw('1 = 0');
    }

    // VALIDASI IZIN MENGIRIM PESAN
    public function canSendMessage(?User $user, ChatKlarifikasiPacking $chat): bool
    {
        return $this->canAccessChat($user, $chat) && $chat->status !== 'selesai';
    }

    // VALIDASI IZIN MENYELESAIKAN CHAT
    public function canFinishChat(?User $user, ChatKlarifikasiPacking $chat): bool
    {
        return $this->isPacking($user)
            && $this->canAccessChat($user, $chat)
            && $chat->packing_user_id !== null
            && (int) $chat->packing_user_id === (int) $user->id;
    }

    // PENENTUAN STATUS CHAT SETELAH PESAN DIKIRIM
    public function resolveChatStatus(User $user, ChatKlarifikasiPacking $chat): string
    {
        if ($chat->status === 'selesai') return 'selesai';
        if (!$this->canAccessChat($user, $chat)) return $chat->status;

        // PACKING DAN EDITOR MENGAJUKAN KLARIFIKASI
        if (in_array($user->role, ['packing', 'editor', 'pegawai'], true)) {
            return 'menunggu_jawaban';
        }

        // CS PEMILIK CHAT MEMBERIKAN JAWABAN
        if ($user->role === 'cs' && (int) $chat->cs_user_id === (int) $user->id) {
            return 'dibalas';
        }

        // MANAGER, ADVERTISER DAN CS LEADER LAIN TIDAK MENGUBAH STATUS
        return $chat->status;
    }

    // QUERY SELURUH PENGGUNA YANG DIIZINKAN MENGGUNAKAN CHAT
    public function eligibleUsers(): Builder
    {
        return User::query()
            ->where('aktif', true)
            ->whereNull('deleted_at')
            ->where(function ($query) {
                $query->where('role', 'manager')
                    ->orWhere(function ($meta) {
                        $meta->where('platform', 'meta')
                            ->whereIn('role', self::META_ROLES);
                    });
            });
    }
}

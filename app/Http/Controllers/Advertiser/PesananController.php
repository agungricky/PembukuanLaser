<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\ChatKlarifikasiPacking;
use App\Models\ChatKlarifikasiMention;
use App\Services\Meta\ChatAccessService;
use App\Services\Meta\ChatReadService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PesananController extends Controller
{
    private const STATUSES = ['proses', 'kirim', 'selesai', 'batal', 'affiliate', 'pengembalian', 'pengiriman_gagal'];

    private function authorizeAdvertiser(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && $user->aktif && $user->role === 'advertiser' && $user->platform === 'meta', 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdvertiser($request);
        $dataCS = User::where('role', 'cs')->where('platform', 'meta')->orderBy('name')->get(['id', 'name']);
        return view('meta.advertiser.pesanan', ['dataCS' => $dataCS, 'statuses' => self::STATUSES]);
    }

    public function data(Request $request, ChatAccessService $accessService, ChatReadService $readService)
    {
        $this->authorizeAdvertiser($request);
        $request->validate([
            'draw' => 'nullable|integer|min:0',
            'start' => 'nullable|integer|min:0',
            'length' => 'nullable|integer|min:1|max:100',
            'search.value' => 'nullable|string|max:150',
            'tanggal' => 'nullable|date_format:Y-m-d',
            'cs' => 'nullable|integer|min:1',
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);
        $user = $request->user();
        $query = Pesanan::query()->where('platform', 'meta')->where('tanggal', '>=', now()->subMonths(6)->startOfDay());
        $total = (clone $query)->count();
        $keyword = trim((string) $request->input('search.value', ''));
        $query->when($keyword !== '', function ($q) use ($keyword) {
            $q->where(function ($q) use ($keyword) {
                $q->where('no_pesanan', 'like', "%{$keyword}%")
                    ->orWhere('no_resi', 'like', "%{$keyword}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$keyword}%"))
                    ->orWhereHas('pesanan_per_produk', fn ($p) => $p->where('nama_produk', 'like', "%{$keyword}%"));
            });
        })->when($request->filled('tanggal'), fn ($q) => $q->whereDate('tanggal', $request->input('tanggal')))
            ->when($request->filled('cs'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('id', $request->input('cs'))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')));
        $filtered = (clone $query)->count();
        $rows = $query->with(['user', 'pesanan_per_produk.produk'])->orderByDesc('tanggal')->orderByDesc('no_pesanan')
            ->skip((int) $request->input('start', 0))->take((int) $request->input('length', 20))->get();

        // Ambil indikator chat hanya untuk pesanan pada halaman aktif.
        $chats = collect();
        $mentions = collect();
        if ($rows->isNotEmpty() && $accessService->canUseChat($user)) {
            $chatQuery = ChatKlarifikasiPacking::query()->whereIn('no_pesanan', $rows->pluck('no_pesanan'))
                ->withCount(['pesan as jumlah_belum_dibaca' => fn ($q) => $readService->scopeUnreadMessages($q, $user)]);
            $chats = $accessService->scopeChats($chatQuery, $user)->get()->keyBy('no_pesanan');
            if ($chats->isNotEmpty()) {
                $mentions = ChatKlarifikasiMention::query()
                    ->join('pesan_chat_klarifikasi_packings as mp', 'mp.id', '=', 'chat_klarifikasi_mentions.pesan_id')
                    ->where('chat_klarifikasi_mentions.user_id', $user->id)->whereNull('chat_klarifikasi_mentions.read_at')
                    ->whereIn('mp.chat_id', $chats->pluck('id'))->groupBy('mp.chat_id')
                    ->selectRaw('mp.chat_id, COUNT(*) as total')->pluck('total', 'mp.chat_id');
            }
        }
        // Allowlist JSON: jangan serialisasi model atau relasi secara utuh.
        $data = $rows->map(function ($row) use ($chats, $mentions) {
            $chat = $chats->get($row->no_pesanan);
            return [
                'no_pesanan' => $row->no_pesanan,
                'tanggal' => $row->tanggal ? \Carbon\Carbon::parse($row->tanggal)->format('Y-m-d') : null,
                'status' => $row->status,
                'total_harga' => $row->total_harga,
                'kurir' => $row->kurir,
                'no_resi' => $row->no_resi,
                'nama_cs' => $row->user?->name,
                'pesanan_per_produk' => $row->pesanan_per_produk->map(fn ($p) => [
                    'nama_produk' => $p->nama_produk ?? $p->produk?->nama_produk,
                    'variasi' => $p->variasi ?? $p->produk?->variasi,
                    'jumlah' => $p->jumlah ?? $p->qty ?? 0,
                ])->values(),
                'chat_id' => $chat?->id,
                'jumlah_belum_dibaca' => (int) ($chat?->jumlah_belum_dibaca ?? 0),
                'jumlah_mention_belum_dibaca' => $chat ? (int) $mentions->get($chat->id, 0) : 0,
            ];
        });
        return response()->json(['draw' => (int) $request->input('draw', 0), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data])->header('Cache-Control', 'private, no-store');
    }
}

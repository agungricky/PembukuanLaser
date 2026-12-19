<?php

namespace App\Services\Pesanan;

use App\Models\Pesanan;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Services\Meta\ChatAccessService;
use App\Models\ChatKlarifikasiPacking;
use Illuminate\Support\Facades\Auth;
use App\Services\Pesanan\PesananService as PesananAppService;
use Illuminate\Http\Request;



class PesananWebService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        protected PesananAppService $pesananAppService,

    ){}

    public function getPesanan($proses)
    {
        $pesanan = Pesanan::with([
            'user',
            'pesanan_per_produk.produk'
        ])
            ->where('platform', 'meta')
            ->where('tanggal', '>=', now()->subMonths(6)->startOfDay())
            ->when(!in_array($proses, ['all', 'ceking']), function ($query) use ($proses) {
                $query->where('status', $proses);
            })
            ->when($proses === 'ceking', function ($query) {
                $query->where('status_cek', 1);
            })
            ->addSelect('pesanan.*')
            ->addSelect([
                'chat_id' => DB::table('chat_klarifikasi_packings')
                    ->select('id')
                    ->whereColumn('no_pesanan', 'pesanan.no_pesanan')
                    ->limit(1)
            ])
            ->orderBy('tanggal', $proses === 'all' ? 'asc' : 'desc');

        $response = DataTables::eloquent($pesanan)
            ->addIndexColumn()
            ->filter(function ($query) use ($proses) {
                $keyword = request()->input('search.value');
                $tanggal = request()->input('tanggal');
                $cs = request()->input('cs');

                if (filled($keyword)) {
                    $query->where(function ($q) use ($keyword, $proses) {
                        $q->where('no_pesanan', 'like', "%{$keyword}%")
                            ->orWhere('no_resi', 'like', "%{$keyword}%")
                            ->when($proses !== 'proses', function ($q) use ($keyword) {
                                $q->orWhere('nama_pembeli', 'like', "%{$keyword}%");
                            });
                    });
                }

                if (filled($tanggal)) {
                    $query->whereDate('tanggal', $tanggal);
                }

                if (filled($cs)) {
                    $query->whereHas('user', function ($userQuery) use ($cs) {
                        $userQuery->where('id', $cs);
                    });
                }
            })
            ->editColumn('tanggal', function ($row) {
                return $row->tanggal
                    ? Carbon::parse($row->tanggal)->format('d/m/Y')
                    : '-';
            })
            ->addColumn('chat_id', function ($row) {
                return $row->chat_id;
            })
            ->rawColumns(['kurir'])
            ->make(true);
            // TAMBAHAN INFORMASI CHAT
            $result = $response->getData(true);
            $user = Auth::user();
            $access = app(ChatAccessService::class);

            foreach ($result['data'] as &$row) {
                $row['chat_id'] = null;
                $row['jumlah_belum_dibaca'] = 0;
                $row['jumlah_mention_belum_dibaca'] = 0;
            }
            unset($row);

            if (!$user || !$access->canUseChat($user)) {
                return response()->json($result);
            }

            $nomorPesanan = collect($result['data'])
                ->pluck('no_pesanan')
                ->unique()
                ->filter()
                ->values();

            $chats = ChatKlarifikasiPacking::query()
                ->whereIn('no_pesanan', $nomorPesanan)
                ->get()
                ->filter(fn ($chat) => $access->canAccessChat($user, $chat))
                ->keyBy('no_pesanan');

            $chatIds = $chats->pluck('id');

            // JUMLAH PESAN BELUM DIBACA
            $unread = DB::table('pesan_chat_klarifikasi_packings as p')
                ->leftJoin('chat_klarifikasi_reads as r', function ($join) use ($user) {
                    $join->on('r.chat_id', '=', 'p.chat_id')
                        ->where('r.user_id', $user->id);
                })
                ->whereIn('p.chat_id', $chatIds)
                ->where('p.pengirim_user_id', '!=', $user->id)
                ->whereRaw('p.id > COALESCE(r.last_message_id, 0)')
                ->groupBy('p.chat_id')
                ->selectRaw('p.chat_id, COUNT(*) as total')
                ->pluck('total', 'p.chat_id');

            // JUMLAH MENTION BELUM DIBACA
            $mentions = DB::table('chat_klarifikasi_mentions as m')
                ->join('pesan_chat_klarifikasi_packings as p', 'p.id', '=', 'm.pesan_id')
                ->whereIn('p.chat_id', $chatIds)
                ->where('m.user_id', $user->id)
                ->whereNull('m.read_at')
                ->groupBy('p.chat_id')
                ->selectRaw('p.chat_id, COUNT(*) as total')
                ->pluck('total', 'p.chat_id');

            // GABUNGKAN INFORMASI CHAT
            foreach ($result['data'] as &$row) {
                $chat = $chats->get($row['no_pesanan']);

                if (!$chat) continue;

                $row['chat_id'] = $chat->id;
                $row['jumlah_belum_dibaca'] = (int) ($unread[$chat->id] ?? 0);
                $row['jumlah_mention_belum_dibaca'] = (int) ($mentions[$chat->id] ?? 0);
            }
            unset($row);

            return response()->json($result);
    }

    public function urgent()
    {
        $pesanan = Pesanan::with([
            'user',
            'pesanan_per_produk.produk'
        ])
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->where('batas_kirim_at', '<=', now()->addDays(3)->endOfDay())
            ->orderByRaw('no_resi IS NULL DESC')
            ->orderBy('batas_kirim_at', 'asc');

        return DataTables::eloquent($pesanan)
            ->addIndexColumn()
            ->filter(function ($query) {
                $keyword = request()->input('search.value');
                $tanggal = request()->input('tanggal');

                if (filled($keyword)) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('no_pesanan', 'like', "%{$keyword}%")
                            ->orWhere('no_resi', 'like', "%{$keyword}%")
                            ->orWhereHas('user', function ($userQuery) use ($keyword) {
                                $userQuery->where('name', 'like', "%{$keyword}%");
                            });
                    });
                }

                if (filled($tanggal)) {
                    $query->whereDate('tanggal', $tanggal);
                }
            })
            ->editColumn('tanggal', function ($row) {
                return $row->tanggal ? Carbon::parse($row->tanggal)->format('d/m/Y') : '-';
            })
            ->rawColumns(['kurir'])
            ->make(true);
    }

    public function rincian($no_pesanan){
        $user = Auth::user();
        abort_unless(
            $user && $user->aktif
                && $user->platform === 'meta'
                && in_array($user->role, ['pegawai', 'advertiser'], true),
            403
        );

        $data = json_decode(json_encode(
            $this->pesananAppService->edit($no_pesanan)
        ));
        
        $alamat = $data->informasiPembeli->address->id_alamat_mengantar ? $data->informasiPembeli->address : null;
        $isAdvertiser = $user->role === 'advertiser';

        return [
            'data' => $data, 
            'alamat' => $alamat, 
            'isAdvertiser' => $isAdvertiser
        ];
    }

    public function prepengajuanResi($proses, $request){
        $query = Pesanan::query()
            ->with('user', 'pesanan_per_produk.editor', 'pesanan_per_produk.produk.kategori', 'bukti_pembayaran')
            ->where('platform', 'meta')
            ->where('status', 'proses')
            ->when($proses === 'pengajuan', function ($q) {
                $q->whereNull('no_resi')
                    ->where('pengajuan_resi_meta', false)
                    ->whereHas('pesanan_per_produk', function ($q) {
                        $q->whereNotNull('editor_id');
                    });
            })
            ->when($proses === 'proses', function ($q) {
                $q->whereNull('no_resi')
                    ->where('pengajuan_resi_meta', true);
            })
            ->when($proses === 'cetak', function ($q) {
                $q->whereNotNull('no_resi')
                    ->where('no_resi', '!=', '')
                    ->where('pengajuan_resi_meta', true)
                    ->whereNull('resi_printed_at');
            })
            ->when($proses === 'proses', function ($q) {
                $q->where('status', 'proses');
            })
            ->when($proses === 'riwayat', function ($q) {
                $q->whereNotNull('no_resi')
                    ->where('no_resi', '!=', '');
            })

            // FILTER CS
            ->when($request->filled('cs'), function ($q) use ($request) {
                $q->whereHas('user', function ($user) use ($request) {
                    $user->where('name', $request->cs);
                });
            })

            // FILTER TANGGAL
            ->when($request->filled('tanggal'), function ($q) use ($request) {
                $q->whereDate('tanggal', $request->tanggal);
            });

        return DataTables::eloquent($query)->make(true);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\PesananPerProduk;
use App\Models\ChatKlarifikasiPacking;
use App\Models\ChatKlarifikasiMention;
use App\Models\kategori;
use App\Models\LaporanEditor;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\EditorMeta\EditorMetaService;
use App\Services\EditorMeta\LeaderEditorService;
use App\Services\Meta\ChatAccessService;
use App\Services\Meta\ChatReadService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;

class EditorMetaController extends Controller
{
    public function __construct(
        protected EditorMetaService $editorMetaService,
        protected LeaderEditorService $leaderEditorService
    ) {}

    public function index(Request $request)
    {
        $request->validate([
            'kategori' => ['nullable', 'integer'],
        ]);

        $filterKategori = $request->filled('kategori') ? (int) $request->input('kategori') : null;
        $daftarKategori = kategori::query()
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori']);

        $kategoriValid = $filterKategori === null
            || $filterKategori === 0
            || $daftarKategori->contains('id', $filterKategori);
        abort_unless($kategoriValid, 404);
        $kategori = $this->editorMetaService->kategoriPekerjaan($filterKategori);

        return view('meta.editor.pekerjaan', compact(
            'kategori',
            'daftarKategori',
            'filterKategori'
        ));
    }

    public function pekerjaan($kategori)
    {
        $data = $this->editorMetaService->dataPekerjaan($kategori);
        return view('meta.editor.list_pekerjaan', $data);
    }

    public function sedangDiedit()
    {
        return view('meta.editor.sedang_diedit');
    }

    public function rincian(int $idPerproduk)
    {
        $canViewAllEditors = in_array(Auth::user()?->role, ['pegawai', 'manager', 'developer'], true);

        $perproduk = PesananPerProduk::query()
            ->with(['pesanan.user', 'editorRequests', 'reqfoto'])
            ->where('id_per_produk', $idPerproduk)
            ->when(! $canViewAllEditors, fn($query) => $query->where('editor_id', Auth::id()))
            ->firstOrFail();

        $perproduk->reqfoto->each(function ($foto) {
            if (filled($foto->foto)) {
                $foto->foto = URL::signedRoute('file', [
                    'path' => $foto->foto,
                ]);
            }
        });

        return view('meta.editor.rincian', compact('perproduk'));
    }

    public function selesaikanTugas(int $idPerproduk)
    {
        $perproduk = PesananPerProduk::query()
            ->whereKey($idPerproduk)
            ->where('editor_id', Auth::id())
            ->first();

        if (! $perproduk) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan atau bukan milik Anda.',
            ], 404);
        }

        if ($perproduk->pengerjaan_editor_at) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas ini sudah diselesaikan.',
            ], 409);
        }

        $selesaiAt = now();
        $updated = PesananPerProduk::query()
            ->whereKey($idPerproduk)
            ->where('editor_id', Auth::id())
            ->whereNull('pengerjaan_editor_at')
            ->update([
                'pengerjaan_editor_at' => $selesaiAt,
            ]);

        if ($updated === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas sudah diselesaikan oleh proses lain.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil diselesaikan.',
            'pengerjaan_editor_at' => $selesaiAt->toISOString(),
        ]);
    }

    public function dataSedangDiedit(Request $request, ChatAccessService $accessService, ChatReadService $readService)
    {
        $perproduk = PesananPerProduk::query()
            ->with(['pesanan.user', 'produk.kategori'])
            ->where('editor_id', Auth::id())
            ->whereNull('pengerjaan_editor_at')
            ->whereHas('pesanan', function ($query) {
                $query->where('platform', 'meta')
                    ->where('status', 'proses');
            })
            ->get();

        // Ambil seluruh chat yang berhak diakses dalam satu query, tanpa N+1.
        $user = $request->user();
        $chats = collect();
        $mentionCounts = collect();
        if ($perproduk->isNotEmpty() && $accessService->canUseChat($user)) {
            $query = ChatKlarifikasiPacking::query()
                ->whereIn('no_pesanan', $perproduk->pluck('no_pesanan')->unique()->values())
                ->withCount(['pesan as jumlah_belum_dibaca' => fn ($q) => $readService->scopeUnreadMessages($q, $user)]);
            $chats = $accessService->scopeChats($query, $user)->get()->keyBy('no_pesanan');
            if ($chats->isNotEmpty()) {
                $mentionCounts = ChatKlarifikasiMention::query()
                    ->join('pesan_chat_klarifikasi_packings as mp', 'mp.id', '=', 'chat_klarifikasi_mentions.pesan_id')
                    ->where('chat_klarifikasi_mentions.user_id', $user->id)
                    ->whereNull('chat_klarifikasi_mentions.read_at')
                    ->whereIn('mp.chat_id', $chats->pluck('id'))
                    ->groupBy('mp.chat_id')
                    ->selectRaw('mp.chat_id, COUNT(*) as total')
                    ->pluck('total', 'mp.chat_id');
            }
        }
        // Chat yang terikat produk hanya ditampilkan pada baris produk tersebut.
        $chatForRow = function ($row) use ($chats) {
            $chat = $chats->get($row->no_pesanan);
            if (!$chat) return null;
            if ($chat->id_per_produk !== null && (int) $chat->id_per_produk !== (int) $row->id_per_produk) return null;
            return $chat;
        };

        return DataTables::of($perproduk)
            ->addColumn('chat_id', fn ($row) => $chatForRow($row)?->id)
            ->addColumn('jumlah_belum_dibaca', fn ($row) => (int) ($chatForRow($row)?->jumlah_belum_dibaca ?? 0))
            ->addColumn('jumlah_mention_belum_dibaca', function ($row) use ($chatForRow, $mentionCounts) {
                $chat = $chatForRow($row);
                return $chat ? (int) $mentionCounts->get($chat->id, 0) : 0;
            })
            ->addColumn('chat_url', function ($row) use ($chatForRow) {
                return $chatForRow($row) ? route('meta.editor.rincian', ['idPerproduk' => $row->id_per_produk, 'chat' => 1]) : null;
            })
            ->addColumn('tanggal', function ($row) {
                return $row->pesanan?->tanggal?->format('Y-m-d');
            })
            ->addColumn('cs', function ($row) {
                return $row->pesanan?->user?->name ?? '-';
            })
            ->addColumn('kategori', function ($row) {
                return $row->produk?->kategori?->nama_kategori ?? 'Belum Punya Kategori';
            })
            ->addColumn('batas_kirim_at', function ($row) {
                return $row->pesanan?->batas_kirim_at?->format('Y-m-d');
            })
            ->skipPaging()
            ->make(true);
    }

    public function selesaiDiedit()
    {
        return view('meta.editor.selesai_diedit');
    }

    public function dataSelesaiDiedit()
    {
        $perproduk = $this->querySelesaiDiedit()->get();
        $tanggalSelesai = $perproduk
            ->groupBy(fn($row) => $row->pengerjaan_editor_at->toDateString())
            ->map(function ($items, $tanggal) {
                return [
                    'tanggal' => $tanggal,
                    'jumlah' => $items->count(),
                    'detail_url' => route('meta.editor.selesaiDiedit.detail', [
                        'tanggal' => $tanggal,
                    ]),
                ];
            })
            ->sortByDesc('tanggal')
            ->values();

        return DataTables::of($tanggalSelesai)
            ->skipPaging()
            ->make(true);
    }

    public function selesaiDieditDetail(string $tanggal)
    {
        $this->validateTanggalSelesai($tanggal);
        return view('meta.editor.detail_selesai_diedit', [
            'tanggal' => $tanggal,
        ]);
    }

    public function dataSelesaiDieditDetail(string $tanggal)
    {
        $this->validateTanggalSelesai($tanggal);
        $perproduk = $this->querySelesaiDiedit()
            ->whereDate('pengerjaan_editor_at', $tanggal)
            ->get();

        return DataTables::of($perproduk)
            ->addColumn('tanggal', function ($row) {
                return $row->pesanan?->tanggal?->format('Y-m-d');
            })
            ->addColumn('cs', function ($row) {
                return $row->pesanan?->user?->name ?? '-';
            })
            ->addColumn('kategori', function ($row) {
                return $row->produk?->kategori?->nama_kategori ?? 'Belum Punya Kategori';
            })
            ->addColumn('batas_kirim_at', function ($row) {
                return $row->pesanan?->batas_kirim_at?->format('Y-m-d');
            })
            ->skipPaging()
            ->make(true);
    }

    private function querySelesaiDiedit()
    {
        return PesananPerProduk::query()
            ->with(['pesanan.user', 'produk.kategori'])
            ->where('editor_id', Auth::id())
            ->whereNotNull('pengerjaan_editor_at')
            ->whereHas('pesanan', function ($query) {
                $query->where('platform', 'meta');
            });
    }

    private function validateTanggalSelesai(string $tanggal): void
    {
        try {
            $validTanggal = Carbon::createFromFormat('!Y-m-d', $tanggal)->format('Y-m-d') === $tanggal;
        } catch (\Throwable) {
            $validTanggal = false;
        }

        abort_unless($validTanggal, 404);
    }

    public function datapesanan(Request $request, $kategori)
    {
        return $this->editorMetaService->datapesanan($request, $kategori);
    }

    public function simpanPekerjaan(Request $request)
    {
        $request->validate([
            'id_per_produk' => 'required|array|min:1',
            'id_per_produk.*' => 'required|integer|distinct|exists:pesanan_per_produk,id_per_produk',
        ]);

        $jumlah = PesananPerProduk::whereIn('id_per_produk', $request->id_per_produk)
            ->whereNull('editor_id')
            ->update([
                'editor_id' => Auth::id()
            ]);

        return response()->json([
            'success' => $jumlah > 0,
            'message' => $jumlah > 0 ? "$jumlah perproduk berhasil diambil."
                : 'Pekerjaan sudah diambil atau tidak tersedia.',
            'jumlah' => $jumlah
        ]);
    }

    public function ringkasanLeader(Request $request)
    {
        $user = User::where('role', 'editor')->where('platform', 'meta')->get();
        $request->merge(['bulan' => $request->input('bulan', now()->format('Y-m'))]);
        $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
            'editor' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn($query) => $query
                    ->where('role', 'editor')
                    ->where('platform', 'meta')),
            ],
        ]);

        $ringkasan = $this->leaderEditorService->ringkasan($request);
        $laporan = LaporanEditor::whereDate('tanggal', today())->exists();

        return view('meta.editor.rekap_editor', compact('user', 'laporan', 'ringkasan'));
    }

    public function ringkasanLeaderJson(Request $request)
    {
        $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'editor' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn($query) => $query
                    ->where('role', 'editor')
                    ->where('platform', 'meta')),
            ],
        ]);

        $data = $this->leaderEditorService->ringkasan($request);
        return response()->json($data);
    }

    public function ringkasanLeaderDetailJson(Request $request)
    {
        $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'editor' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn($query) => $query
                    ->where('role', 'editor')
                    ->where('platform', 'meta')),
            ],
        ]);

        $perproduk = PesananPerProduk::query()
            ->with(['pesanan.user', 'produk.kategori'])
            ->where('editor_id', $request->integer('editor'))
            ->whereDate('pengerjaan_editor_at', $request->input('tanggal'))
            ->whereHas('pesanan', function ($query) {
                $query->where('platform', 'meta');
            })
            ->get();

        return DataTables::of($perproduk)
            ->addColumn('cs', fn($row) => $row->pesanan?->user?->name ?? '-')
            ->addColumn('kategori', fn($row) => $row->produk?->kategori?->nama_kategori ?? 'Belum Punya Kategori')
            ->addColumn('batas_kirim_at', fn($row) => $row->pesanan?->batas_kirim_at?->format('Y-m-d'))
            ->skipPaging()
            ->make(true);
    }

    public function createLaporan(Request $request)
    {
        $request->validate([
            'laporan' => ['required', 'array', 'min:1'],
            'laporan.*.id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(fn($query) => $query
                    ->where('role', 'editor')
                    ->where('platform', 'meta')),
            ],
            'laporan.*.total' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($request->laporan as $item) {
            LaporanEditor::updateOrCreate(
                [
                    'user_id' => $item['id'],
                    'tanggal' => today(),
                ],
                [
                    'terselesaikan' => $item['total'],
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Laporan Harian Berhasil diBuat Terimakasih'
        ]);
    }
}

@extends('meta.layout.index')
@section('content')
    <section class="page" id="orders">
        <div class="titleline">
            <div>
                <h2>Kelola Pesanan Meta</h2>
                <div class="sub">Pemeriksaan data, validasi, dan koordinasi dengan CS</div>
            </div><button class="btn secondary" onclick="resetFilters('orders')">↺ Reset Filter</button>
        </div>
        <div class="panel">
            <div class="filters"><input id="qOrders" placeholder="Cari nomor pesanan, pembeli, telepon, atau resi"
                    oninput="render()"><select id="sOrders" onchange="render()">
                    <option value="">Semua status</option>
                    <option value="perlu_verifikasi">Perlu Verifikasi</option>
                    <option value="revisi_cs">Revisi CS</option>
                    <option value="terverifikasi">Terverifikasi</option>
                    <option value="menunggu_packing">Menunggu Packing</option>
                    <option value="sudah_packing">Sudah Dipacking</option>
                    <option value="dikirim">Dikirim</option>
                </select><select id="csOrders" onchange="render()">
                    <option value="">Semua CS</option>
                    <option>ELSA</option>
                    <option>IZA</option>
                    <option>EVA</option>
                    <option>KAUNANG</option>
                </select></div>
            <div class="tablewrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Pembeli</th>
                            <th>CS</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                            <th>Resi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="allOrders"></tbody>
                </table>
            </div>
        </div>
    </section>
@endsection

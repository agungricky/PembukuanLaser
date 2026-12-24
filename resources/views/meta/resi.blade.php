@extends('meta.layout.index')
@section('content')
    <section class="page" id="resi">
        <div class="titleline">
            <div>
                <h2>Manajemen Resi</h2>
                <div class="sub">Tetapkan nomor resi untuk pesanan yang sudah diverifikasi</div>
            </div>
        </div>
        <div class="panel">
            <div class="filters"><input id="qResi" placeholder="Cari pesanan / resi / pembeli" oninput="render()"></div>
            <div class="tablewrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Pembeli</th>
                            <th>CS</th>
                            <th>Kurir</th>
                            <th>No. Resi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="resiRows"></tbody>
                </table>
            </div>
        </div>
        <div class="note" style="margin-top:14px">Pembuatan resi masih berupa <b>pencatatan nomor resi
                simulasi</b>, bukan penerbitan label dari layanan ekspedisi. Integrasi kurir akan ditentukan
            nanti.</div>
    </section>
@endsection

@extends('meta.layout.index')
@section('content')
    <section class="page" id="packing">
        <div class="titleline">
            <div>
                <h2>Monitoring Packing</h2>
                <div class="sub">Pantau antrean dan konfirmasi foto packing dari tim Packing Meta</div>
            </div>
        </div>
        <div class="metrics" id="packingMetrics"></div>
        <div class="panel" style="margin-top:17px">
            <div class="filters"><input id="qPacking" placeholder="Cari pembeli atau resi" oninput="render()"></div>
            <div class="tablewrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Pembeli</th>
                            <th>Resi</th>
                            <th>Status</th>
                            <th>Bukti Foto</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="packingRows"></tbody>
                </table>
            </div>
        </div>
    </section>
@endsection

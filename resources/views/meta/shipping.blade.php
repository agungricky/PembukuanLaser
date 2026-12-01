@extends('meta.layout.index')
@section('content')
    <section class="page" id="shipping">
        <div class="titleline">
            <div>
                <h2>Monitoring Pengiriman</h2>
                <div class="sub">Pisahkan sudah dipacking dari benar-benar diserahkan kepada kurir</div>
            </div>
        </div>
        <div class="panel">
            <div class="filters"><input id="qShipping" placeholder="Cari pembeli / resi" oninput="render()">
            </div>
            <div class="tablewrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Pembeli</th>
                            <th>Kurir</th>
                            <th>Resi</th>
                            <th>Status</th>
                            <th>Diserahkan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="shippingRows"></tbody>
                </table>
            </div>
        </div>
    </section>
@endsection

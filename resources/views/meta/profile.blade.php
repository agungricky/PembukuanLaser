@extends('meta.layout.index')
@section('content')
    <section class="page" id="profile">
        <div class="titleline">
            <div>
                <h2>Profil & Pengaturan</h2>
                <div class="sub">Identitas pengguna dan alat uji prototype</div>
            </div>
        </div>
        <div class="panels">
            <div class="panel">
                <h3>Informasi Akun</h3>
                <div class="detail">
                    <div class="item"><small>Nama</small><b>Admin Logistik</b></div>
                    <div class="item"><small>Role</small><b>ADMIN LOGISTIK</b></div>
                    <div class="item"><small>Perusahaan</small><b>Laser Custom Kediri</b></div>
                    <div class="item"><small>Sumber Data Produksi</small><b>Laravel PembukuanLaser
                            (rencana)</b></div>
                </div>
                <h3 style="margin-top:20px">Data Uji</h3>
                <p class="sub">Data demo dapat disimpan di browser ini. Ekspor/Impor JSON memudahkan
                    memindahkan percobaan tanpa menghubungkan server.</p>
                <div class="actions" style="justify-content:start"><button class="btn secondary" onclick="exportData()">⬇
                        Backup JSON</button><button class="btn secondary"
                        onclick="document.getElementById('importFile').click()">⬆ Impor
                        JSON</button><button class="btn danger" onclick="resetData()">Reset Data
                        Contoh</button><input type="file" id="importFile" accept="application/json" style="display:none"
                        onchange="importData(event)"></div>
            </div>
            <div class="panel">
                <h3>Catatan Implementasi</h3>
                <div class="flow">
                    <div class="flowline"><b>Database tunggal</b><small>Ambil pesanan Meta dari API
                            PembukuanLaser</small></div>
                    <div class="flowline"><b>Hak akses</b><small>Verifikasi oleh Admin Logistik, input
                            order
                            oleh CS/Leader CS</small></div>
                    <div class="flowline"><b>Master produk</b><small>Harga jual ditentukan dari pembayaran,
                            HPP dari master produk</small></div>
                    <div class="flowline"><b>Audit</b><small>Catat pengguna, waktu, dan perubahan
                            status</small></div>
                </div>
            </div>
        </div>
    </section>
@endsection

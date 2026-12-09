<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $transaction->transaction_code }}</title>

    <style>
        /* Lebar kertas thermal: 58mm (area cetak ±48mm) atau 80mm (area cetak ±72mm).
           Nilai diatur lewat atribut data-paper di <html> oleh script di bawah. */
        :root { --paper: 58mm; --pad: 5mm; --font: 8pt; --font-title: 10pt; }
        html[data-paper="80"] { --paper: 80mm; --pad: 4mm; --font: 9pt; --font-title: 11pt; }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #e9ecef;
            font-family: "Consolas", "Courier New", monospace;
            color: #000;
        }

        /* ===== Toolbar (hanya di layar) ===== */
        .toolbar {
            position: sticky; top: 0; z-index: 10;
            display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: center;
            padding: 10px 16px; background: #fff; border-bottom: 1px solid #dee2e6;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 14px;
        }
        .toolbar a, .toolbar button {
            border: 1px solid #ced4da; background: #fff; color: #212529; text-decoration: none;
            padding: 6px 14px; border-radius: 4px; font-size: 14px; cursor: pointer;
        }
        .toolbar button.primary { background: #28a745; border-color: #28a745; color: #fff; }
        .toolbar .paper-btn.active { background: #343a40; border-color: #343a40; color: #fff; }

        /* ===== Kertas struk ===== */
        .struk {
            width: var(--paper);
            margin: 20px auto;
            padding: 4mm var(--pad);
            background: #fff;
            box-shadow: 0 1px 6px rgba(0,0,0,.2);
            font-size: var(--font);
            line-height: 1.35;
        }
        .struk .title { font-size: var(--font-title); font-weight: bold; }
        .struk p { margin: 0; }
        .center { text-align: center; }
        .right  { text-align: right; }
        .line   { border-top: 1px dashed #000; margin: 2mm 0; }
        .row    { display: flex; justify-content: space-between; gap: 2mm; }
        .row > :last-child { text-align: right; white-space: nowrap; }
        .item-name { word-break: break-word; }
        .bold { font-weight: bold; }

        /* ===== Mode cetak ===== */
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .struk { margin: 0; box-shadow: none; }
        }
    </style>
    <!-- @page diisi dinamis oleh script: lebar = kertas, tinggi = panjang isi struk -->
    <style id="page-size"></style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('transactions.show', $transaction->id) }}">&larr; Kembali</a>
        <span>Kertas:</span>
        <button type="button" class="paper-btn" data-paper="58">58 mm</button>
        <button type="button" class="paper-btn" data-paper="80">80 mm</button>
        <button type="button" class="primary" onclick="printStruk()">Cetak</button>
    </div>

    <div class="struk" id="struk">
        <div class="center">
            <p class="title">D3 DIGITAL ACCOUNTING</p>
            <p>Jl. Telekomunikasi No. 1, Terusan Buah Batu,</p>
            <p>Dayeuhkolot, Kab. Bandung, Jawa Barat 40257</p>
            <p>Telp: 0823-1599-4380</p>
        </div>

        <div class="line"></div>
        <div class="row"><span>{{ $transaction->created_at->format('d-m-Y H:i') }}</span><span>{{ strtoupper($transaction->nama_kasir) }}</span></div>
        <div class="row"><span>No</span><span>{{ $transaction->transaction_code }}</span></div>
        <div class="row"><span>Customer</span><span>{{ $transaction->nama_customer }}</span></div>
        <div class="row"><span>Pembayaran</span><span>{{ $transaction->metode_bayar }}</span></div>
        <div class="line"></div>

        @foreach ($transaction->transaction_details as $transaction_detail)
            <p class="item-name">{{ $transaction_detail->nama_produk }}</p>
            <div class="row">
                <span>{{ $transaction_detail->qty }} x {{ number_format($transaction_detail->base_price, 0, ',', '.') }}</span>
                <span>{{ rupiah($transaction_detail->qty * $transaction_detail->base_price) }}</span>
            </div>
        @endforeach

        <div class="line"></div>
        <div class="row bold"><span>Total</span><span>{{ rupiah($transaction->total_price) }}</span></div>
        <div class="row"><span>Bayar</span><span>{{ rupiah($transaction->accept) }}</span></div>
        <div class="row"><span>Kembali</span><span>{{ rupiah($transaction->return) }}</span></div>
        <div class="line"></div>

        <p class="center">-- TERIMA KASIH --</p>
    </div>

    <script>
        // Ukuran kertas: dari ?paper=58|80, lalu pilihan terakhir (disimpan di browser), default 58mm
        var PAPER_KEY = 'struk_paper';

        function getSavedPaper() {
            try { return localStorage.getItem(PAPER_KEY); } catch (e) { return null; }
        }

        function setPaper(paper) {
            paper = (paper === '80') ? '80' : '58';
            document.documentElement.setAttribute('data-paper', paper);
            try { localStorage.setItem(PAPER_KEY, paper); } catch (e) {}
            document.querySelectorAll('.paper-btn').forEach(function (b) {
                b.classList.toggle('active', b.getAttribute('data-paper') === paper);
            });
            updatePageSize();
        }

        // Set @page: lebar sesuai kertas, tinggi = panjang struk, supaya tidak tercetak di A4 / terpotong
        function updatePageSize() {
            var paper = document.documentElement.getAttribute('data-paper') || '58';
            var heightPx = document.getElementById('struk').getBoundingClientRect().height;
            var heightMm = Math.ceil(heightPx * 25.4 / 96) + 2;
            document.getElementById('page-size').textContent =
                '@page { size: ' + paper + 'mm ' + heightMm + 'mm; margin: 0; }';
        }

        function printStruk() {
            updatePageSize();
            window.print();
        }

        document.querySelectorAll('.paper-btn').forEach(function (b) {
            b.addEventListener('click', function () { setPaper(b.getAttribute('data-paper')); });
        });

        var params = new URLSearchParams(window.location.search);
        setPaper(params.get('paper') || getSavedPaper() || '58');

        // ?print=1 -> langsung buka dialog cetak (dipakai tombol "Cetak" di halaman detail transaksi)
        if (params.get('print') === '1') {
            window.addEventListener('load', printStruk);
        }
    </script>
</body>
</html>

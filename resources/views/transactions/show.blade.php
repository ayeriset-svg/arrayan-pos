@extends('layouts.master')

@section('title', 'List Penjualan')

@section('content')
<!--Content right-->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0">
    <h5 class="mb-0" ><strong>List Penjualan</strong></h5>
    <span class="text-secondary">Transaksi <i class="fa fa-angle-right"></i> Riwayat Penjualan <i class="fa fa-angle-right"></i> List Penjualan</span>
    
    <div class="row mt-3">
        <div class="col-sm-12">
                
                
                <div class="container-fluid">
    
                    <div class="card">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">
                                {{ __('List Produk') }}
                                <a href="{{ route('transactions.index') }}" class="btn btn-dark float-right">
                                    <span class="text">{{ __('Kembali') }}</span>
                                </a>
                                <a href="{{ route('pos.index') }}" class="btn btn-primary float-right mr-3">
                                    <i class="fas fa-plus mr-2"></i><span class="text">{{ __('Transaksi Baru') }}</span>
                                </a>
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="card-responsive">
                                <table class="table mt-3 table-striped" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Produk</th>
                                            <th>Quantity</th>
                                            <th class="text-right" style="text-align: right;">Harga Satuan</th>
                                            <th class="text-right" style="text-align: right;">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($transaction->transaction_details as $product)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $product->nama_produk }}</td>
                                                <td>{{ $product->qty }}</td>
                                                <td class="text-right" style="text-align: right;">{{ rupiah($product->base_price) }}</td>
                                                <td class="text-right" style="text-align: right;">{{ rupiah($product->base_total) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6">Order product not found!</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer text-right">
                            <h3>Total : {{ rupiah($transaction->total_price) }}</h3>
                            <a href="{{ route('transactions.print_struck', $transaction->id) }}" class="btn btn-info">Lihat Struk</a>
                            <button class="btn btn-success" onclick="notaKecil('{{ route('transactions.print_struck', ['transaction' => $transaction->id, 'print' => 1]) }}')">Cetak</button>
                        </div>
                    </div>
                </div>
                
            </div>
            <!--/Datatable-->

        </div>

        <script>
            // Cetak nota lewat iframe tersembunyi di halaman ini (tidak pakai popup).
            // Sebelumnya memakai window.open: bila popup diblokir browser hasilnya null
            // -> error "reading 'focus'" -> nota tidak tercetak.
            // Halaman nota dengan ?print=1 memanggil dialog cetak saat selesai dimuat,
            // memakai ukuran kertas terakhir yang dipilih di halaman "Lihat Struk".
            function notaKecil(url) {
                var old = document.getElementById('nota-frame');
                if (old) old.parentNode.removeChild(old);

                var frame = document.createElement('iframe');
                frame.id = 'nota-frame';
                frame.style.position = 'fixed';
                frame.style.right = '0';
                frame.style.bottom = '0';
                frame.style.width = '0';
                frame.style.height = '0';
                frame.style.border = '0';
                frame.src = url;
                document.body.appendChild(frame);
            }
        </script>

        @if(session('show_print_prompt'))
        <!-- Pop-up konfirmasi cetak struk setelah submit penjualan -->
        <div class="modal fade show" id="printPromptModal" tabindex="-1" role="dialog" style="display: block; background: rgba(0, 0, 0, 0.5);" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="fa fa-check-circle mr-2"></i>Transaksi Berhasil</h5>
                        <button type="button" class="close text-white" onclick="closePrintPrompt()" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">Transaksi <strong>{{ $transaction->transaction_code }}</strong> berhasil disimpan.</p>
                        <p class="mb-2">Total: <strong>{{ rupiah($transaction->total_price) }}</strong> &nbsp;|&nbsp; Kembali: <strong>{{ rupiah($transaction->return) }}</strong></p>
                        <p class="mb-0">Apakah Anda ingin mencetak struk sekarang?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closePrintPrompt()">Tidak</button>
                        <a href="{{ route('transactions.print_struck', $transaction->id) }}" class="btn btn-info">Lihat Struk</a>
                        <button type="button" class="btn btn-success" onclick="cetakDariPrompt()">
                            <i class="fa fa-print mr-1"></i> Ya, Cetak Struk
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            function closePrintPrompt() {
                var modal = document.getElementById('printPromptModal');
                if (modal) modal.style.display = 'none';
            }

            function cetakDariPrompt() {
                closePrintPrompt();
                notaKecil('{{ route('transactions.print_struck', ['transaction' => $transaction->id, 'print' => 1]) }}');
            }
        </script>
        @endif
        
    
@endsection


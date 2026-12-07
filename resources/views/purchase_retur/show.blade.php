@extends('layouts.master')

@section('title', 'List Retur Pembelian')

@section('content')
<!--Content right-->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0">
    <h5 class="mb-0" ><strong>List Retur Pembelian</strong></h5>
    <span class="text-secondary">Transaksi <i class="fa fa-angle-right"></i> Riwayat Retur Pembelian <i class="fa fa-angle-right"></i> List Retur Pembelian</span>
    
    <div class="row mt-3">
        <div class="col-sm-12">
                
                
                <div class="container-fluid">
    
                    <div class="card">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold text-primary">
                                {{ __('List Produk') }}
                                <a href="{{ route('purchase_retur.index') }}" class="btn btn-dark float-right">
                                    <span class="text">{{ __('Kembali') }}</span>
                                </a>
                                <a href="{{ route('purchase_retur.create') }}" class="btn btn-primary float-right mr-3">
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
                                            <th>Kode</th>
                                            <th>Nama Produk</th>
                                            <th>No Produk</th>
                                            <th>Quantity</th>
                                            <th>Tgl Expired</th>
                                            <th class="text-right" style="text-align: right;">Harga Satuan</th>
                                            <th class="text-right" style="text-align: right;">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($purchase_retur->purchase_retur_details as $detail)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $detail->kode }}</td>
                                            <td>{{ $detail->product->nama_produk ?? 'Produk Tidak Ditemukan' }}</td>
                                            <td>{{ $detail->detailProduct->no_produk ?? 'No Produk Tidak Ditemukan' }}</td>
                                            <td>{{ $detail->quantity }}</td>
                                            <td>{{ \Carbon\Carbon::parse($detail->tgl_expired)->format('d-m-Y') }}</td>
                                            <td class="text-right" style="text-align: right;">{{ rupiah($detail->base_price) }}</td>
                                            <td class="text-right" style="text-align: right;">{{ rupiah($detail->base_total) }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>                                                                                                
                            </div>
                            
                        </div>
                        <div class="card-footer text-right">
                            <h3>Total : {{ rupiah($purchase_retur->total_price) }}</h3>
                        </div>
                    </div>                    
                </div>
                
            </div>
            <!--/Datatable-->

        </div>

@endsection


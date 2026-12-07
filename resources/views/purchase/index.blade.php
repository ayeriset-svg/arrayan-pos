@extends('layouts.master')

@section('title', 'Pembelian')

@section('content')
<!--Content right-->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0">
    <h5 class="mb-0" ><strong>Pembelian</strong></h5>
    <span class="text-secondary">Transaksi <i class="fa fa-angle-right"></i> Pembelian</span>
    
    <div class="row mt-3">
        <div class="col-sm-12">
            
                
                <div class="container-fluid">

                    <!-- Page Heading -->
                   
                
                    <!-- Content Row -->
                        <div class="card">
                            <div class="card-header py-3 d-flex">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    {{ __('Pembelian') }}
                                </h6>
                                <button onclick="window.location.href='{{ route('purchase.create') }}'" class="btn btn-sm btn-primary ml-auto" style="float: right;">
                                    <i class="fa fa-plus"></i> Tambah Data
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="datatable" class="table table-bordered table-striped table-hover datatable datatable-purchase" cellspacing="0" width="100%">
                                        <thead class="thead-dark">
                                            <tr>
                                  
                                                <th>No</th>
                                                <th>Id Beli</th>
                                                <th>Tgl Beli</th>
                                                <th>Keterangan</th>
                                                <th>Nama Supplier</th>
                                                <th>Nama Perusahaan</th>
                                                <th>Metode Bayar</th>
                                                <th class="text-right" style="text-align: right;">Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($purchases as $purchase)
                                            <tr data-entry-id="{{ $purchase->id }}">
              
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $purchase->purchase_id }}</td>
                                                <td>{{ $purchase->tgl_beli }}</td>
                                                <td>{{ $purchase->keterangan }}</td>
                                                <td>{{ $purchase->supplier->nama_supplier }}</td>
                                                <td>{{ $purchase->nama_perusahaan }}</td>
                                                <td>{{ $purchase->metode_bayar }}</td>
                                                <td class="text-right" style="text-align: right;">{{ rupiah($purchase->total_price) }}</td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="{{ route('purchase.show', $purchase->id) }}" class="btn-sm btn-info d-inline-block" title="Lihat detail">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                        <a href="{{ route('purchase.edit', $purchase->id) }}" class="btn-sm btn-warning d-inline-block" title="Ubah data">
                                                            <i class="fa fa-edit"></i>
                                                        </a>                                             
                                                    </div>
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="9" class="text-center">{{ __('Data Empty') }}</td>
                                            </tr>
                                            @endforelse      
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <!-- Content Row -->
                
                </div>
                

        </div>
    </div>

    
@endsection
@extends('layouts.master')

@section('title', 'Retur Pembelian')

@section('content')
<!-- Content right -->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0">
    <h5 class="mb-0"><strong>Retur Pembelian</strong></h5>
    <span class="text-secondary">Transaksi <i class="fa fa-angle-right"></i> Retur Pembelian</span>
    
    <div class="row mt-3">
        <div class="col-sm-12">
            <div class="container-fluid">
                <!-- Page Heading -->
                <!-- Content Row -->
                <div class="card">
                    <div class="card-header py-3 d-flex">
                        <h6 class="m-0 font-weight-bold text-primary">
                            {{ __('Retur Pembelian') }}
                        </h6>
                        <button onclick="window.location.href='{{ route('purchase_retur.create') }}'" class="btn btn-sm btn-primary ml-auto" style="float: right;">
                            <i class="fa fa-plus"></i> Tambah Data
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="datatable" class="table table-bordered table-striped table-hover datatable datatable-purchase_retur" cellspacing="0" width="100%">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>No</th>
                                        <th>Id Retur</th>
                                        <th>Status</th>
                                        <th>Tgl Retur</th>
                                        <th>Keterangan</th>
                                        <th>Nama Supplier</th>
                                        <th>Nama Perusahaan</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($purchase_returs as $purchase_retur)
                                    <tr data-entry-id="{{ $purchase_retur->id }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $purchase_retur->purchase_retur_id }}</td>
                                        <td>
                                            @if($purchase_retur->status == 'Proses')
                                                <span class="badge badge-warning">{{ $purchase_retur->status }}</span>
                                            @elseif($purchase_retur->status == 'Selesai')
                                                <span class="badge badge-success">{{ $purchase_retur->status }}</span>
                                            @else
                                                <span class="badge badge-secondary">{{ $purchase_retur->status }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $purchase_retur->tgl_retur }}</td>
                                        <td>{{ $purchase_retur->keterangan }}</td>
                                        <td>{{ $purchase_retur->supplier->nama_supplier }}</td>
                                        <td>{{ $purchase_retur->nama_perusahaan }}</td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="{{ route('purchase_retur.show', $purchase_retur->id) }}" class="btn-sm btn-info d-inline-block" title="Lihat detail">
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                                @if($purchase_retur->status == 'Proses')
                                                    <button type="button" class="btn-sm btn-warning d-inline-block" title="Ubah status" 
                                                        data-toggle="modal" data-target="#ubahStatusModal" 
                                                        onclick="getReturDetails({{ $purchase_retur->id }})">
                                                        <i class="fa fa-check"></i>
                                                    </button>
                                                @endif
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

    <!-- Modal Ubah Status -->
    <div class="modal" id="ubahStatusModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <!-- Modal Header -->
                <div class="modal-header">
                    <h5 class="modal-title">Ubah Status</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <!-- Modal Body -->
                <div class="modal-body">
                    <!-- Hidden input to store the purchase_retur_id -->
                    <input type="hidden" id="purchaseReturId" name="id">
                    <table class="table table-bordered table-striped table-hover" id="purchaseReturDetailsTable">
                        <thead>
                            <tr>
                                
                                <th>Nama Produk</th>
                                <th>Quantity</th>
                                <th>Tgl Expired Awal</th>
                                <th>Tgl Expired Baru</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data will be loaded here using AJAX -->
                        </tbody>
                    </table>
                    <p class="mt-2 mb-2">Setelah klik tombol "Selesai", data retur akan dinyatakan selesai dan tidak dapat diubah.</p>
                </div>
                <!-- Modal Footer -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" onclick="saveChanges()">Selesai</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Function to get retur details and set purchaseReturId
        function getReturDetails(purchaseReturId) {
            // Set purchase_retur_id in hidden input
            $('#purchaseReturId').val(purchaseReturId);

            $.ajax({
                url: '{{ url('get-purchase-retur-details') }}/' + purchaseReturId,  // Endpoint to fetch purchase return details
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        let details = response.purchaseReturDetails;
                        let detailHtml = '';
                        details.forEach(function(detail) {
                            // Format date to mm-dd-yyyy
                            let tglExpiredAwal = new Date(detail.tgl_expired);
                            let formattedTglExpiredAwal = (tglExpiredAwal.getMonth() + 1).toString().padStart(2, '0') + '-' + 
                                tglExpiredAwal.getDate().toString().padStart(2, '0') + '-' + 
                                tglExpiredAwal.getFullYear();

                            detailHtml += `
                                <tr>
                                    <td>${detail.product.nama_produk}</td>
                                    <td>${detail.quantity}</td>
                                    <td>${formattedTglExpiredAwal}</td>
                                    <td>
                                        <input type="date" class="form-control tgl-expired-baru" data-id="${detail.id}" value="${detail.tgl_expired_baru || ''}">
                                    </td>
                                </tr>
                            `;
                        });
                        $('#purchaseReturDetailsTable tbody').html(detailHtml);
                        $('#ubahStatusModal').modal('show');
                    } else {
                        alert('Data retur tidak ditemukan');
                    }
                },
                error: function(xhr, status, error) {
                    console.error(error);
                    alert('Terjadi kesalahan dalam pengambilan data');
                }
            });
        }

        // Function to save changes
        function saveChanges() {
            let purchaseReturId = $('#purchaseReturId').val(); // Get the hidden input value for purchase_retur_id
            let changes = [];

            // Collect new expiry dates from the form
            $('#purchaseReturDetailsTable tbody .tgl-expired-baru').each(function() {
                let id = $(this).data('id');
                let newDate = $(this).val();
                if (newDate) {
                    changes.push({
                        id: id,
                        tgl_expired_baru: newDate  // Save new expiry date in yyyy-mm-dd format
                    });
                }
            });

            // Send AJAX request to update the purchase retur status
            $.ajax({
                url: '{{ url('purchase-retur/update') }}/' + purchaseReturId,  // Update the status endpoint
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',  // CSRF token
                    id: purchaseReturId,           // Pass the purchase_retur_id
                    changes: changes              // Pass the changes
                },
                success: function(response) {
                    if (response.success) {
                        alertify.success(response.message);
                        setTimeout(function() {
                            location.reload();  // Reload the page after successful status update
                        }, 3000);  // 1000 ms = 1 second
                    }
                },
            });
        }
        
    </script>
    
@endsection

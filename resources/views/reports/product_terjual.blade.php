@extends('layouts.master')

@section('title', 'Laporan Penjualan Per Produk')

@section('content')
<!--Content right-->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0">
    <h5 class="mb-0"><strong>Laporan Penjualan Per Produk</strong></h5>
    <span class="text-secondary">Laporan <i class="fa fa-angle-right"></i> Penjualan Per Produk</span>

    <div class="container mt-3">
        <div class="content">
            <div class="row">
                <div class="col-lg-12">
                    <div class="card card-default">
                        <div class="card-body">
                            <form action="{{ route('reports.product_terjual') }}" method="GET">
                                <div class="form-row d-flex align-items-center">
                                    <!-- Tanggal Awal -->
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="form-group mb-2">
                                            <label for="start_date" class="mr-2">Tanggal Awal:</label>
                                            <input type="text" id="start_date" name="start_date" class="form-control datepicker" value="{{ old('start_date', $startDate) }}" placeholder="Tanggal Awal" readonly>
                                        </div>
                                    </div>
                                    
                                    <!-- Tanggal Akhir -->
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="form-group mb-2">
                                            <label for="end_date" class="mr-2">Tanggal Akhir:</label>
                                            <input type="text" id="end_date" name="end_date" class="form-control datepicker" value="{{ old('end_date', $endDate) }}" placeholder="Tanggal Akhir" readonly>
                                        </div>
                                    </div>

                                    <!-- Produk -->
                                    <div class="col-lg-3 col-sm-6">
                                        <div class="form-group mb-2">
                                            <label for="product_name" class="mr-2">Produk:</label>
                                            <select name="product_name" id="product_name" class="form-control select2">
                                                <option value="">Semua Produk</option>
                                                @foreach ($products as $product)
                                                    <option value="{{ $product->id }}" {{ request('product_name') == $product->id ? 'selected' : '' }}>
                                                        {{ $product->nama_produk }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Tombol Filter -->
                                    <div class="col-lg-3 col-sm-6">
                                        <br>
                                        <div class="form-group mb-2">
                                            <button type="submit" class="btn btn-primary">Filter</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                            <br>
                            <form action="{{ route('print_pdf') }}" method="GET">
                                <div class="form-row align-items-center">
                                    <div class="col-auto">
                                        <button type="submit" class="btn btn-danger">Cetak PDF</button>
                                    </div>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th>Nama Produk</th>
                                            <th>Terjual</th>
                                            <th class="text-right" style="text-align: right;">Total Penjualan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($salesReports as $report)
                                            <tr>
                                                <td>{{ $report['product']->nama_produk }}</td>
                                                <td>{{ $report['total_sales'] }}</td>
                                                <td class="text-right" style="text-align: right;">{{ rupiah($report['total_revenue']) }}</td>
                                            </tr>
                                        @endforeach

                                        @if ($salesReports)
                                            <tr>
                                                <td colspan="2" class="text-left"><strong>Grand Total</strong></td>
                                                <td class="text-right" style="text-align: right;"><strong>{{ rupiah($grandTotalRevenue) }}</strong></td>
                                            </tr>
                                        @else
                                            <tr>
                                                <td colspan="3" class="text-center">Tidak ada produk terjual pada periode ini.</td>
                                            </tr>
                                        @endif
                                    </tbody>                                  
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <!--/Datatable-->
            </div>
        </div>
    </div>
    
    <!-- Tambahkan CSS dan JS untuk Select2 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <!-- Import Flatpickr CSS and JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inisialisasi Flatpickr untuk Tanggal Awal
            flatpickr("#start_date", {
                dateFormat: "Y-m-d",
                onChange: function(selectedDates, dateStr, instance) {
                    // Menetapkan minimum tanggal untuk Tanggal Akhir
                    let endDatePicker = flatpickr("#end_date");
                    endDatePicker.set("minDate", selectedDates[0]); // Membatasi tanggal akhir tidak lebih kecil dari tanggal awal
                    document.getElementById('date-range-display').innerHTML = 
                        "<strong>Rentang Tanggal:</strong> " + dateStr + " sampai " + document.getElementById('end_date').value;
                }
            });

            // Inisialisasi Flatpickr untuk Tanggal Akhir
            flatpickr("#end_date", {
                dateFormat: "Y-m-d",
                onChange: function(selectedDates, dateStr, instance) {
                    let startDate = document.getElementById('start_date').value;
                    if (startDate && new Date(dateStr) < new Date(startDate)) {
                        alert('Tanggal akhir tidak boleh lebih kecil dari tanggal awal!');
                        instance.clear();
                    } else {
                        document.getElementById('date-range-display').innerHTML = 
                            "<strong>Rentang Tanggal:</strong> " + document.getElementById('start_date').value + " sampai " + dateStr;
                    }
                }
            });
        });
    </script>

    <script>
        $(document).ready(function() {
            // Inisialisasi Select2
            $('.select2').select2({
                placeholder: "Pilih Produk",
                allowClear: true
            });
        });
    </script>
@endsection

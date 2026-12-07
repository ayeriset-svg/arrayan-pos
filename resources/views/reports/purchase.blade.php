@extends('layouts.master')

@section('title', 'Laporan Pembelian')

@section('content')
<!--Content right-->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0">
    <h5 class="mb-0" ><strong>Laporan Pembelian</strong></h5>
    <span class="text-secondary">Laporan <i class="fa fa-angle-right"></i> Pembelian</span>
    
    <div class="container mt-3">
        <div class="content">
            <div class="row">
                <div class="col-lg-12">
                    <div class="card card-default">
                        <div class="card-body">
                            <form action="{{ route('reports.purchase') }}" method="get" class="mb-5">
                                <div class="row">
                                    <div class="col-lg-3">
                                        <div class="form-group mb-2">
                                            <input type="text" class="form-control datepicker" id="start" readonly="" value="{{ !empty(request()->input('start')) ? request()->input('start') : '' }}" name="start" placeholder="Tanggal awal">
                                        </div>
                                    </div>
                        
                                    <div class="col-lg-3">
                                        <div class="form-group mb-2">
                                            <input type="text" class="form-control datepicker" id="end" readonly="" value="{{ !empty(request()->input('end')) ? request()->input('end') : '' }}" name="end" placeholder="Tanggal akhir">
                                        </div>
                                    </div>
                                    <div class="col-lg-3">
                                        <div class="form-group mx-sm-3 mb-2">
                                            <button type="submit" class="btn btn-primary">Filter</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        
                            <!-- Export Buttons -->
                            <div class="row mt-3">
                                <div class="col-lg-3">
                                    <form action="{{ route('reports.purchase') }}" method="get">
                                        <input type="hidden" name="start" value="{{ request()->input('start') }}">
                                        <input type="hidden" name="end" value="{{ request()->input('end') }}">
                                        <input type="hidden" name="export" value="pdf">
                                        <button type="submit" class="btn btn-danger">Cetak PDF</button>
                                    </form>
                                </div>
                                <div class="col-lg-3">
                                    <form action="{{ route('reports.purchase') }}" method="get">
                                        <input type="hidden" name="start" value="{{ request()->input('start') }}">
                                        <input type="hidden" name="end" value="{{ request()->input('end') }}">
                                        <input type="hidden" name="export" value="xlsx">
                                        <button type="submit" class="btn btn-success">Cetak Excel</button>
                                    </form>
                                </div>
                            </div>
                        
                            <div class="table-responsive">
                                <table id="datatable" class="table table-hover table-bordered table-striped">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th>No</th>
                                            <th>Tanggal</th>
                                            <th>ID Beli</th>
                                            <th>Keterangan</th>
                                            <th class="text-right" style="text-align: right;">Total Pembelian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($reports as $report)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $report['date'] }}</td>
                                                <td>{{ $report['purchase_id'] }}</td>
                                                <td>{{ $report['keterangan'] }}</td>
                                                <td class="text-right" style="text-align: right;">{{ rupiah($report['purchase']) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td class="text-center" colspan="5">Data Pembelian Kosong</td>
                                            </tr>
                                        @endforelse
                                
                                        @if ($reports)
                                            <tr>
                                                <td colspan="4" class="text-left"><strong>Total Pembelian</strong></td>
                                                <td class="text-right" style="text-align: right;"><strong>{{ rupiah($total_purchase) }}</strong></td>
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


<!-- Import Flatpickr CSS and JS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Inisialisasi Flatpickr untuk Tanggal Awal
        flatpickr("#start", {
            dateFormat: "Y-m-d",
            onChange: function(selectedDates, dateStr, instance) {
                // Menetapkan minimum tanggal untuk Tanggal Akhir
                let endDatePicker = flatpickr("#end");
                endDatePicker.set("minDate", selectedDates[0]);
                document.getElementById('date-range-display').innerHTML = 
                    "<strong>Rentang Tanggal:</strong> " + dateStr + " sampai " + document.getElementById('end').value;
            }
        });

        // Inisialisasi Flatpickr untuk Tanggal Akhir
        flatpickr("#end", {
            dateFormat: "Y-m-d",
            onChange: function(selectedDates, dateStr, instance) {
                document.getElementById('date-range-display').innerHTML = 
                    "<strong>Rentang Tanggal:</strong> " + document.getElementById('start').value + " sampai " + dateStr;
            }
        });
    });
</script>

@endsection

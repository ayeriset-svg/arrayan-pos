@extends('layouts.master')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

@section('title', 'Dashboard')

@section('content')
<style>
    .dashboard-page .dashboard-subtitle {
        font-size: 1.15rem;
    }
    .dashboard-page .dashboard-welcome {
        font-size: 1.85rem;
    }
    .dashboard-page .button-container .media-body h4 {
        font-size: 1.6rem;
    }
    .dashboard-page .button-container .media-body .bc-description {
        font-size: 0.95rem;
    }
    .dashboard-page .card-title {
        font-size: 1.25rem;
        font-weight: 600;
    }
</style>
<!-- Content right -->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0 dashboard-page">
    <h5 class="mb-3 dashboard-subtitle"><strong>Dashboard</strong></h5>
    <h3 class="mb-3 dashboard-welcome"><strong>Selamat Datang di Aplikasi Ar-Rayyan POS!</strong></h3>

    <!-- Dashboard widget -->
    <div class="mt-1 mb-3 button-container">
        <div class="row pl-0">
            <!-- Penjualan Hari Ini -->
            <div class="col-lg-4 col-md-4 col-sm-6 col-12 mb-3">
                <div class="bg-white border shadow">
                    <div class="media p-4">
                        <div class="align-self-center mr-3 rounded-circle notify-icon bg-theme">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="media-body pl-2">
                            <h4 class="mt-0 mb-0"><strong>{{ rupiah($revenuetoday) }}</strong></h4>
                            <p><small class="text-muted bc-description">Penjualan Hari Ini</small></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transaksi Hari Ini -->
            <div class="col-lg-4 col-md-4 col-sm-6 col-12 mb-3">
                <div class="bg-theme border shadow">
                    <div class="media p-4">
                        <div class="align-self-center mr-3 rounded-circle notify-icon bg-danger">
                            <i class="fa fa-exchange"></i>
                        </div>
                        <div class="media-body pl-2">
                            <h4 class="mt-0 mb-0"><strong>{{ $transaction_today }}</strong></h4>
                            <p><small class="text-white bc-description">Transaksi Hari Ini</small></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Pemasok -->
            <div class="col-lg-4 col-md-4 col-sm-6 col-12 mb-3">
                <div class="bg-white border shadow">
                    <div class="media p-4">
                        <div class="align-self-center mr-3 rounded-circle notify-icon bg-theme">
                            <i class="fa fa-truck"></i>
                        </div>
                        <div class="media-body pl-2">
                            <h4 class="mt-0 mb-0"><strong>{{ $supplier }}</strong></h4>
                            <p><small class="bc-description text-muted">Total Pemasok</small></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Penjualan Bulan Ini -->
            <div class="col-lg-4 col-md-4 col-sm-6 col-12 mb-3">
                <div class="bg-white border shadow">
                    <div class="media p-4">
                        <div class="align-self-center mr-3 rounded-circle notify-icon bg-theme">
                            <i class="fa fa-calendar-alt"></i>
                        </div>
                        <div class="media-body pl-2">
                            <h4 class="mt-0 mb-0"><strong>{{ rupiah($total_revenue) }}</strong></h4>
                            <p><small class="text-muted bc-description">Penjualan Bulan Ini</small></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Transaksi Bulan Ini -->
            <div class="col-lg-4 col-md-4 col-sm-6 col-12 mb-3">
                <div class="bg-white border shadow">
                    <div class="media p-4">
                        <div class="align-self-center mr-3 rounded-circle notify-icon bg-primary">
                            <i class="fa fa-credit-card"></i>
                        </div>
                        <div class="media-body pl-2">
                            <h4 class="mt-0 mb-0"><strong>{{ $total_transactions_month }}</strong></h4>
                            <p><small class="text-muted bc-description">Transaksi Bulan Ini</small></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Pembelian Bulan Ini -->
            <div class="col-lg-4 col-md-4 col-sm-6 col-12 mb-3">
                <div class="bg-white border shadow">
                    <div class="media p-4">
                        <div class="align-self-center mr-3 rounded-circle notify-icon bg-success">
                            <i class="fa fa-truck"></i>
                        </div>
                        <div class="media-body pl-2">
                            <h4 class="mt-0 mb-0"><strong>{{ rupiah($total_purchase) }}</strong></h4>
                            <p><small class="text-muted bc-description">Total Pembelian Bulan Ini</small></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Grafik Penjualan Tahunan dengan lebar 60% -->
        <div class="col-lg-8 col-md-8 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Penjualan Tahunan</h5>
                    <canvas id="yearlyRevenueChart" style="height: 300px;"></canvas>
                </div>
            </div>
        </div>
    
        <!-- Grafik 5 Produk Terlaris dengan lebar 40% -->
        <div class="col-lg-4 col-md-4 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">5 Produk Terlaris</h5>
                    <canvas id="topProductsChart" style="height: 300px;"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Grafik Penjualan Per Hari -->
    <div class="row">
        <div class="col-lg-12 col-md-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Penjualan Harian</h5>
                    <canvas id="dailyRevenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Penjualan Per Bulan -->
    <div class="row">
        <div class="col-lg-12 col-md-12 mb-2">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Penjualan Bulanan</h5>
                    <canvas id="monthlyRevenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        Chart.defaults.font.size = 13.5;

        // Grafik Penjualan 5 Tahun Terakhir (Line Chart)
        var yearlyCtx = document.getElementById('yearlyRevenueChart').getContext('2d');
        var yearlyRevenueChart = new Chart(yearlyCtx, {
            type: 'line',
            data: {
                labels: @json($yearly_labels),
                datasets: [{
                    label: 'Pendapatan Tahunan (5 Tahun Terakhir)',
                    data: @json($yearly_revenue),
                    borderColor: '#FF5733',
                    backgroundColor: 'rgba(255, 87, 51, 0.2)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Tahun'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Pendapatan (IDR)'
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    },
                },
            }
        });

        // Grafik 5 Produk Terlaris (Pie Chart)
        var topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
        var topProductsChart = new Chart(topProductsCtx, {
            type: 'pie',
            data: {
                labels: @json($top_product_labels),  // Data label untuk produk
                datasets: [{
                    label: '5 Produk Terlaris',
                    data: @json($top_product_sales), // Data penjualan produk terlaris
                    backgroundColor: ['#00008B', '#FF0000', '#FFA500', '#ADD8E6', '#800080'],  // Warna gelap untuk pie chart
                    borderColor: '#ffffff',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                },
            }
        });
    </script>

    <script>
        // Grafik Penjualan Per Hari (dengan tipe bar chart)
        var dailyCtx = document.getElementById('dailyRevenueChart').getContext('2d');
        var dailyRevenueChart = new Chart(dailyCtx, {
            type: 'bar',  // Mengubah tipe grafik menjadi bar (kotak panjang)
            data: {
                labels: @json($daily_labels), // Label tanggal (15 hari sebelumnya sampai 15 hari setelahnya)
                datasets: [{
                    label: 'Pendapatan',
                    data: @json($daily_revenue), // Data pendapatan per hari
                    backgroundColor: '#00008B',  // Mengubah warna menjadi biru tua
                    borderColor: '#00008B',  // Mengubah warna border menjadi biru tua
                    borderWidth: 1,  // Ketebalan border
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        // Untuk menyesuaikan skala sumbu X
                        title: {
                            display: true,
                            text: 'Tanggal'
                        }
                    },
                    y: {
                        // Untuk menyesuaikan skala sumbu Y
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Pendapatan (IDR)'
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',  // Posisi legend
                    },
                },
            }
        });

        // Grafik Penjualan Per Bulan (tetap line chart)
        var monthlyCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
        var monthlyRevenueChart = new Chart(monthlyCtx, {
            type: 'line', 
            data: {
                labels: @json($monthly_labels), // Label bulan (Januari - Desember)
                datasets: [{
                    label: 'Pendapatan Bulanan',
                    data: @json($monthly_revenue), // Data pendapatan per bulan
                    borderColor: '#336699', // Warna biru muda untuk garis
                    backgroundColor: '#00B0FF', // Warna biru muda lebih terang di dalam garis (dengan transparansi)
                    fill: true,  // Mengisi area di bawah garis
                    tension: 0.4 // Garis lengkung
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

    </script>
    
@endsection

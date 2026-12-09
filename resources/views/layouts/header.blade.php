<!DOCTYPE html>
<html lang="en">
  <head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="description" content="" >
    <meta name="author" content="">
    <meta name="keywords" content="">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <!--Meta Responsive tag-->
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!--Favicon Icon-->
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <!--Bootstrap CSS-->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/bootstrap.min.css">
    <!--Custom style.css-->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/quicksand.css">
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/style.css">
    <!--Font Awesome-->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/fontawesome-all.min.css">
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/fontawesome.css">
    <!--Animate CSS-->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/animate.min.css">
    <!--Chartist CSS-->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/chartist.min.css">
    <!--Map-->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/jquery-jvectormap-2.0.2.css">
    <!--Bootstrap Calendar-->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/js/calendar/bootstrap_calendar.css">
    <!--Nice select -->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/nice-select.css">
    <!--Datatable-->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/dataTables.bootstrap4.min.css">
    <!--Alertify CSS-->
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/alertify.min.css">
    <link rel="stylesheet" href="{{asset('Sleekadmin')}}/assets/css/themes/default.rtl.min.css">
    
    <!-- Link ke CSS Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />

    <!--[if lt IE 9]>
        <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
        <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
    <title>@yield('title') | Ar Rayyan POS</title>
    <link rel="shortcut icon" type="image/png" href="{{ asset('style/assets/img/logo_sambeljerit.png') }}" />
    <style>
      @media (min-width: 768px) {
        .header-logo,
        .sidebar {
          flex: 0 0 250px !important;
          max-width: 250px !important;
          width: 250px !important;
          transition: all 200ms ease;
        }

        .header-menu,
        .content {
          flex: 0 0 calc(100% - 250px) !important;
          max-width: calc(100% - 250px) !important;
          transition: all 200ms ease;
        }

        .header-logo .logo {
          font-size: 1.3rem;
          white-space: nowrap;
        }

        .sidebar .avatar p {
          font-size: 1.05rem;
        }

        .sidebar .avatar span.small {
          font-size: 0.9rem;
        }

        .sidebar-menu li a {
          font-size: 15.5px;
          padding: 13px 24px;
        }

        .sidebar-menu li a:hover {
          padding-left: 30px;
        }

        .sidebar-menu li ul li a {
          font-size: 14.5px;
          padding: 11px 18px 11px 28px;
        }

        .header-logo.shrink-header-logo,
        .sidebar.shrink-sidebar {
          flex: 0 0 85px !important;
          max-width: 85px !important;
          min-width: 85px !important;
          width: 85px !important;
        }

        .header-logo.shrink-header-logo .logo-text {
          display: none;
        }

        .header-menu.expand-header-menu,
        .content.expand-content {
          flex: 0 0 calc(100% - 85px) !important;
          max-width: calc(100% - 85px) !important;
          min-width: 0 !important;
        }

        .sidebar.shrink-sidebar .sidebar-menu li a {
          pointer-events: auto !important;
          text-align: center;
          padding: 12px 0;
        }

        .sidebar.shrink-sidebar .sidebar-menu li a i {
          margin-right: 0 !important;
        }

        .sidebar.shrink-sidebar .sidebar-menu li ul {
          left: 100% !important;
          width: 220px !important;
          box-shadow: 2px 4px 12px rgba(0, 0, 0, 0.25);
        }

        .sidebar.shrink-sidebar .sidebar-menu li ul li a {
          text-align: left;
          padding: 10px 16px !important;
          margin-left: 0 !important;
        }
      }
    </style>
  </head>

  <body>
    <!--Page loader-->
    <div class="loader-wrapper">
        <div class="loader-circle">
            <div class="loader-wave"></div>
        </div>
    </div>
    <!--Page loader-->
    
    <!--Page Wrapper-->

    <div class="container-fluid">

        <!--Header-->
        <div class="row header shadow-sm">
            
            <!--Logo-->
            <div class="col-sm-3 pl-0 text-center header-logo">
                <div class="bg-theme mr-3 pt-3 pb-2 mb-0">
                     <h3 class="logo"><a href="{{ url('dashboard') }}" class="text-secondary logo"><i class="fa fa-usd"></i><span class="logo-text"> Point Of Sales</span></a></h3>
                </div>
             </div>
             <!--Logo-->

            <!--Header Menu-->
            <div class="col-sm-9 header-menu pt-2 pb-0">
                <div class="row">
                    
                    <!--Menu Icons-->
                    <div class="col-sm-4 col-8 pl-0">
                        <!--Toggle sidebar-->
                        <span class="menu-icon" onclick="toggle_sidebar()">
                            <span id="sidebar-toggle-btn"></span>
                        </span>
                        <!--Toggle sidebar-->
            
                        <!-- Notification icon -->
                        <div class="menu-icon">
                            <a href="#" onclick="toggle_dropdown(this); return false" role="button" class="dropdown-toggle">
                                <i class="fa fa-bell"></i>
                                @if($expiredCount > 0)
                                <span class="badge badge-danger">{{ $expiredCount }}</span> <!-- Menampilkan jumlah produk expired -->
                                @endif
                            </a>
                            <div class="dropdown dropdown-left bg-white shadow border">
                                <a class="dropdown-item" href="#"><strong>Notifications</strong></a>
                                <div class="dropdown-divider"></div>
                                @if($expiredCount > 0)
                                    @foreach($expiredProducts as $product)
                                        <a href="{{ route('detail_product.show', ['id' => $product->id_produk]) }}" class="dropdown-item"> <!-- Menambahkan link ke halaman produk expired -->
                                            <div class="media">
                                                <div class="align-self-center mr-3 rounded-circle notify-icon bg-danger">
                                                    <i class="fa fa-exclamation-triangle"></i>
                                                </div>
                                                <div class="media-body">
                                                    <h6 class="mt-0"><strong>{{ $product->product->nama_produk }}</strong></h6>
                                                    <p>has expired</p> <!-- Menampilkan produk expired -->
                                                </div>
                                            </div>
                                        </a>
                                    @endforeach
                                @else
                                    <a href="#" class="dropdown-item">No notifications</a>
                                @endif
                                <div class="dropdown-divider"></div>
                            </div>
                        </div>
                        <!-- Notification icon -->

                    </div>
                    <!--Menu Icons-->

                    <!--Search box and avatar-->
                    <div class="col-sm-8 col-4 text-right flex-header-menu justify-content-end">
                        <div class="mr-4">
                            <a class="">{{ Auth::user()->name }}</a>
                            <a class="" href="#" role="button" id="dropdownMenuLink" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <img src="{{ url(auth()->user()->foto ?? '') }}" alt="{{ Auth::user()->name }}" class="rounded-circle" width="40px" height="40px">
                            </a>
                            <div class="dropdown-menu dropdown-menu-right mt-13" aria-labelledby="dropdownMenuLink">
                                <a class="dropdown-item" href="{{url('profil')}}"><i class="fa fa-user pr-2"></i> Profile</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="{{url('logout')}}"><i class="fa fa-power-off pr-2"></i> Logout</a>
                            </div>
                        </div>
                    </div>
                    <!--Search box and avatar-->
                </div>    
            </div>
            <!--Header Menu-->
        </div>
        <!--Header-->
        <!--Main Content-->

        <div class="row main-content">
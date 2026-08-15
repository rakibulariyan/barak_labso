<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ \App\Models\Setting::get('lab_name', 'Barak Lab') }}</title>

    @if(\App\Models\Setting::get('lab_favicon'))
        <link rel="icon" type="image/png" href="{{ asset('storage/' . \App\Models\Setting::get('lab_favicon')) }}">
    @else
        <link rel="icon" type="image/x-icon" href="/favicon.ico">
    @endif

    <!-- Google Font: Source Sans Pro / Inter -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css">
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <!-- Theme style (AdminLTE) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Centralized Theme Overrides -->
    <link rel="stylesheet" href="{{ asset('admin/css/custom-admin.css') }}">
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed layout-footer-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="{{ route('dashboard') }}" class="nav-link">Home</a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <!-- Notifications Dropdown Menu -->
            @php
                $notifications = \App\Models\InAppNotification::where('user_id', Auth::id())
                    ->whereNull('read_at')
                    ->latest()
                    ->take(5)
                    ->get();
                $unreadCount = \App\Models\InAppNotification::where('user_id', Auth::id())
                    ->whereNull('read_at')
                    ->count();
            @endphp
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="far fa-bell"></i>
                    @if($unreadCount > 0)
                        <span class="badge badge-warning navbar-badge">{{ $unreadCount }}</span>
                    @endif
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <span class="dropdown-header">{{ $unreadCount }} Notifications</span>
                    <div class="dropdown-divider"></div>
                    @foreach($notifications as $notif)
                        <a href="{{ $notif->action_url ?? '#' }}" class="dropdown-item">
                            <i class="fas fa-envelope mr-2"></i> {{ Str::limit($notif->title, 20) }}
                            <span class="float-right text-muted text-sm">{{ $notif->created_at->diffForHumans() }}</span>
                        </a>
                        <div class="dropdown-divider"></div>
                    @endforeach
                    <a href="#" class="dropdown-item dropdown-footer">See All Notifications</a>
                </div>
            </li>

            <!-- User Dropdown Menu -->
            <li class="nav-item dropdown user-menu">
                <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">
                    <img src="{{ Auth::user()->employee && Auth::user()->employee->photo ? asset('storage/' . Auth::user()->employee->photo) : 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png' }}" class="user-image img-circle elevation-2" alt="User Image">
                    <span class="d-none d-md-inline">{{ Auth::user()->name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <!-- User image -->
                    <li class="user-header bg-primary">
                        <img src="{{ Auth::user()->employee && Auth::user()->employee->photo ? asset('storage/' . Auth::user()->employee->photo) : 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png' }}" class="img-circle elevation-2" alt="User Image">
                        <p>
                            {{ Auth::user()->name }}
                            <small>{{ Auth::user()->employee_id }}</small>
                            <small>Member since {{ Auth::user()->created_at->format('M Y') }}</small>
                        </p>
                    </li>
                    <!-- Menu Footer-->
                    <li class="user-footer">
                        <a href="{{ route('portal.profile') }}" class="btn btn-default btn-flat">Profile</a>
                        <a href="#" class="btn btn-default btn-flat float-right" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            Sign out
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        @php
            $sidebarBrand = \App\Models\Setting::get('lab_name', 'Barak Pathology Lab');
            $sidebarInitials = strtoupper(substr(trim($sidebarBrand), 0, 2));
            $sidebarLogo = \App\Models\Setting::get('lab_logo');
        @endphp
        <a href="{{ route('dashboard') }}" class="brand-link d-flex align-items-center">
            @if($sidebarLogo)
                <img src="{{ asset('storage/' . $sidebarLogo) }}" alt="{{ $sidebarBrand }}" class="brand-image img-circle elevation-3 bg-white mr-2" style="opacity: .9; padding: 2px; width: 33px; height: 33px; object-fit: contain;" onerror="this.style.display='none'">
            @else
                <span class="brand-image img-circle elevation-3 bg-white mr-2" style="opacity: .8; padding: 4px; width: 33px; height: 33px; display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--admin-primary); font-size: 13px;">{{ $sidebarInitials }}</span>
            @endif
            <span class="brand-text font-weight-light text-truncate font-weight-bold ml-2" style="max-width: 170px;">
                {{ $sidebarBrand }}
            </span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar Menu -->
            <nav class="mt-3">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    @php
                        $menuTree = \App\Services\SidebarService::getMenuTree();
                    @endphp

                    @foreach($menuTree as $module)
                        <li class="nav-header text-uppercase font-weight-bold" style="color: #adb5bd; font-size: 0.75rem; letter-spacing: 0.5px;">
                            {{ $module['name'] }}
                        </li>
                        
                        @foreach($module['items'] as $item)
                            @php
                                $hasChildren = !empty($item['children']);
                                $isActive = false;
                                
                                if ($item['route_name'] && request()->routeIs($item['route_name'] . '*')) {
                                    $isActive = true;
                                }
                                
                                if ($hasChildren) {
                                    foreach ($item['children'] as $child) {
                                        if ($child['route_name'] && request()->routeIs($child['route_name'] . '*')) {
                                            $isActive = true;
                                            break;
                                        }
                                    }
                                }
                            @endphp

                            <li class="nav-item {{ $hasChildren && $isActive ? 'menu-open' : '' }}">
                                <a href="{{ $item['route'] }}" class="nav-link {{ $isActive ? 'active' : '' }}">
                                    <i class="nav-icon {{ $item['icon'] }}"></i>
                                    <p>
                                        {{ $item['label'] }}
                                        @if($hasChildren)
                                            <i class="right fas fa-angle-left"></i>
                                        @endif
                                    </p>
                                </a>
                                
                                @if($hasChildren)
                                    <ul class="nav nav-treeview">
                                        @foreach($item['children'] as $child)
                                            @php
                                                $childActive = $child['route_name'] && request()->routeIs($child['route_name'] . '*');
                                            @endphp
                                            <li class="nav-item">
                                                <a href="{{ $child['route'] }}" class="nav-link {{ $childActive ? 'active' : '' }}">
                                                    <i class="nav-icon {{ $child['icon'] }} ml-2"></i>
                                                    <p>{{ $child['label'] }}</p>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </nav>
            <!-- /.sidebar-menu -->
        </div>
        <!-- /.sidebar -->
    </aside>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@yield('page-title')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            @yield('breadcrumbs')
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <!-- Flash Messages -->
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                        <h5><i class="icon fas fa-check"></i> Success!</h5>
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                        <h5><i class="icon fas fa-ban"></i> Error!</h5>
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </div>
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

    <!-- Main Footer -->
    <footer class="main-footer">
        <strong>Copyright &copy; {{ date('Y') }} <a href="#">{{ \App\Models\Setting::get('lab_name', 'Barak Lab') }}</a>.</strong>
        All rights reserved.
    </footer>
</div>
<!-- ./wrapper -->

<!-- REQUIRED SCRIPTS -->
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap 4 Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<!-- DataTables & Plugins -->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(function() {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true,
        });

        // Override native browser alert globally
        window.alert = function(message) {
            if (!message) return;
            let icon = 'info';
            let lowerMessage = message.toString().toLowerCase();
            if (lowerMessage.includes('error') || lowerMessage.includes('fail') || lowerMessage.includes('cannot') || lowerMessage.includes('must be') || lowerMessage.includes('invalid') || lowerMessage.includes('restrict')) {
                icon = 'error';
            } else if (lowerMessage.includes('success') || lowerMessage.includes('copied') || lowerMessage.includes('saved')) {
                icon = 'success';
            } else if (lowerMessage.includes('warning') || lowerMessage.includes('sure')) {
                icon = 'warning';
            }
            Toast.fire({
                icon: icon,
                title: message
            });
        };

        // Auto dismiss alerts after 5 seconds
        setTimeout(function() {
            $(".alert").fadeTo(500, 0).slideUp(500, function(){
                $(this).remove(); 
            });
        }, 5000);

        @if(session('success'))
            Toast.fire({ icon: 'success', title: "{!! session('success') !!}" });
        @endif
        @if(session('error'))
            Swal.fire({ icon: 'error', title: 'Error', text: "{!! session('error') !!}", confirmButtonColor: '#dc3545' });
        @endif
        @if(session('warning'))
            Swal.fire({ icon: 'warning', title: 'Warning', text: "{!! session('warning') !!}", confirmButtonColor: '#ffc107' });
        @endif
        @if(session('info'))
            Toast.fire({ icon: 'info', title: "{!! session('info') !!}" });
        @endif
    });
</script>
@stack('scripts')
</body>
</html>

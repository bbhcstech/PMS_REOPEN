@include('admin.layout.header')
@php
    $portalUser = auth()->user();
    $companyObj = app(\App\Services\CompanyContext::class)->current();
    $brandName = $companyObj?->brand_name ?? ($companyObj?->name ?? 'PMS Portal');
    $brandLogo = !empty($companyObj?->logo) ? asset($companyObj->logo) : asset('logo.png');
    $unreadCount = $portalUser ? $portalUser->unreadNotifications()->count() : 0;
@endphp

<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <!-- Client Portal Sidebar -->
        <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
            <div class="app-brand demo">
                <a href="{{ route('client.dashboard') }}" class="app-brand-link">
                    <span class="app-brand-logo demo">
                        <img src="{{ $brandLogo }}" alt="{{ $brandName }} logo" onerror="this.onerror=null;this.src='{{ asset('logo.png') }}';">
                    </span>
                    <span class="app-brand-text demo menu-text fw-bold ms-2">{{ $brandName }}</span>
                </a>

                <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
                    <i class="bx bx-chevron-left d-block d-xl-none align-middle"></i>
                </a>
            </div>

            <div class="menu-divider mt-0"></div>
            <div class="menu-inner-shadow"></div>

            <ul class="menu-inner py-1">
                <li class="menu-item {{ request()->routeIs('client.dashboard') ? 'active' : '' }}">
                    <a href="{{ route('client.dashboard') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-home-smile"></i>
                        <div class="text-truncate">Dashboard</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->routeIs('client.projects.*') ? 'active' : '' }}">
                    <a href="{{ route('client.projects.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-briefcase"></i>
                        <div class="text-truncate">My Projects</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->routeIs('client.tickets.index', 'client.tickets.show') ? 'active' : '' }}">
                    <a href="{{ route('client.tickets.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-support"></i>
                        <div class="text-truncate">Support Tickets</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->routeIs('client.tickets.create') ? 'active' : '' }}">
                    <a href="{{ route('client.tickets.create') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-plus-circle"></i>
                        <div class="text-truncate">Raise Ticket</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->routeIs('client.notifications.*') ? 'active' : '' }}">
                    <a href="{{ route('client.notifications.index') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-bell"></i>
                        <div class="text-truncate">Notifications</div>
                        @if($unreadCount > 0)
                            <span class="badge rounded-pill bg-primary ms-auto">{{ $unreadCount }}</span>
                        @endif
                    </a>
                </li>

                <li class="menu-item {{ request()->routeIs('client.profile.*') ? 'active' : '' }}">
                    <a href="{{ route('client.profile.edit') }}" class="menu-link">
                        <i class="menu-icon tf-icons bx bx-user-circle"></i>
                        <div class="text-truncate">My Profile</div>
                    </a>
                </li>
            </ul>
        </aside>

        <div class="layout-page">
            <!-- Navbar -->
            <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme" id="layout-navbar">
                <div class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0 d-xl-none">
                    <a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
                        <i class="icon-base bx bx-menu icon-md"></i>
                    </a>
                </div>

                <div class="navbar-nav-right d-flex align-items-center justify-content-between w-100" id="navbar-collapse">
                    <div class="navbar-nav align-items-center">
                        <div class="nav-item d-flex align-items-center gap-2">
                            <span class="badge bg-label-primary px-3 py-1 fw-bold">Client Portal</span>
                            <span class="text-muted small d-none d-md-inline">{{ $brandName }}</span>
                        </div>
                    </div>

                    <ul class="navbar-nav flex-row align-items-center ms-auto gap-2">
                        <li class="nav-item">
                            <a href="{{ route('client.notifications.index') }}" class="nav-link position-relative" title="Notifications">
                                <i class="bx bx-bell fs-4"></i>
                                @if($unreadCount > 0)
                                    <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle" style="font-size:0.65rem;">{{ $unreadCount }}</span>
                                @endif
                            </a>
                        </li>

                        <li class="nav-item navbar-dropdown dropdown-user dropdown">
                            <a class="nav-link dropdown-toggle hide-arrow p-0 d-flex align-items-center gap-2" href="javascript:void(0);" data-bs-toggle="dropdown">
                                <div class="avatar avatar-online">
                                    <span class="avatar-initial rounded-circle bg-label-primary fw-bold">
                                        {{ strtoupper(substr($portalUser?->name ?? 'C', 0, 1)) }}
                                    </span>
                                </div>
                                <div class="d-none d-sm-block text-start">
                                    <div class="fw-semibold text-dark small lh-sm">{{ $portalUser?->name ?? 'Client' }}</div>
                                    <small class="text-muted" style="font-size:0.72rem;">Client Account</small>
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="{{ route('client.profile.edit') }}">
                                        <i class="bx bx-user me-2"></i> My Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('client.tickets.create') }}">
                                        <i class="bx bx-plus-circle me-2"></i> Raise Support Ticket
                                    </a>
                                </li>
                                <li><div class="dropdown-divider my-1"></div></li>
                                <li>
                                    <form method="POST" action="{{ route('client.logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bx bx-power-off me-2"></i> Log Out
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Content wrapper -->
            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                            <i class="bx bx-check-circle me-2"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if(isset($errors) && $errors->any())
                        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                            <strong>Please review the following:</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @yield('content')
                </div>

@include('admin.layout.toasts')
@include('admin.layout.footer')

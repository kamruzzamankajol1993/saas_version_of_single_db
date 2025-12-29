@php
     $usr = Auth::user();

     // --- FIX: Dynamic Logout Route ---
     // Check if the global 'tenant' helper exists and has an ID (means we are in Tenant context)
     if (function_exists('tenant') && tenant('id')) {
        // We are in the Tenant Dashboard -> Use Tenant Logout with ID
        $logoutRoute = route('tenant.logout', tenant('id'));
        $profileRoute = route('tenant.profileView', tenant('id'));
        $profileSettingRoute = route('tenant.profileSetting', tenant('id'));
    } else {
        // We are in the Central Admin Panel -> Use Standard Logout
        $logoutRoute = route('logout');
        $profileRoute = route('profileView');
        $profileSettingRoute = route('profileSetting');
    }
@endphp

 <nav class="navbar navbar-expand-lg navbar-light">
    <div class="container-fluid">
        <div class="d-flex align-items-center">
            <button class="sidebar-toggler-btn me-3" type="button" id="sidebarToggleBtn" title="Toggle Sidebar">
                <i data-feather="menu"></i>
            </button>
            <div class="d-none d-lg-flex align-items-baseline">
                <h5 class="mb-0 text-primary me-3" style="color: var(--primary-color) !important;">{{$ins_name ?? 'Dashboard'}}</h5>
                <small id="currentDate" class="text-muted"></small>
            </div>
        </div>

        <div class="d-flex align-items-center">
            <a href="{{url('/clear')}}" class="btn btn-sm btn-danger text-white me-3" title="Clear Cache">
                <i data-feather="refresh-cw" style="width:16px; height:16px;"></i>
                <span class="d-none d-sm-inline ms-1">Clear Cache</span>
            </a>

            @if ($usr && $usr->can('posView'))
            <a style="background-color: var(--primary-color); white-space: nowrap;" class="btn btn-sm btn-success text-white me-3" href="{{route('pos.index')}}">
                <i data-feather="monitor" style="width:16px; height:16px;"></i> Pos
            </a>
            @endif

            <div class="dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    @if(empty(Auth::user()->image))
                        <img src="{{asset('/')}}public/No_Image_Available.jpg" alt="Admin" width="40" height="40" class="rounded-circle">
                    @else
                        <img src="{{asset('/')}}{{ Auth::user()->image }}" alt="Admin" width="40" height="40" class="rounded-circle">
                    @endif
                </a>
                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-custom" aria-labelledby="navbarDropdown">
                    @if ($usr->can('profileView'))
                    <li><a class="dropdown-item" href="{{ $profileRoute }}"><i data-feather="user"></i>Profile</a></li>
                    @endif
                    @if ($usr->can('profileSetting'))
                    <li><a class="dropdown-item" href="{{ $profileSettingRoute }}"><i data-feather="settings"></i>Settings</a></li>
                    @endif

                    <li><hr class="dropdown-divider"></li>
                    
                    {{-- FIXED LOGOUT LINK --}}
                    <li>
                        <a class="dropdown-item text-danger" href="{{ $logoutRoute }}" 
                           onclick="event.preventDefault(); document.getElementById('dynamic-logout-form').submit();">
                           <i data-feather="log-out"></i>Logout
                        </a>
                    </li>
                    
                    {{-- FIXED LOGOUT FORM --}}
                    {{-- Use the dynamic $logoutRoute here --}}
                    <form id="dynamic-logout-form" action="{{ $logoutRoute }}" method="POST" style="display: none;">
                        @csrf
                    </form>
                </ul>
            </div>
        </div>
    </div>
</nav>
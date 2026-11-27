 <header id="page-topbar">
    <div class="navbar-header">
        <div class="d-flex">
            <!-- LOGO -->
            <div class="navbar-brand-box">
                <a href="{{url('admin/dashboard')}}" class="logo logo-dark">
                    <span class="logo-sm">
                        <img src="{{config('i.favicon')}}" alt="" class="admin-logo-sm">
                    </span>
                    <span class="logo-lg">
                        <img src="{{config('i.logo')}}" alt="" class="admin-logo-lg">
                    </span>
                </a>

                <a href="{{url('admin/dashboard')}}" class="logo logo-light">
                    <span class="logo-sm">
                        <img src="{{config('i.favicon')}}" alt="" class="admin-logo-sm">
                    </span>
                    <span class="logo-lg">
                        <img src="{{config('i.logo')}}" alt="" class="admin-logo-lg">
                    </span>
                </a>
            </div>
            <button type="button" class="btn btn-sm px-3 font-size-16 header-item vertical-menu-btn" aria-label="{{pxLang('admin.header','toggle_menu')}}">
                <i class="fa fa-fw fa-bars"></i>
            </button>
        </div>
        <div class="d-flex">
            @include('admin.includes._fragments._theme-switcher')
            <div class="dropdown d-inline-block">
                <button type="button" class="btn header-item noti-icon" id="page-header-notifications-dropdown" aria-label="{{pxLang('admin.header','notifications')}}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="bx bx-bell"></i>
                    <span class="badge bg-danger rounded-pill" id="notiCount">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0" aria-labelledby="page-header-notifications-dropdown" style="">
                    <div class="p-3">
                        <div class="row align-items-center">
                            <div class="col">
                                <h5 class="m-0 font-size-16"> {{pxLang('admin.header','notifications')}} </h5>
                            </div>
                            <div class="col-auto">
                                <a href="#!" class="small"> {{pxLang('admin.header','mark_all_read')}}</a>
                            </div>
                        </div>
                    </div>
                    <div  class="" id="notificationBar">
                      <div class="ms-3 text-dark notification-item"> {{pxLang('admin.header','no_notification')}}</div>
                    </div>
                    <div class="p-2 border-top">
                        <div class="d-grid">
                            <a class="btn btn-sm btn-link font-size-14 text-center" href="javascript:void(0)">
                                <i class="bx bx-right-arrow-circle me-1"></i> {{pxLang('admin.header','view_more')}}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="dropdown d-inline-block">
                <button type="button" class="btn header-item" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <img class="rounded-circle header-profile-user" src="{{ getRowImage(Auth::user(),'80X80') }}" alt="{{pxLang('admin.header','avatar_alt')}}">
                    <span class="d-none d-xl-inline-block ms-1 fw-medium font-size-15">{{Auth::user()->name}}</span>
                    <i class="bx bx-chevron-down d-none d-xl-inline-block font-size-15"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                     <a class="dropdown-item" href="{{url('admin/setup/profile-update')}}"><i class="bx bx-user fs-18 align-middle me-1 text-muted"></i> <span class="align-middle"> {{pxLang('admin.header','my_profile')}} </span></a>
                    <a class="dropdown-item" href="{{url('admin/setup/password-update')}}"><i class="bx bx-lock fs-18 align-middle me-1 text-muted"></i> <span class="align-middle"> {{pxLang('admin.header','change_password')}} </span></a>
                    <a class="dropdown-item" href="{{url('admin/logout')}}"><i class="bx bx-log-out-circle fs-18 align-middle me-1 text-muted"></i> <span class="align-middle"> {{pxLang('admin.header','sign_out')}}</span></a>
                </div>
            </div>
        </div>
    </div>
</header>

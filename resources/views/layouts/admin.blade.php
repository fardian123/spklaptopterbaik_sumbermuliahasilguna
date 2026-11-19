@extends('layouts.base')

@section('robots', 'noindex,nofollow')

@section('body')
    <div class="retro-shell">
        {{-- Sidebar: tetap pada layar lebar, offcanvas pada layar sempit --}}
        <div class="retro-sidebar-wrap">
            <div class="offcanvas-lg offcanvas-start retro-offcanvas" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
                <div class="offcanvas-header d-lg-none">
                    <span class="retro-prompt text-white" id="adminSidebarLabel">menu</span>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Tutup menu"></button>
                </div>
                <div class="offcanvas-body p-0">
                    @include('layouts.partials.admin-nav')
                </div>
            </div>
        </div>

        <div class="retro-main">
            <header class="retro-topbar">
                <button class="btn btn-retro btn-retro-ghost d-lg-none" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#adminSidebar"
                        aria-controls="adminSidebar" aria-label="Buka menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="retro-topbar-title">@yield('title')</h1>

                <div class="dropdown ms-auto">
                    <button class="btn btn-retro btn-retro-ghost dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-badge me-1"></i>
                        <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('admin.profile.edit') }}"><i class="bi bi-gear me-2"></i>Profil &amp; kata sandi</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </header>

            <main id="konten" class="retro-content">
                <x-retro.flash />
                @yield('content')
            </main>
        </div>
    </div>
@endsection
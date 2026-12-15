<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@php
    $authUser = auth()->user();
    $isSuperAdmin = $authUser && $authUser->isSuperAdmin();
    $layoutBrand = $isSuperAdmin
        ? \App\Models\SiteSetting::getPlatformBrand()
        : \App\Models\SiteSetting::brandContext($authUser?->tenant_id);
@endphp
<head>
    <title>{{ $layoutBrand['full_name'] ?? 'SuperMart' }} — POS</title>
    @if(!empty($layoutBrand['favicon_url']))
        <link rel="icon" type="image/png" href="{{ $layoutBrand['favicon_url'] }}">
    @endif
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    {{-- Same vendored assets as the main layout so the POS renders identically offline. --}}
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/fonts-embedded.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --text-primary: #0f1e33;
            --accent: #10b981;
            --accent-dark: #059669;
            --navy: #0b1f3a;
            --navy-2: #0e2a4a;
            --border-color: #e3ebf2;
            --bg-app: #f6f8fb;
            --card-shadow: 0 6px 24px rgba(11, 31, 58, 0.05);
        }

        body, html {
            margin: 0;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-app);
            height: 100%;
            color: var(--text-primary);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* POS-only shell: slim navy top bar instead of the sidebar.
           On desktop the shell is exactly one screen tall so the cart
           items area gets every spare pixel; on small screens the page
           scrolls normally. */
        .pos-topbar {
            background:
                radial-gradient(60% 160% at 0% 0%, rgba(16, 185, 129, 0.18) 0%, rgba(16, 185, 129, 0) 55%),
                linear-gradient(90deg, #0B1F3A 0%, #0E2A4A 100%);
            color: #ffffff;
            box-shadow: 0 4px 18px rgba(11, 31, 58, 0.25);
        }

        .pos-topbar .pos-brand-mark {
            width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            font-weight: 800; font-size: 13px; color: #ffffff;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
        }

        .pos-topbar-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 12px; border-radius: 9px; font-size: 12px; font-weight: 700;
            color: #dbe7f3; background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.18); text-decoration: none;
            transition: all .15s ease; white-space: nowrap;
        }
        .pos-topbar-btn:hover { background: rgba(255,255,255,.14); color: #ffffff; }

        .pos-topbar-btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-color: rgba(16,185,129,.6); color: #ffffff;
            box-shadow: 0 4px 12px rgba(16,185,129,.3);
        }
        .pos-topbar-btn-primary:hover { background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #ffffff; }

        .pos-topbar-logout {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 10px; border-radius: 9px; font-size: 12px; font-weight: 700;
            color: #fda4af; background: rgba(244,63,94,.1);
            border: 1px solid rgba(244,63,94,.4); cursor: pointer;
            transition: all .15s ease; white-space: nowrap;
        }
        .pos-topbar-logout:hover { background: rgba(244,63,94,.22); color: #ffffff; }

        /* Short screens: slimmer shell so the cart items list keeps its space */
        @media (min-width: 1024px) and (max-height: 880px) {
            .pos-topbar-inner { padding-top: 5px; padding-bottom: 5px; }
            .pos-topbar .pos-brand-mark { width: 30px; height: 30px; font-size: 11px; }
            .pos-main { padding: 8px; }
        }
    </style>
</head>
<body class="font-sans antialiased">
    <div class="flex flex-col min-h-screen lg:h-screen lg:overflow-hidden">

        {{-- Slim POS top bar (no sidebar on the POS page) --}}
        <header class="pos-topbar shrink-0">
            <div class="pos-topbar-inner flex items-center justify-between gap-3 px-3 py-2 lg:px-4">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="pos-brand-mark">{{ strtoupper(substr($layoutBrand['full_name'] ?? 'SM', 0, 2)) }}</div>
                    <div class="min-w-0 leading-tight hidden sm:block">
                        <div class="font-bold text-sm truncate">{{ $layoutBrand['full_name'] ?? 'SuperMart' }}</div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide" style="color: #6ee7b7;">
                            @if($isSuperAdmin)
                                SaaS Control
                            @elseif(auth()->user()->branch)
                                {{ auth()->user()->branch->name }}
                            @else
                                Point of Sale
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ $isSuperAdmin ? route('admin.dashboard') : url('/dashboard') }}" class="pos-topbar-btn pos-topbar-btn-primary">
                        <i class="fas fa-arrow-left" style="font-size: 10px;"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('pos.history') }}" class="pos-topbar-btn hidden sm:inline-flex">Transactions</a>
                    <a href="{{ route('pos.drafts') }}" class="pos-topbar-btn hidden sm:inline-flex">Drafts</a>

                    <div class="hidden md:flex items-center gap-2 pl-1">
                        @if(auth()->user()->avatarUrl())
                            <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}"
                                 style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;">
                        @else
                            <div class="flex items-center justify-center font-bold text-white"
                                 style="width: 30px; height: 30px; border-radius: 50%; background: linear-gradient(135deg, #10b981 0%, #0E2A4A 130%); font-size: 11px;">
                                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="leading-tight">
                            <div class="font-bold" style="font-size: 12px;">{{ auth()->user()->name }}</div>
                            <div class="uppercase" style="font-size: 9px; color: #6ee7b7; font-weight: 700;">
                                {{ $isSuperAdmin ? 'Super Admin' : auth()->user()->roleLabel() }}
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="pos-topbar-logout" title="Log Out">
                            <i class="fas fa-sign-out-alt" style="font-size: 11px;"></i>
                            <span class="hidden sm:inline">Log Out</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- POS content fills the rest of the screen --}}
        <main class="pos-main flex-1 min-h-0 p-3">
            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    {{-- Alpine is provided by the Vite bundle (resources/js/app.js); no CDN copy needed. --}}
</body>
</html>

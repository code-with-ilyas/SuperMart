<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $brand['full_name'] }}{{ $brand['tagline'] ? ' — ' . $brand['tagline'] : '' }}</title>
    @if(!empty($brand['favicon_url']))
        <link rel="icon" type="image/png" href="{{ $brand['favicon_url'] }}">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', 'Segoe UI', system-ui, sans-serif; color: #0B1F3A; background: #ffffff; }
        .navy-bg { background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%); }
        .slate-bg { background: #F1F5F9; }
        .btn-emerald { background: #10b981; color: #fff; border: none; }
        .btn-emerald:hover { background: #059669; color: #fff; }
        .btn-crimson { background: #E11D2E; color: #fff; border: none; }
        .nav-link-custom { color: #0B1F3A; font-weight: 600; font-size: 14px; text-decoration: none; }
        .nav-link-custom:hover { color: #10b981; }
    </style>
</head>
<body>

    {{-- Top Contact Bar --}}
    <div class="py-2 text-white" style="background: #0B1F3A; font-size: 12px;">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap gap-3">
                @if(!empty($brand['phone']))
                    <a href="tel:{{ $brand['phone_digits'] }}" class="text-white text-decoration-none">
                        <i class="fas fa-phone-alt me-1 text-success"></i> {{ $brand['phone'] }}
                    </a>
                @endif
                @if(!empty($brand['email']))
                    <a href="mailto:{{ $brand['email'] }}" class="text-white text-decoration-none">
                        <i class="fas fa-envelope me-1 text-info"></i> {{ $brand['email'] }}
                    </a>
                @endif
                @if(!empty($brand['address']))
                    <span class="text-white-50"><i class="fas fa-map-marker-alt me-1"></i> {{ $brand['address'] }}</span>
                @endif
            </div>
            <div>
                <span class="badge" style="background: #0E2A4A;">{{ $brand['upper_name'] }}</span>
            </div>
        </div>
    </div>

    {{-- Navbar --}}
    <header class="border-bottom bg-white sticky-top">
        <div class="container py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <a href="{{ $clientSlug ? url('/?client=' . $clientSlug) : url('/') }}" class="text-decoration-none">
                @include('partials.logo', ['brand' => $brand, 'size' => 44])
            </a>

            <nav class="d-flex flex-wrap align-items-center gap-4">
                <a href="#features" class="nav-link-custom">Features</a>
                <a href="#modules" class="nav-link-custom">Modules</a>
                <a href="#plans" class="nav-link-custom">Plans</a>
                @foreach($customSections as $idx => $sec)
                    @if(!empty($sec['nav_label']))
                        <a href="#custom-sec-{{ $idx }}" class="nav-link-custom">{{ $sec['nav_label'] }}</a>
                    @endif
                @endforeach
                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : route('dashboard') }}"
                       class="btn btn-sm fw-bold px-4 py-2 text-white" style="background: #0B1F3A; border-radius: 10px;">
                        Dashboard →
                    </a>
                @else
                    <a href="{{ route('login', $clientSlug ? ['client' => $clientSlug] : []) }}"
                       class="btn btn-sm btn-emerald fw-bold px-4 py-2" style="border-radius: 10px;">
                        <i class="fas fa-sign-in-alt me-1"></i> Portal Login
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    {{-- Hero Section --}}
    <section class="navy-bg text-white py-5">
        <div class="container py-4">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    @if(!empty($settings['hero_badge']))
                        <span class="badge px-3 py-2 mb-3 fw-bold" style="background: rgba(225,29,46,0.9); letter-spacing: 1px;">
                            {{ $settings['hero_badge'] }}
                        </span>
                    @endif
                    <h1 class="fw-bold mb-3 text-white" style="font-size: 40px; line-height: 1.18;">
                        {{ $settings['hero_title'] ?? '' }}
                    </h1>
                    <p class="mb-4" style="font-size: 16px; color: rgba(255,255,255,0.82); line-height: 1.6;">
                        {{ $settings['hero_subtitle'] ?? '' }}
                    </p>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="{{ route('login', $clientSlug ? ['client' => $clientSlug] : []) }}"
                           class="btn btn-emerald btn-lg fw-bold px-4" style="border-radius: 12px;">
                            Launch POS &amp; ERP →
                        </a>
                        @if(!empty($brand['phone']))
                            <a href="tel:{{ $brand['phone_digits'] }}"
                               class="btn btn-outline-light btn-lg fw-semibold px-4" style="border-radius: 12px;">
                                Call {{ $brand['phone'] }}
                            </a>
                        @endif
                    </div>

                    {{-- 3 Quick Stats --}}
                    <div class="row g-3 pt-2">
                        @foreach([1, 2, 3] as $i)
                            <div class="col-4">
                                <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.08);">
                                    <div class="fw-bold" style="font-size: 22px; color: #10b981;">{{ $settings["stat_{$i}_value"] ?? '' }}</div>
                                    <div style="font-size: 11px; color: rgba(255,255,255,0.75);">{{ $settings["stat_{$i}_label"] ?? '' }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="position-relative">
                        @if(!empty($settings['hero_image']))
                            <img src="{{ asset($settings['hero_image']) }}" alt="Hero ERP" class="img-fluid rounded-4 shadow-lg w-100 bg-white p-2">
                        @endif
                        <div class="row g-2 mt-3">
                            @foreach([1, 2] as $i)
                                <div class="col-6">
                                    <div class="p-3 rounded-3 bg-white text-dark shadow-sm">
                                        <div class="fw-bold" style="color: #0B1F3A; font-size: 14px;">{{ $settings["tile_{$i}_title"] ?? '' }}</div>
                                        <div class="text-muted" style="font-size: 12px;">{{ $settings["tile_{$i}_sub"] ?? '' }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 3: 3 Showcase Cards --}}
    <section id="features" class="py-5 slate-bg">
        <div class="container py-3">
            <div class="text-center mb-5">
                <h2 class="fw-bold" style="color: #0B1F3A;">{{ $settings['preview_heading'] ?? '' }}</h2>
            </div>
            <div class="row g-4">
                @foreach([1, 2, 3] as $i)
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                            @if(!empty($settings["showcase_{$i}_image"]))
                                <img src="{{ asset($settings["showcase_{$i}_image"]) }}" class="w-100" style="height: 200px; object-fit: cover;">
                            @endif
                            <div class="card-body p-4">
                                <span class="badge mb-2" style="background: #0B1F3A;">{{ $settings["showcase_{$i}_badge"] ?? '' }}</span>
                                <h5 class="fw-bold" style="color: #0B1F3A;">{{ $settings["showcase_{$i}_title"] ?? '' }}</h5>
                                <p class="text-muted mb-0" style="font-size: 14px;">{{ $settings["showcase_{$i}_desc"] ?? '' }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Section 4: Modules --}}
    <section id="modules" class="py-5 bg-white">
        <div class="container py-3">
            <div class="text-center mb-5">
                <h2 class="fw-bold" style="color: #0B1F3A;">{{ $settings['modules_heading'] ?? '' }}</h2>
            </div>
            <div class="row g-3">
                @foreach($modules as $key => $label)
                    @if(!$tenant || $tenant->hasModule($key))
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 rounded-3 border h-100 d-flex align-items-center gap-2" style="background: #F1F5F9;">
                                <i class="fas fa-check-circle" style="color: #10b981;"></i>
                                <span class="fw-semibold" style="font-size: 13px; color: #0B1F3A;">{{ $label }}</span>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    {{-- Section 4b: Plans --}}
    <section id="plans" class="py-5 slate-bg">
        <div class="container py-3">
            <div class="text-center mb-5">
                <h2 class="fw-bold" style="color: #0B1F3A;">{{ $settings['plans_heading'] ?? '' }}</h2>
            </div>
            <div class="row g-4 justify-content-center">
                <div class="col-md-5">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <span class="badge align-self-start mb-2" style="background: #0E2A4A;">SINGLE BRANCH</span>
                        <h4 class="fw-bold" style="color: #0B1F3A;">Single Store Plan</h4>
                        <p class="text-muted">{{ $settings['single_plan_desc'] ?? '' }}</p>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100 text-white navy-bg">
                        <span class="badge align-self-start mb-2" style="background: #10b981;">MULTI-BRANCH</span>
                        <h4 class="fw-bold text-white">Enterprise Chain Plan</h4>
                        <p style="color: rgba(255,255,255,0.82);">{{ $settings['multi_plan_desc'] ?? '' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 6: Custom Dynamic Sections --}}
    @foreach($customSections as $idx => $sec)
        <section id="custom-sec-{{ $idx }}" class="py-5 {{ $idx % 2 === 0 ? 'bg-white' : 'slate-bg' }}">
            <div class="container py-3">
                <div class="row align-items-center g-4">
                    <div class="col-lg-5">
                        @if(!empty($sec['badge']))
                            <span class="badge mb-2" style="background: #E11D2E;">{{ $sec['badge'] }}</span>
                        @endif
                        <h2 class="fw-bold mb-3" style="color: #0B1F3A;">{{ $sec['title'] ?? '' }}</h2>
                        <p class="text-muted" style="line-height: 1.7;">{{ $sec['description'] ?? '' }}</p>
                    </div>
                    <div class="col-lg-7">
                        @if(!empty($sec['images']))
                            <div class="row g-3">
                                @foreach($sec['images'] as $img)
                                    <div class="col-6">
                                        <img src="{{ asset($img) }}" class="img-fluid rounded-4 shadow-sm w-100" style="height: 180px; object-fit: cover;">
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endforeach

    {{-- Footer --}}
    <footer class="navy-bg text-white py-5">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-4">
            <div>
                <h3 class="fw-bold text-white mb-1">{{ $settings['footer_heading'] ?? '' }}</h3>
                <div style="font-size: 13px; color: rgba(255,255,255,0.75);">
                    © {{ date('Y') }} {{ $brand['footer_title'] }} • {{ $brand['address'] }}
                </div>
            </div>
            <div class="d-flex flex-wrap gap-3">
                @if(!empty($brand['phone']))
                    <a href="tel:{{ $brand['phone_digits'] }}" class="btn btn-emerald fw-semibold">
                        <i class="fas fa-phone me-1"></i> {{ $brand['phone'] }}
                    </a>
                @endif
                @if(!empty($brand['email']))
                    <a href="mailto:{{ $brand['email'] }}" class="btn btn-outline-light fw-semibold">
                        <i class="fas fa-envelope me-1"></i> {{ $brand['email'] }}
                    </a>
                @endif
            </div>
        </div>
    </footer>

</body>
</html>

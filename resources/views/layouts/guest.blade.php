@php
    $clientSlug = trim((string) request()->query('client', ''));
    $clientTenant = $clientSlug !== '' ? \App\Models\Tenant::where('slug', $clientSlug)->first() : null;
    $brand = \App\Models\SiteSetting::brandContext($clientTenant?->id);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Sign In — {{ $brand['full_name'] }}</title>

    @if(!empty($brand['favicon_url']))
        <link rel="icon" type="image/png" href="{{ $brand['favicon_url'] }}" />
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/fonts-embedded.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased overflow-hidden" style="background: #F1F5F9; color: #0B1F3A;">

    <div class="h-dvh flex items-center justify-center p-3 lg:p-4">
        <div class="w-full max-w-6xl max-h-[calc(100dvh-1.5rem)] lg:max-h-[calc(100dvh-2rem)] bg-white rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 border border-slate-200">

            {{-- Left Corporate Navy Brand Panel --}}
            <div class="lg:col-span-5 p-6 lg:p-7 text-white flex flex-col justify-between relative overflow-hidden"
                 style="background: linear-gradient(145deg, #0B1F3A 0%, #0E2A4A 100%);">

                <div>
                    <a href="{{ $clientSlug ? url('/?client=' . $clientSlug) : url('/') }}"
                       class="inline-flex items-center gap-3.5 mb-7 group">
                        @if(!empty($brand['logo_url']))
                            <img src="{{ $brand['logo_url'] }}"
                                 alt="{{ $brand['full_name'] }}"
                                 class="h-12 w-auto max-w-[155px] object-contain rounded-xl bg-white p-1.5 shadow">
                        @else
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center font-bold text-lg shadow"
                                 style="background: #10b981; color: #ffffff;">
                                {{ $brand['initials'] ?? 'SM' }}
                            </div>
                        @endif
                        <div>
                            <div class="font-bold text-lg leading-tight text-white">
                                {{ $brand['name'] }}
                                @if(!empty($brand['accent']))
                                    <span style="color: #4ade80;">{{ $brand['accent'] }}</span>
                                @endif
                            </div>
                            @if(!empty($brand['tagline']))
                                <div class="text-xs text-slate-300 mt-0.5">{{ $brand['tagline'] }}</div>
                            @endif
                        </div>
                    </a>

                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold tracking-wider uppercase mb-4"
                          style="background: rgba(0,166,81,0.2); border: 1px solid rgba(0,166,81,0.45); color: #6ee7b7;">
                        Secure Cloud Portal
                    </span>

                    <h1 class="text-2xl lg:text-3xl font-bold leading-snug text-white mb-3">
                        Retail POS, Inventory &amp; Financial Control
                    </h1>
                    <p class="text-sm leading-relaxed mb-6" style="color: rgba(255,255,255,0.8);">
                        Sign in to manage counter billing, batch expiry alerts, supplier purchases, and real-time profit analytics.
                    </p>

                    <div class="space-y-3 text-xs sm:text-sm">
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0" style="background: rgba(0,166,81,0.22); color: #4ade80;">
                                <i class="fas fa-bolt"></i>
                            </span>
                            <span style="color: rgba(255,255,255,0.92);">Lightning-fast barcode POS &amp; thermal receipts</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0" style="background: rgba(0,166,81,0.22); color: #4ade80;">
                                <i class="fas fa-boxes"></i>
                            </span>
                            <span style="color: rgba(255,255,255,0.92);">Live stock batches, low-stock &amp; expiry tracking</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0" style="background: rgba(0,166,81,0.22); color: #4ade80;">
                                <i class="fas fa-shield-alt"></i>
                            </span>
                            <span style="color: rgba(255,255,255,0.92);">Role-isolated Admin, Cashier &amp; SaaS workspace</span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-5 border-t text-xs space-y-1.5" style="border-color: rgba(255,255,255,0.14); color: rgba(255,255,255,0.78);">
                    @if(!empty($brand['phone']))
                        <div>
                            <i class="fas fa-phone-alt mr-2" style="color: #4ade80;"></i>
                            <a href="tel:{{ $brand['phone_digits'] }}" class="hover:text-white">{{ $brand['phone'] }}</a>
                        </div>
                    @endif
                    @if(!empty($brand['email']))
                        <div>
                            <i class="fas fa-envelope mr-2" style="color: #4ade80;"></i>
                            <a href="mailto:{{ $brand['email'] }}" class="hover:text-white">{{ $brand['email'] }}</a>
                        </div>
                    @endif
                    @if(!empty($brand['address']))
                        <div>
                            <i class="fas fa-map-marker-alt mr-2" style="color: #4ade80;"></i>
                            <span>{{ $brand['address'] }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right Form Panel --}}
            <div class="lg:col-span-7 p-6 lg:p-8 flex flex-col justify-between bg-white overflow-y-auto" style="scrollbar-width: thin;">
                <div>
                    <div class="flex items-center justify-between mb-7">
                        <a href="{{ $clientSlug ? url('/?client=' . $clientSlug) : url('/') }}"
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold border border-slate-200 bg-slate-50 text-[#0B1F3A] hover:bg-[#0B1F3A] hover:text-white hover:border-[#0B1F3A] transition-all shadow-sm">
                            <i class="fas fa-arrow-left text-[11px]"></i>
                            <span>Back to Home</span>
                        </a>
                        <span class="text-[11px] font-bold tracking-wide px-3 py-1.5 rounded-full border border-slate-200"
                              style="background: #F1F5F9; color: #0B1F3A;">
                            {{ $brand['upper_name'] }}
                        </span>
                    </div>

                    {{ $slot }}
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap justify-between items-center gap-2 text-xs text-slate-400">
                    <span>© {{ date('Y') }} {{ $brand['footer_title'] }}</span>
                    <span>Encrypted Session • v2.0</span>
                </div>
            </div>

        </div>
    </div>

</body>
</html>

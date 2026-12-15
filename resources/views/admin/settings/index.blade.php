@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">

    {{-- Pro Studio Header --}}
    <div class="rounded-4 p-3 mb-3 text-white shadow-sm"
         style="background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-2 mb-2 border-bottom"
             style="border-color: rgba(255,255,255,0.14) !important;">
            <div>
                <div class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded-pill mb-2"
                     style="background: rgba(0,166,81,0.18); border: 1px solid rgba(0,166,81,0.4); font-size: 11px; font-weight: 700; letter-spacing: 1.2px; color: #6ee7b7;">
                    <i class="fas fa-palette"></i> WHITE-LABEL CMS STUDIO
                </div>
                <h2 class="fw-bold mb-1 text-white" style="font-size: 19px;">
                    {{ $selectedTenant ? "Branding Studio — {$selectedTenant->name}" : 'Global Default & Platform Branding Studio' }}
                </h2>
                <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.78);">
                    Customize logos, hero banners, showcase cards, contact sync, and unlimited custom sections.
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('admin.tenants.index') }}"
                   class="btn btn-sm fw-semibold text-white px-3 py-2 d-inline-flex align-items-center gap-2"
                   style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.22); border-radius: 10px;">
                    <i class="fas fa-users-cog"></i> Clients
                </a>
                @if($selectedTenant)
                    <a href="{{ route('admin.settings.index') }}"
                       class="btn btn-sm fw-semibold text-white px-3 py-2 d-inline-flex align-items-center gap-2"
                       style="background: #E11D2E; border-radius: 10px;">
                        <i class="fas fa-shield-alt"></i> Super Admin (Global)
                    </a>
                @endif
                <a href="{{ $selectedTenant ? url('/?client=' . $selectedTenant->slug) : url('/') }}"
                   target="_blank"
                   class="btn btn-sm fw-semibold text-white px-3 py-2 d-inline-flex align-items-center gap-2"
                   style="background: #10b981; border-radius: 10px;">
                    <i class="fas fa-external-link-alt"></i> Live Preview
                </a>
            </div>
        </div>

        {{-- Pro Searchable Client Switcher --}}
        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <div class="position-relative"
                     x-data="{
                         open: false,
                         search: '',
                         matches(text) {
                             return this.search.trim() === '' || text.toLowerCase().includes(this.search.trim().toLowerCase());
                         }
                     }"
                     @click.outside="open = false">
                    <label class="form-label text-uppercase fw-bold mb-1" style="font-size: 10px; letter-spacing: 1px; color: #93c5fd;">
                        Select Workspace / Client to Customize
                    </label>
                    <button type="button" @click="open = !open"
                            class="w-100 d-flex justify-content-between align-items-center px-3 py-2 rounded-3 bg-white text-start border-0 shadow-sm"
                            style="color: #0B1F3A;">
                        <div class="d-flex align-items-center gap-2 text-truncate">
                            @if($selectedTenant)
                                <span class="badge" style="background: #0B1F3A;">CLIENT</span>
                                <span class="fw-bold">{{ $selectedTenant->name }}</span>
                                <span class="text-muted small">({{ $selectedTenant->owner_name }} • /?client={{ $selectedTenant->slug }})</span>
                            @else
                                <span class="badge" style="background: #10b981;">GLOBAL</span>
                                <span class="fw-bold">Global Default + Super Admin (Section 0)</span>
                            @endif
                        </div>
                        <i class="fas fa-chevron-down text-muted ms-2" style="font-size: 12px;"></i>
                    </button>

                    {{-- Dropdown Panel with Full Client Details --}}
                    <div x-show="open" x-transition
                         class="position-absolute start-0 end-0 mt-2 bg-white rounded-4 shadow-lg border overflow-hidden"
                         style="z-index: 1060; max-height: 420px; display: none; border-color: #cbd5e1 !important;">
                        <div class="p-2 border-bottom bg-light">
                            <input type="text" x-model="search" placeholder="Search old clients by name, owner, email, phone, or slug..."
                                   class="form-control form-control-sm">
                        </div>

                        <div style="max-height: 350px; overflow-y: auto;">
                            {{-- Global Default Option --}}
                            <a href="{{ route('admin.settings.index') }}"
                               x-show="matches('Global Default Super Admin')"
                               class="d-flex justify-content-between align-items-center p-3 text-decoration-none border-bottom {{ !$tenantId ? 'bg-primary-subtle' : '' }}"
                               style="color: #0B1F3A;">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white"
                                         style="width: 38px; height: 38px; background: #0B1F3A;">
                                        🛡️
                                    </div>
                                    <div>
                                        <div class="fw-bold" style="font-size: 13px;">Global Default + Super Admin (Section 0)</div>
                                        <div class="text-muted" style="font-size: 11px;">Controls Super Admin Panel &amp; Default Public Home / Login</div>
                                    </div>
                                </div>
                                <span class="badge" style="background: #10b981;">DEFAULT</span>
                            </a>

                            {{-- All Existing / Old Clients --}}
                            @foreach($tenants as $t)
                                @php $st = $t->statusLabel(); @endphp
                                <a href="{{ route('admin.settings.index', ['tenant_id' => $t->id]) }}"
                                   x-show="matches('{{ addslashes($t->name . ' ' . $t->owner_name . ' ' . $t->email . ' ' . $t->phone . ' ' . $t->slug) }}')"
                                   class="d-flex justify-content-between align-items-center p-3 text-decoration-none border-bottom {{ $tenantId === $t->id ? 'bg-primary-subtle' : '' }}"
                                   style="color: #0B1F3A;">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white flex-shrink-0"
                                             style="width: 38px; height: 38px; background: #0E2A4A; font-size: 13px;">
                                            {{ strtoupper(substr($t->name, 0, 2)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="fw-bold" style="font-size: 13px;">{{ $t->name }}</span>
                                                <span class="badge" style="background: #F1F5F9; color: #0B1F3A; font-size: 10px;">
                                                    {{ $t->mode === 'multiple' ? 'Multi-Branch' : 'Single Branch' }}
                                                </span>
                                            </div>
                                            <div class="text-muted text-truncate" style="font-size: 11px;">
                                                Owner: {{ $t->owner_name ?? 'N/A' }} • {{ $t->email ?? 'No email' }}
                                                @if($t->phone) • {{ $t->phone }} @endif
                                            </div>
                                            <div class="text-muted" style="font-size: 11px;">
                                                Slug: {{ $t->slug }} • {{ $t->branches_count }} Branches • {{ $t->users_count }} Users • Rs. {{ number_format((float) $t->subscription_amount, 0) }}
                                            </div>
                                        </div>
                                    </div>
                                    <span class="badge flex-shrink-0 ms-2"
                                          style="background: {{ in_array($st, ['LIFETIME', 'ACTIVE']) ? '#dcfce7' : ($st === 'GRACE PERIOD' ? '#fef3c7' : '#fee2e2') }};
                                                 color: {{ in_array($st, ['LIFETIME', 'ACTIVE']) ? '#10b981' : ($st === 'GRACE PERIOD' ? '#b45309' : '#E11D2E') }}; font-size: 10px;">
                                        {{ $st }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Selected Client Quick Summary --}}
            <div class="col-lg-5">
                @if($selectedTenant)
                    @php $selStatus = $selectedTenant->statusLabel(); @endphp
                    <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.10); border: 1px solid rgba(255,255,255,0.18); font-size: 12px;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-white">{{ $selectedTenant->owner_name }}</span>
                            <span class="badge" style="background: {{ in_array($selStatus, ['LIFETIME', 'ACTIVE']) ? '#10b981' : '#E11D2E' }};">
                                {{ $selStatus }}
                            </span>
                        </div>
                        <div style="color: rgba(255,255,255,0.82);">
                            {{ $selectedTenant->email }} @if($selectedTenant->phone) • {{ $selectedTenant->phone }} @endif
                        </div>
                        <div class="mt-1" style="color: #93c5fd;">
                            {{ $selectedTenant->branches_count }} Branches • {{ $selectedTenant->users_count }} Users • {{ $selectedTenant->branchLimitLabel() }}
                        </div>
                    </div>
                @else
                    <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.16); font-size: 12px;">
                        <div class="fw-bold text-white mb-1">Global Platform Mode Active</div>
                        <div style="color: rgba(255,255,255,0.8);">
                            Editing <strong>Section 0 (Super Admin Panel)</strong> and default branding for <strong>{{ $tenants->count() }}</strong> total registered clients.
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Quick-Jump Anchor Pills --}}
    <div class="card border-0 shadow-sm rounded-4 p-2 mb-4 bg-white">
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if(!$tenantId)
                <a href="#sec-0" class="btn btn-sm fw-semibold text-white px-3 py-2" style="background: #0B1F3A; border-radius: 10px;">
                    0. Super Admin Name &amp; Panel
                </a>
            @else
                <a href="{{ route('admin.settings.index') }}#sec-0" class="btn btn-sm fw-semibold text-white px-3 py-2" style="background: #E11D2E; border-radius: 10px;">
                    🛡️ Edit Super Admin Name (Global)
                </a>
            @endif
            <a href="#sec-1" class="btn btn-sm fw-semibold px-3 py-2" style="background: #F1F5F9; color: #0B1F3A; border-radius: 10px;">1. Brand &amp; Contact</a>
            <a href="#sec-2" class="btn btn-sm fw-semibold px-3 py-2" style="background: #F1F5F9; color: #0B1F3A; border-radius: 10px;">2. Hero Banner</a>
            <a href="#sec-3" class="btn btn-sm fw-semibold px-3 py-2" style="background: #F1F5F9; color: #0B1F3A; border-radius: 10px;">3. Showcase Cards</a>
            <a href="#sec-4" class="btn btn-sm fw-semibold px-3 py-2" style="background: #F1F5F9; color: #0B1F3A; border-radius: 10px;">4. Headings &amp; Plans</a>
            <a href="#sec-5" class="btn btn-sm fw-semibold px-3 py-2" style="background: #F1F5F9; color: #0B1F3A; border-radius: 10px;">5. Sidebar Card</a>
            <a href="#sec-6" class="btn btn-sm fw-semibold text-white px-3 py-2" style="background: #10b981; border-radius: 10px;">6. Custom Sections</a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf
        @if($tenantId)
            <input type="hidden" name="tenant_id" value="{{ $tenantId }}">
        @endif

        {{-- SECTION 0: Super Admin Workspace ONLY --}}
        @if(!$tenantId)
            <div id="sec-0" class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">0. Super Admin Name, Logo &amp; Panel Identity (Internal Only)</h5>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info border-0 small mb-3" style="background: #F1F5F9; color: #0B1F3A;">
                        Strictly scoped to the Super Admin sidebar, topbar, browser title/favicon, JSON backups &amp; profile pill. Never shown on public <code>/</code> or <code>/login</code>.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Super Admin Platform Name</label>
                            <input type="text" name="platform_name" value="{{ $settings['platform_name'] ?? '' }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Super Admin Accent (optional)</label>
                            <input type="text" name="platform_accent" value="{{ $settings['platform_accent'] ?? '' }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Super Admin Tagline</label>
                            <input type="text" name="platform_tagline" value="{{ $settings['platform_tagline'] ?? '' }}" class="form-control">
                        </div>
                        @foreach(['platform_logo' => 'Platform Logo', 'platform_favicon' => 'Platform Favicon'] as $field => $label)
                            <div class="col-md-6" x-data="{ preview: '{{ !empty($settings[$field]) ? asset($settings[$field]) : '' }}' }">
                                <label class="form-label fw-semibold small">{{ $label }}</label>
                                <div class="p-3 rounded-3 border bg-light">
                                    <template x-if="preview">
                                        <img :src="preview" class="mb-2 rounded border bg-white p-1" style="max-height: 64px; object-fit: contain;">
                                    </template>
                                    <input type="file" name="{{ $field }}" accept=".jpg,.jpeg,.png,.webp,.svg,.ico"
                                           @change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])"
                                           class="form-control form-control-sm">
                                    <label class="form-check mt-2 small text-danger">
                                        <input type="checkbox" name="clear_{{ $field }}" value="1" class="form-check-input"> Clear {{ $label }}
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- SECTION 1: Brand & Contact Sync --}}
        <div id="sec-1" class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">1. Public / Client Identity &amp; Auto-Synced Contact Panel</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Brand Name</label>
                        <input type="text" name="brand_name" value="{{ $settings['brand_name'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Brand Accent</label>
                        <input type="text" name="brand_accent" value="{{ $settings['brand_accent'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Brand Tagline</label>
                        <input type="text" name="brand_tagline" value="{{ $settings['brand_tagline'] ?? '' }}" class="form-control">
                    </div>
                    @foreach(['brand_logo' => 'Brand Logo', 'brand_favicon' => 'Brand Favicon'] as $field => $label)
                        <div class="col-md-6" x-data="{ preview: '{{ !empty($settings[$field]) ? asset($settings[$field]) : '' }}' }">
                            <label class="form-label fw-semibold small">{{ $label }}</label>
                            <div class="p-3 rounded-3 border bg-light">
                                <template x-if="preview">
                                    <img :src="preview" class="mb-2 rounded border bg-white p-1" style="max-height: 64px; object-fit: contain;">
                                </template>
                                <input type="file" name="{{ $field }}" accept=".jpg,.jpeg,.png,.webp,.svg,.ico"
                                       @change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])"
                                       class="form-control form-control-sm">
                                <label class="form-check mt-2 small text-danger">
                                    <input type="checkbox" name="clear_{{ $field }}" value="1" class="form-check-input"> Clear {{ $label }}
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="p-3 rounded-4 border" style="background: #F1F5F9; border-left: 4px solid #10b981 !important;">
                    <div class="fw-bold mb-2" style="color: #0B1F3A; font-size: 13px;">Auto-Synced Contact Details (Syncs to Home, Login, POS Receipts, PDF Reports &amp; Emails)</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Support Email</label>
                            <input type="email" name="support_email" value="{{ $settings['support_email'] ?? '' }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Support Phone / WhatsApp</label>
                            <input type="text" name="support_phone" value="{{ $settings['support_phone'] ?? '' }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Business Address</label>
                            <input type="text" name="support_address" value="{{ $settings['support_address'] ?? '' }}" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 2: Hero --}}
        <div id="sec-2" class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">2. Hero Section, Stats &amp; Floating Tiles</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Hero Badge</label>
                        <input type="text" name="hero_badge" value="{{ $settings['hero_badge'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold small">Hero Headline</label>
                        <input type="text" name="hero_title" value="{{ $settings['hero_title'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold small">Hero Subtitle</label>
                        <textarea name="hero_subtitle" rows="2" class="form-control">{{ $settings['hero_subtitle'] ?? '' }}</textarea>
                    </div>
                    <div class="col-md-4" x-data="{ preview: '{{ !empty($settings['hero_image']) ? asset($settings['hero_image']) : '' }}' }">
                        <label class="form-label fw-semibold small">Hero Banner Photo</label>
                        <div class="p-2 rounded-3 border bg-light">
                            <template x-if="preview">
                                <img :src="preview" class="mb-2 rounded border bg-white w-100" style="max-height: 90px; object-fit: contain;">
                            </template>
                            <input type="file" name="hero_image" accept=".jpg,.jpeg,.png,.webp,.svg,.ico"
                                   @change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])"
                                   class="form-control form-control-sm">
                            <label class="form-check mt-1 small text-danger">
                                <input type="checkbox" name="clear_hero_image" value="1" class="form-check-input"> Clear Hero Image
                            </label>
                        </div>
                    </div>

                    @foreach([1, 2, 3] as $i)
                        <div class="col-md-2">
                            <label class="form-label fw-semibold small">Stat {{ $i }} Value</label>
                            <input type="text" name="stat_{{ $i }}_value" value="{{ $settings["stat_{$i}_value"] ?? '' }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold small">Stat {{ $i }} Label</label>
                            <input type="text" name="stat_{{ $i }}_label" value="{{ $settings["stat_{$i}_label"] ?? '' }}" class="form-control form-control-sm">
                        </div>
                    @endforeach

                    @foreach([1, 2] as $i)
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Floating Tile {{ $i }} Title</label>
                            <input type="text" name="tile_{{ $i }}_title" value="{{ $settings["tile_{$i}_title"] ?? '' }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Floating Tile {{ $i }} Subtitle</label>
                            <input type="text" name="tile_{{ $i }}_sub" value="{{ $settings["tile_{$i}_sub"] ?? '' }}" class="form-control form-control-sm">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- SECTION 3: 3 Showcase Cards --}}
        <div id="sec-3" class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">3. Three Showcase Photo Cards</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    @foreach([1, 2, 3] as $i)
                        <div class="col-md-4" x-data="{ preview: '{{ !empty($settings["showcase_{$i}_image"]) ? asset($settings["showcase_{$i}_image"]) : '' }}' }">
                            <div class="p-3 rounded-4 border bg-light h-100">
                                <div class="fw-bold mb-2" style="color: #0B1F3A;">Card {{ $i }}</div>
                                <template x-if="preview">
                                    <img :src="preview" class="mb-2 rounded border bg-white w-100" style="height: 110px; object-fit: contain;">
                                </template>
                                <input type="file" name="showcase_{{ $i }}_image" accept=".jpg,.jpeg,.png,.webp,.svg,.ico"
                                       @change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])"
                                       class="form-control form-control-sm mb-2">
                                <label class="form-check mb-2 small text-danger">
                                    <input type="checkbox" name="clear_showcase_{{ $i }}_image" value="1" class="form-check-input"> Clear Photo
                                </label>
                                <input type="text" name="showcase_{{ $i }}_badge" value="{{ $settings["showcase_{$i}_badge"] ?? '' }}" placeholder="Badge" class="form-control form-control-sm mb-2">
                                <input type="text" name="showcase_{{ $i }}_title" value="{{ $settings["showcase_{$i}_title"] ?? '' }}" placeholder="Title" class="form-control form-control-sm mb-2">
                                <textarea name="showcase_{{ $i }}_desc" rows="2" placeholder="Description" class="form-control form-control-sm">{{ $settings["showcase_{$i}_desc"] ?? '' }}</textarea>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- SECTION 4: Headings & Plans --}}
        <div id="sec-4" class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">4. Section Headings &amp; Plans</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Preview Heading</label>
                        <input type="text" name="preview_heading" value="{{ $settings['preview_heading'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Modules Heading</label>
                        <input type="text" name="modules_heading" value="{{ $settings['modules_heading'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Plans Heading</label>
                        <input type="text" name="plans_heading" value="{{ $settings['plans_heading'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Single Plan Description</label>
                        <textarea name="single_plan_desc" rows="2" class="form-control">{{ $settings['single_plan_desc'] ?? '' }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Multi-Branch Plan Description</label>
                        <textarea name="multi_plan_desc" rows="2" class="form-control">{{ $settings['multi_plan_desc'] ?? '' }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Footer CTA Heading</label>
                        <input type="text" name="footer_heading" value="{{ $settings['footer_heading'] ?? '' }}" class="form-control">
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 5: Sidebar Card --}}
        <div id="sec-5" class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">5. Client Dashboard Sidebar Bottom Card</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Card Title</label>
                        <input type="text" name="sidebar_card_title" value="{{ $settings['sidebar_card_title'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Card Subtitle</label>
                        <input type="text" name="sidebar_card_sub" value="{{ $settings['sidebar_card_sub'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-4" x-data="{ preview: '{{ !empty($settings['sidebar_card_image']) ? asset($settings['sidebar_card_image']) : '' }}' }">
                        <label class="form-label fw-semibold small">Card Image</label>
                        <template x-if="preview">
                            <img :src="preview" class="mb-2 rounded border bg-white d-block" style="max-height: 60px; object-fit: contain;">
                        </template>
                        <input type="file" name="sidebar_card_image" accept=".jpg,.jpeg,.png,.webp,.svg,.ico"
                               @change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])"
                               class="form-control form-control-sm">
                        <label class="form-check mt-1 small text-danger">
                            <input type="checkbox" name="clear_sidebar_card_image" value="1" class="form-check-input"> Clear Image
                        </label>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 6: Custom Dynamic Sections --}}
        <div id="sec-6" class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden"
             x-data="{
                 sections: @js($customSections),
                 addSection() {
                     this.sections.push({
                         nav_label: 'New Section',
                         badge: 'FEATURE',
                         title: 'Custom Highlight Title',
                         description: 'Describe this custom feature or showcase block.',
                         images: []
                     });
                 },
                 removeSection(idx) {
                     this.sections.splice(idx, 1);
                 },
                 removeImage(secIdx, imgIdx) {
                     this.sections[secIdx].images.splice(imgIdx, 1);
                 }
             }">
            <div class="card-header py-3 px-4 text-white d-flex justify-content-between align-items-center" style="background: #0B1F3A;">
                <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">6. Unlimited Custom Dynamic Home Sections</h5>
                <button type="button" @click="addSection()" class="btn btn-sm fw-semibold text-white" style="background: #10b981;">
                    + Add Custom Section
                </button>
            </div>
            <div class="card-body p-4">
                <input type="hidden" name="custom_sections_json" :value="JSON.stringify(sections)">

                <template x-if="sections.length === 0">
                    <div class="text-center py-4 text-muted small">No custom sections added yet. Click "+ Add Custom Section" to create one.</div>
                </template>

                <template x-for="(sec, idx) in sections" :key="idx">
                    <div class="p-3 rounded-4 border bg-light mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong style="color: #0B1F3A;" x-text="'Custom Section #' + (idx + 1)"></strong>
                            <button type="button" @click="removeSection(idx)" class="btn btn-sm text-white" style="background: #E11D2E;">Remove</button>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Header Nav Label</label>
                                <input type="text" x-model="sec.nav_label" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Badge</label>
                                <input type="text" x-model="sec.badge" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Section Title</label>
                                <input type="text" x-model="sec.title" class="form-control form-control-sm">
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1">Description</label>
                                <textarea x-model="sec.description" rows="2" class="form-control form-control-sm"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small mb-1">Upload Gallery Photos (Multiple)</label>
                                <input type="file" :name="'custom_section_images[' + idx + '][]'" multiple accept=".jpg,.jpeg,.png,.webp,.svg" class="form-control form-control-sm">
                                <div class="d-flex flex-wrap gap-2 mt-2" x-show="sec.images && sec.images.length">
                                    <template x-for="(img, imgIdx) in sec.images" :key="imgIdx">
                                        <div class="position-relative border rounded bg-white p-1">
                                            <img :src="'/' + img" style="height: 54px; width: 72px; object-fit: cover;">
                                            <button type="button" @click="removeImage(idx, imgIdx)"
                                                    class="btn btn-xs text-white position-absolute top-0 end-0 px-1 py-0"
                                                    style="background: #E11D2E; font-size: 10px;">×</button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="sticky-bottom bg-white p-3 rounded-4 shadow-sm border d-flex justify-content-end mb-4">
            <button type="submit" class="btn fw-bold text-white px-5 py-2" style="background: #10b981; border-radius: 10px;">
                <i class="fas fa-save me-1"></i> Save All Studio Settings
            </button>
        </div>
    </form>
</div>
@endsection

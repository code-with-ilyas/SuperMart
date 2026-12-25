@extends('layouts.app')

@section('content')
<style>
    .pro-checkbox {
        appearance: none;
        -webkit-appearance: none;
        width: 18px;
        height: 18px;
        min-width: 18px;
        border: 2px solid #cbd5e1;
        border-radius: 5px;
        background-color: #ffffff;
        cursor: pointer;
        display: inline-grid;
        place-content: center;
        transition: all 0.15s ease-in-out;
        margin: 0;
    }
    .pro-checkbox:hover {
        border-color: #0B1F3A;
    }
    .pro-checkbox:checked {
        background-color: #0B1F3A !important;
        border-color: #0B1F3A !important;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23ffffff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='m6 10 3 3 6-6'/%3e%3c/svg%3e") !important;
        background-position: center;
        background-repeat: no-repeat;
        background-size: 13px 13px;
    }
    .pro-check-tile {
        border: 1.5px solid #e2e8f0 !important;
        background-color: #ffffff !important;
        transition: all 0.15s ease-in-out;
        cursor: pointer;
        user-select: none;
    }
    .pro-check-tile:hover {
        border-color: #0E2A4A !important;
    }
    .pro-check-tile:has(.pro-checkbox:checked) {
        border-color: #0B1F3A !important;
        background-color: rgba(11, 31, 58, 0.06) !important;
        box-shadow: 0 2px 8px rgba(11, 31, 58, 0.08);
    }
</style>
<div class="container-fluid px-0"
     x-data="{
         showWizard: {{ $errors->any() ? 'true' : 'false' }},
         search: '',
         statusFilter: 'all',
         matches(haystack, status, subType) {
             const q = this.search.trim().toLowerCase();
             const textOk = q === '' || haystack.toLowerCase().includes(q);
             if (!textOk) return false;
             if (this.statusFilter === 'all') return true;
             if (this.statusFilter === 'active') return status === 'ACTIVE' || status === 'LIFETIME' || status === 'GRACE PERIOD';
             if (this.statusFilter === 'suspended') return status === 'SUSPENDED' || status === 'EXPIRED';
             if (this.statusFilter === 'lifetime') return subType === 'lifetime';
             if (this.statusFilter === 'expiring') return subType === 'expiring';
             return true;
         }
     }">

    {{-- Modern Hero Banner --}}
    <div class="rounded-4 p-4 mb-4 text-white shadow-sm"
         style="background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded-pill mb-2"
                     style="background: rgba(0,166,81,0.18); border: 1px solid rgba(0,166,81,0.4); font-size: 11px; font-weight: 700; letter-spacing: 1.2px; color: #6ee7b7;">
                    <i class="fas fa-building"></i> MULTI-TENANT DIRECTORY
                </div>
                <h2 class="fw-bold mb-1 text-white" style="font-size: 26px;">Clients &amp; Subscriptions</h2>
                <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.78);">
                    Onboard white-label supermarkets, enforce branch limits, manage subscriptions, and inspect users in real time.
                </p>
            </div>
            <button type="button" @click="showWizard = !showWizard"
                    class="btn fw-bold text-white px-4 py-2 d-inline-flex align-items-center gap-2 shadow-sm"
                    style="background: #10b981; border-radius: 12px;">
                <i class="fas" :class="showWizard ? 'fa-times' : 'fa-plus-circle'"></i>
                <span x-text="showWizard ? 'Close Onboarding Wizard' : 'Onboard New Client'"></span>
            </button>
        </div>

        {{-- Integrated KPI Strip --}}
        <div class="row g-3 mt-3 pt-3 border-top" style="border-color: rgba(255,255,255,0.14) !important;">
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.08);">
                    <div class="text-uppercase fw-semibold" style="font-size: 10px; color: #93c5fd; letter-spacing: 0.8px;">Total Clients</div>
                    <div class="fw-bold text-white mt-1" style="font-size: 24px;">{{ $stats['total'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.08);">
                    <div class="text-uppercase fw-semibold" style="font-size: 10px; color: #93c5fd; letter-spacing: 0.8px;">Active / Suspended</div>
                    <div class="fw-bold mt-1" style="font-size: 24px;">
                        <span style="color: #4ade80;">{{ $stats['active'] }}</span>
                        <span style="color: rgba(255,255,255,0.4);">/</span>
                        <span style="color: #fb7185;">{{ $stats['suspended'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.08);">
                    <div class="text-uppercase fw-semibold" style="font-size: 10px; color: #93c5fd; letter-spacing: 0.8px;">Single vs Multi-Branch</div>
                    <div class="fw-bold text-white mt-1" style="font-size: 24px;">{{ $stats['single'] }} / {{ $stats['multi'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.08);">
                    <div class="text-uppercase fw-semibold" style="font-size: 10px; color: #93c5fd; letter-spacing: 0.8px;">Lifetime Plans</div>
                    <div class="fw-bold mt-1" style="font-size: 24px; color: #4ade80;">{{ $stats['lifetime'] }}</div>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 4-Section Transactional Onboarding Wizard --}}
    <div x-show="showWizard" x-transition class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-header py-3 px-4 text-white d-flex justify-content-between align-items-center" style="background: #0B1F3A;">
            <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">
                <i class="fas fa-magic me-2 text-success"></i> New Client Onboarding Wizard
            </h5>
            <button type="button" @click="showWizard = false" class="btn btn-sm text-white-50 p-0">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.tenants.store') }}" enctype="multipart/form-data" class="card-body p-4"
              x-data="{
                  mode: '{{ old('mode', 'single') }}',
                  subType: '{{ old('subscription_type', 'lifetime') }}',
                  toggleAll(checked) {
                      this.$el.querySelectorAll('.wizard-module-cb').forEach(cb => cb.checked = checked);
                  }
              }">
            @csrf

            {{-- Section 1 --}}
            <div class="p-3 rounded-4 border mb-3" style="background: #F1F5F9;">
                <div class="fw-bold mb-3 d-flex align-items-center gap-2" style="color: #0B1F3A; font-size: 14px;">
                    <span class="badge rounded-pill" style="background: #0B1F3A;">01</span> Organization &amp; Owner Account
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Company / Mart Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Owner Full Name *</label>
                        <input type="text" name="owner_name" value="{{ old('owner_name') }}" required class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Initial Branch Name *</label>
                        <input type="text" name="branch_name" value="{{ old('branch_name', 'Main Branch') }}" required class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Login Email *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Phone / WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Initial Password *</label>
                        <input type="password" name="password" required class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Owner Photo</label>
                        <input type="file" name="owner_photo" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold small">Shop Address (prints par aayega)</label>
                        <input type="text" name="address" value="{{ old('address') }}" class="form-control" placeholder="e.g. Main Bazaar Road, Lahore">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Shop Logo (prints par aayega)</label>
                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                    </div>
                </div>
            </div>

            {{-- Section 2 & 3 (Two Separate Rows with Primary Checkboxes) --}}
            <div class="p-3 rounded-4 border mb-3" style="background: #F1F5F9;">
                <div class="fw-bold mb-3 d-flex align-items-center gap-2" style="color: #0B1F3A; font-size: 14px;">
                    <span class="badge rounded-pill" style="background: #0E2A4A;">02</span> Access Mode &amp; Branch Limit
                </div>
                <div class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <label class="pro-check-tile d-flex align-items-center gap-2 p-3 rounded-3 w-100"
                               :style="mode === 'single' ? 'border-color: #0B1F3A !important; background: rgba(11,31,58,0.05) !important;' : ''"
                               style="cursor: pointer;">
                            <input type="radio" name="mode" value="single" x-model="mode" class="pro-checkbox" style="accent-color: #0B1F3A;">
                            <div>
                                <div class="fw-bold" style="color: #0B1F3A; font-size: 13px;">Single Branch</div>
                                <div class="text-muted" style="font-size: 11px;">Locked to 1 primary store</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-4">
                        <label class="pro-check-tile d-flex align-items-center gap-2 p-3 rounded-3 w-100"
                               :style="mode === 'multiple' ? 'border-color: #0B1F3A !important; background: rgba(11,31,58,0.05) !important;' : ''"
                               style="cursor: pointer;">
                            <input type="radio" name="mode" value="multiple" x-model="mode" class="pro-checkbox" style="accent-color: #0B1F3A;">
                            <div>
                                <div class="fw-bold" style="color: #0B1F3A; font-size: 13px;">Multiple Branches</div>
                                <div class="text-muted" style="font-size: 11px;">Multi-branch retail chain</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-4" x-show="mode === 'multiple'">
                        <label class="form-label fw-semibold small mb-1" style="color: #0B1F3A;">Max Branch Limit (blank = unlimited)</label>
                        <input type="number" name="branch_limit" value="{{ old('branch_limit') }}" min="1" placeholder="∞" class="form-control bg-white">
                    </div>
                </div>
            </div>

            <div class="p-3 rounded-4 border mb-3" style="background: #F1F5F9;">
                <div class="fw-bold mb-3 d-flex align-items-center gap-2" style="color: #0B1F3A; font-size: 14px;">
                    <span class="badge rounded-pill" style="background: #10b981;">03</span> Subscription Plan &amp; Expiry
                </div>
                <div class="row g-3 align-items-center">
                    <div class="col-md-3">
                        <label class="pro-check-tile d-flex align-items-center gap-2 p-3 rounded-3 w-100"
                               :style="subType === 'lifetime' ? 'border-color: #0B1F3A !important; background: rgba(11,31,58,0.05) !important;' : ''"
                               style="cursor: pointer;">
                            <input type="radio" name="subscription_type" value="lifetime" x-model="subType" class="pro-checkbox" style="accent-color: #0B1F3A;">
                            <div>
                                <div class="fw-bold" style="color: #0B1F3A; font-size: 13px;">Lifetime</div>
                                <div class="text-muted" style="font-size: 11px;">Never expires</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-3">
                        <label class="pro-check-tile d-flex align-items-center gap-2 p-3 rounded-3 w-100"
                               :style="subType === 'expiring' ? 'border-color: #0B1F3A !important; background: rgba(11,31,58,0.05) !important;' : ''"
                               style="cursor: pointer;">
                            <input type="radio" name="subscription_type" value="expiring" x-model="subType" class="pro-checkbox" style="accent-color: #0B1F3A;">
                            <div>
                                <div class="fw-bold" style="color: #0B1F3A; font-size: 13px;">Expiring Plan</div>
                                <div class="text-muted" style="font-size: 11px;">With 7-day grace</div>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small mb-1" style="color: #0B1F3A;">Amount (Rs.)</label>
                        <input type="number" step="0.01" name="subscription_amount" value="{{ old('subscription_amount', 0) }}" class="form-control bg-white">
                    </div>
                    <div class="col-md-2" x-show="subType === 'expiring'">
                        <label class="form-label fw-semibold small mb-1" style="color: #0B1F3A;">Expiry Date</label>
                        <input type="date" name="subscription_expires_at" value="{{ old('subscription_expires_at', now()->addMonth()->format('Y-m-d')) }}" class="form-control bg-white">
                    </div>
                    <div class="col-md-2" x-show="subType === 'expiring'">
                        <label class="form-label fw-semibold small mb-1" style="color: #0B1F3A;">Grace Days</label>
                        <input type="number" name="grace_days" value="{{ old('grace_days', 7) }}" min="0" class="form-control bg-white">
                    </div>
                </div>
            </div>

            {{-- Section 4 --}}
            <div class="p-3 rounded-4 border mb-4" style="background: #F1F5F9;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="fw-bold d-flex align-items-center gap-2" style="color: #0B1F3A; font-size: 14px;">
                        <span class="badge rounded-pill" style="background: #0B1F3A;">04</span> Enabled Modules &amp; Permissions
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button"
                                @click="$el.closest('form').querySelectorAll('.wizard-module-cb').forEach(cb => cb.checked = true)"
                                class="btn btn-sm text-white fw-semibold" style="background: #0B1F3A;">Select All</button>
                        <button type="button"
                                @click="$el.closest('form').querySelectorAll('.wizard-module-cb').forEach(cb => cb.checked = false)"
                                class="btn btn-sm btn-outline-secondary bg-white">Clear All</button>
                    </div>
                </div>
                <div class="row g-2">
                    @foreach($modules as $key => $label)
                        <div class="col-md-3 col-sm-6">
                            <label class="pro-check-tile d-flex align-items-center gap-2 p-2 rounded-3"
                                   style="font-size: 12px; cursor: pointer; border-color: #0B1F3A !important;">
                                <input type="checkbox" name="enabled_modules[]" value="{{ $key }}" checked
                                       class="pro-checkbox wizard-module-cb"
                                       style="accent-color: #0B1F3A;">
                                <span class="fw-medium" style="color: #0B1F3A;">{{ $label }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="text-end">
                <button type="submit" class="btn fw-bold text-white px-5 py-2" style="background: #10b981; border-radius: 10px;">
                    <i class="fas fa-check-circle me-1"></i> Create Client Workspace
                </button>
            </div>
        </form>
    </div>

    {{-- Instant Live Search & Status Pills (NO Filter Button) --}}
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-4 bg-white">
        <div class="row g-3 align-items-center">
            <div class="col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" x-model="search"
                           placeholder=""
                           aria-label="Search clients"
                           class="form-control border-start-0 bg-light fw-medium"
                           style="font-size: 13px;">
                    <button type="button" x-show="search !== ''" @click="search = ''"
                            class="btn btn-light border border-start-0 text-muted">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="col-lg-7 d-flex flex-wrap justify-content-lg-end align-items-center gap-2">
                @foreach([
                    'all' => 'All Clients',
                    'active' => 'Active',
                    'suspended' => 'Suspended / Expired',
                    'lifetime' => 'Lifetime',
                    'expiring' => 'Expiring Plans',
                ] as $pillKey => $pillLabel)
                    <button type="button" @click="statusFilter = '{{ $pillKey }}'"
                            class="btn btn-sm fw-semibold px-3 py-1"
                            :style="statusFilter === '{{ $pillKey }}'
                                ? 'background: #0B1F3A; color: #ffffff; border-radius: 999px;'
                                : 'background: #F1F5F9; color: #0B1F3A; border-radius: 999px;'">
                        {{ $pillLabel }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Pro Section-Wise Client Directory Cards --}}
    @forelse($tenants as $tenant)
        @php
            $st = $tenant->statusLabel();
            $owner = $tenant->users->firstWhere('role', 'admin') ?? $tenant->users->first();
            $avatar = $owner?->avatarUrl();
            $searchText = trim($tenant->name . ' ' . $tenant->slug . ' ' . $tenant->owner_name . ' ' . $tenant->email . ' ' . $tenant->phone . ' ' . $tenant->users->pluck('email')->implode(' ') . ' ' . $tenant->users->pluck('name')->implode(' '));
        @endphp
        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden"
             x-data="{ activeTab: null }"
             x-show="matches(@js($searchText), '{{ $st }}', '{{ $tenant->subscription_type }}')"
             x-transition>

            {{-- Card Header --}}
            <div class="p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3 text-white"
                 style="background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);">
                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-light text-dark">S.No {{ $tenants->firstItem() + $loop->index }}</span>
                    @if($avatar)
                        <img src="{{ $avatar }}" alt="{{ $tenant->owner_name }}" class="rounded-circle object-fit-cover"
                             style="width: 48px; height: 48px; border: 2px solid rgba(255,255,255,0.4);">
                    @else
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                             style="width: 48px; height: 48px; background: rgba(255,255,255,0.16); color: #ffffff; font-size: 16px;">
                            {{ strtoupper(substr($tenant->name, 0, 2)) }}
                        </div>
                    @endif
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="mb-0 fw-bold text-white" style="font-size: 17px;">{{ $tenant->name }}</h5>
                            <span class="badge rounded-pill"
                                  style="background: {{ in_array($st, ['LIFETIME', 'ACTIVE']) ? '#10b981' : ($st === 'GRACE PERIOD' ? '#d97706' : '#E11D2E') }}; font-size: 10px;">
                                {{ $st }}
                            </span>
                        </div>
                        <div class="mt-1" style="font-size: 12px; color: rgba(255,255,255,0.82);">
                            Owner: {{ $tenant->owner_name ?? 'N/A' }} | Email: {{ $tenant->email ?? 'N/A' }} | Slug: {{ $tenant->slug }}
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-1" style="font-size: 11px; color: #93c5fd;">
                            <span>{{ $tenant->branches_count }} {{ $tenant->branches_count === 1 ? 'Branch' : 'Branches' }}</span>
                            <span>•</span>
                            <span>{{ $tenant->users_count }} {{ $tenant->users_count === 1 ? 'User' : 'Users' }}</span>
                            <span>•</span>
                            <span>Rs. {{ number_format((float) $tenant->subscription_amount, 0) }}</span>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.settings.index', ['tenant_id' => $tenant->id]) }}"
                       class="btn btn-sm fw-semibold text-white px-3" style="background: #2563eb; border-radius: 10px;">
                        <i class="fas fa-palette me-1"></i> Branding CMS
                    </a>
                    <form method="POST" action="{{ route('admin.tenants.toggle', $tenant) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm fw-semibold text-white px-3"
                                style="background: {{ $tenant->is_active ? '#E11D2E' : '#10b981' }}; border-radius: 10px;">
                            {{ $tenant->is_active ? 'Suspend' : 'Activate' }}
                        </button>
                    </form>
                </div>
            </div>

            {{-- Card Body Controls (Spread into Two Full-Width Rows with Primary Checkboxes) --}}
            <div class="card-body p-4">

                {{-- ROW 0: Account Details & Branding (name prints har jagah isi se aata hai) --}}
                <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}" enctype="multipart/form-data"
                      class="rounded-4 border overflow-hidden bg-white shadow-sm mb-3">
                    @csrf
                    @method('PATCH')
                    <div class="px-4 py-2 d-flex justify-content-between align-items-center border-bottom" style="background: #F1F5F9;">
                        <span class="fw-bold d-flex align-items-center gap-2" style="color: #0B1F3A; font-size: 13px;">
                            <i class="fas fa-store" style="color: #0B1F3A;"></i> Account Details &amp; Branding
                        </span>
                        <span class="text-muted" style="font-size: 11px;">Ye naam poore software aur prints par aayega</span>
                    </div>
                    <div class="p-3 px-4">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-uppercase mb-1" style="font-size: 10px; color: #64748b;">Company / Mart Name *</label>
                                <input type="text" name="name" value="{{ $tenant->name }}" required class="form-control form-control-sm" style="border-radius: 8px;">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold text-uppercase mb-1" style="font-size: 10px; color: #64748b;">Owner Name</label>
                                <input type="text" name="owner_name" value="{{ $tenant->owner_name }}" class="form-control form-control-sm" style="border-radius: 8px;">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold text-uppercase mb-1" style="font-size: 10px; color: #64748b;">Phone / WhatsApp</label>
                                <input type="text" name="phone" value="{{ $tenant->phone }}" class="form-control form-control-sm" style="border-radius: 8px;">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-uppercase mb-1" style="font-size: 10px; color: #64748b;">Shop Address</label>
                                <input type="text" name="address" value="{{ $tenant->branding['address'] ?? '' }}" class="form-control form-control-sm" style="border-radius: 8px;">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-uppercase mb-1" style="font-size: 10px; color: #64748b;">Shop Logo</label>
                                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm" style="border-radius: 8px;">
                            </div>
                            <div class="col-md-4 d-flex align-items-center gap-3">
                                @if(!empty($tenant->branding['logo']))
                                    <img src="{{ asset($tenant->branding['logo']) }}" alt="Logo" style="height: 36px; border-radius: 6px; border: 1px solid #e2e8f0;">
                                    <label class="d-flex align-items-center gap-1 mb-0" style="font-size: 12px; cursor: pointer;">
                                        <input type="checkbox" name="remove_logo" value="1" class="pro-checkbox" style="accent-color: #E11D2E;"> Logo hatayen
                                    </label>
                                @else
                                    <span class="text-muted" style="font-size: 12px;">Logo set nahi hai</span>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-sm text-white w-100 fw-semibold py-2" style="background: #0B1F3A; border-radius: 8px;">
                                    <i class="fas fa-save me-1"></i> Save Account &amp; Branding
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                {{-- ROW 1: Access Mode & Branch Limit --}}
                <form method="POST" action="{{ route('admin.tenants.mode', $tenant) }}"
                      x-data="{ cardMode: '{{ $tenant->mode }}' }"
                      class="rounded-4 border overflow-hidden bg-white shadow-sm mb-3">
                    @csrf
                    @method('PATCH')
                    <div class="px-4 py-2 d-flex justify-content-between align-items-center border-bottom" style="background: #F1F5F9;">
                        <span class="fw-bold d-flex align-items-center gap-2" style="color: #0B1F3A; font-size: 13px;">
                            <i class="fas fa-code-branch" style="color: #0B1F3A;"></i> Access Mode &amp; Branch Limit
                        </span>
                        <span class="badge rounded-pill" style="background: #0B1F3A; font-size: 11px;">
                            {{ $tenant->branchLimitLabel() }}
                        </span>
                    </div>
                    <div class="p-3 px-4">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-4">
                                <label class="pro-check-tile d-flex align-items-center gap-2 p-2 px-3 rounded-3 w-100"
                                       :style="cardMode === 'single' ? 'border-color: #0B1F3A !important; background: rgba(11,31,58,0.06);' : 'background: #ffffff;'"
                                       style="cursor: pointer;">
                                    <input type="radio" name="mode" value="single" x-model="cardMode"
                                           class="pro-checkbox" style="accent-color: #0B1F3A;">
                                    <div>
                                        <div class="fw-bold" style="color: #0B1F3A; font-size: 13px;">Single Branch</div>
                                        <div class="text-muted" style="font-size: 11px;">1 Store Only</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label class="pro-check-tile d-flex align-items-center gap-2 p-2 px-3 rounded-3 w-100"
                                       :style="cardMode === 'multiple' ? 'border-color: #0B1F3A !important; background: rgba(11,31,58,0.06);' : 'background: #ffffff;'"
                                       style="cursor: pointer;">
                                    <input type="radio" name="mode" value="multiple" x-model="cardMode"
                                           class="pro-checkbox" style="accent-color: #0B1F3A;">
                                    <div>
                                        <div class="fw-bold" style="color: #0B1F3A; font-size: 13px;">Multiple Branches</div>
                                        <div class="text-muted" style="font-size: 11px;">Multi-Store Chain</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold text-uppercase mb-1" style="font-size: 10px; color: #64748b;">Max Limit</label>
                                <input type="number" name="branch_limit"
                                       value="{{ $tenant->mode === 'single' ? 1 : $tenant->branch_limit }}"
                                       :disabled="cardMode === 'single'"
                                       min="1" placeholder="∞"
                                       class="form-control form-control-sm"
                                       :class="cardMode === 'single' ? 'bg-light text-muted' : ''"
                                       style="border-radius: 8px;">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label d-none d-md-block mb-1" style="font-size: 10px;">&nbsp;</label>
                                <button type="submit" class="btn btn-sm text-white w-100 fw-semibold py-2"
                                        style="background: #0B1F3A; border-radius: 8px;">
                                    <i class="fas fa-save me-1"></i> Save Mode
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                {{-- ROW 2: Subscription Plan & Expiry --}}
                <form method="POST" action="{{ route('admin.tenants.subscription', $tenant) }}"
                      x-data="{ cardSub: '{{ $tenant->subscription_type }}' }"
                      class="rounded-4 border overflow-hidden bg-white shadow-sm mb-3">
                    @csrf
                    @method('PATCH')
                    <div class="px-4 py-2 d-flex justify-content-between align-items-center border-bottom" style="background: #F1F5F9;">
                        <span class="fw-bold d-flex align-items-center gap-2" style="color: #0B1F3A; font-size: 13px;">
                            <i class="fas fa-credit-card" style="color: #10b981;"></i> Subscription Plan &amp; Expiry
                        </span>
                        <span class="badge rounded-pill" style="background: {{ $tenant->isLifetime() ? '#10b981' : '#0E2A4A' }}; font-size: 11px;">
                            {{ $tenant->isLifetime() ? 'Lifetime Access' : ($tenant->subscription_expires_at ? 'Expires ' . $tenant->subscription_expires_at->format('d M Y') : 'Expiring Plan') }}
                        </span>
                    </div>
                    <div class="p-3 px-4">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-3">
                                <label class="pro-check-tile d-flex align-items-center gap-2 p-2 px-3 rounded-3 w-100"
                                       :style="cardSub === 'lifetime' ? 'border-color: #0B1F3A !important; background: rgba(11,31,58,0.06);' : 'background: #ffffff;'"
                                       style="cursor: pointer;">
                                    <input type="radio" name="subscription_type" value="lifetime" x-model="cardSub"
                                           class="pro-checkbox" style="accent-color: #0B1F3A;">
                                    <div>
                                        <div class="fw-bold" style="color: #0B1F3A; font-size: 13px;">Lifetime</div>
                                        <div class="text-muted" style="font-size: 11px;">No expiry</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-3">
                                <label class="pro-check-tile d-flex align-items-center gap-2 p-2 px-3 rounded-3 w-100"
                                       :style="cardSub === 'expiring' ? 'border-color: #0B1F3A !important; background: rgba(11,31,58,0.06);' : 'background: #ffffff;'"
                                       style="cursor: pointer;">
                                    <input type="radio" name="subscription_type" value="expiring" x-model="cardSub"
                                           class="pro-checkbox" style="accent-color: #0B1F3A;">
                                    <div>
                                        <div class="fw-bold" style="color: #0B1F3A; font-size: 13px;">Expiring Plan</div>
                                        <div class="text-muted" style="font-size: 11px;">7-day grace</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold text-uppercase mb-1" style="font-size: 10px; color: #64748b;">Amount</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted">Rs.</span>
                                    <input type="number" step="0.01" name="subscription_amount"
                                           value="{{ $tenant->subscription_amount }}"
                                           class="form-control">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold text-uppercase mb-1" style="font-size: 10px; color: #64748b;">Expires At</label>
                                <input type="date" name="subscription_expires_at"
                                       value="{{ $tenant->subscription_expires_at?->format('Y-m-d') }}"
                                       :disabled="cardSub === 'lifetime'"
                                       class="form-control form-control-sm"
                                       :class="cardSub === 'lifetime' ? 'bg-light text-muted' : ''"
                                       style="border-radius: 8px;">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label d-none d-md-block mb-1" style="font-size: 10px;">&nbsp;</label>
                                <button type="submit" class="btn btn-sm text-white w-100 fw-semibold py-2"
                                        style="background: #10b981; border-radius: 8px;">
                                    <i class="fas fa-sync-alt me-1"></i> Update Plan
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                {{-- Clean Separated Action Tabs: Assigned Modules vs Users & Branches --}}
                @php
                    $assignedCount = $tenant->enabled_modules === null ? count($modules) : count($tenant->enabled_modules);
                @endphp
                <div class="mt-3 pt-3 border-top d-flex flex-wrap gap-2">
                    <button type="button" @click="activeTab = activeTab === 'modules' ? null : 'modules'"
                            class="btn btn-sm fw-semibold px-3 py-2"
                            :style="activeTab === 'modules'
                                ? 'background: #0B1F3A; color: #ffffff; border-radius: 10px;'
                                : 'background: #F1F5F9; color: #0B1F3A; border-radius: 10px;'">
                        <i class="fas fa-cubes me-1"></i>
                        Assigned Modules ({{ $assignedCount }} / {{ count($modules) }})
                    </button>

                    <button type="button" @click="activeTab = activeTab === 'users' ? null : 'users'"
                            class="btn btn-sm fw-semibold px-3 py-2"
                            :style="activeTab === 'users'
                                ? 'background: #0E2A4A; color: #ffffff; border-radius: 10px;'
                                : 'background: #F1F5F9; color: #0B1F3A; border-radius: 10px;'">
                        <i class="fas fa-users me-1"></i>
                        Users &amp; Branches ({{ $tenant->users_count }} Users, {{ $tenant->branches_count }} Branches)
                    </button>
                </div>

                {{-- Pure Text Users & Branches Table --}}
                <div x-show="activeTab === 'users'" x-transition class="mt-3 p-3 rounded-4 border" style="background: #F1F5F9;">
                    <div class="row g-3">
                        <div class="col-lg-8">
                            <div class="fw-bold mb-2" style="color: #0B1F3A; font-size: 13px;">
                                Registered Users ({{ $tenant->users->count() }})
                            </div>
                            <div class="table-responsive bg-white rounded-3 border">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                                    <thead style="background: #0B1F3A; color: #ffffff;">
                                        <tr>
                                            <th class="ps-3 py-2">Name</th>
                                            <th class="py-2">Email</th>
                                            <th class="py-2">Role</th>
                                            <th class="py-2">Branch</th>
                                            <th class="py-2">Joined</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($tenant->users as $u)
                                            <tr>
                                                <td class="ps-3 fw-semibold" style="color: #0B1F3A;">{{ $u->name }}</td>
                                                <td>{{ $u->email }}</td>
                                                <td>{{ ucfirst($u->role) }}</td>
                                                <td>{{ $u->branch?->name ?? 'Unassigned' }}</td>
                                                <td>{{ $u->created_at?->format('d M Y') ?? 'N/A' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-3 text-muted">No users found.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="fw-bold mb-2" style="color: #0B1F3A; font-size: 13px;">
                                Branches ({{ $tenant->branches->count() }})
                            </div>
                            <div class="table-responsive bg-white rounded-3 border">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                                    <thead style="background: #0E2A4A; color: #ffffff;">
                                        <tr>
                                            <th class="ps-3 py-2">Branch</th>
                                            <th class="py-2">Code</th>
                                            <th class="py-2">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($tenant->branches as $b)
                                            <tr>
                                                <td class="ps-3 fw-semibold" style="color: #0B1F3A;">
                                                    {{ $b->name }}{{ $b->is_primary ? ' (Primary)' : '' }}
                                                </td>
                                                <td>{{ $b->code ?? 'N/A' }}</td>
                                                <td>{{ $b->is_active ? 'Active' : 'Inactive' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center py-3 text-muted">No branches found.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Module Permissions Form --}}
                <form x-show="activeTab === 'modules'" x-transition method="POST" action="{{ route('admin.tenants.modules', $tenant) }}"
                      class="mt-3 p-3 rounded-4 border" style="background: #F1F5F9;">
                    @csrf
                    @method('PATCH')
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold" style="color: #0B1F3A;">Assigned &amp; Enabled ERP Modules</span>
                        <div class="d-flex gap-2">
                            <button type="button"
                                    @click="$el.closest('form').querySelectorAll('.tenant-mod-cb').forEach(cb => cb.checked = true)"
                                    class="btn btn-sm text-white fw-semibold" style="background: #0B1F3A;">Select All</button>
                            <button type="button"
                                    @click="$el.closest('form').querySelectorAll('.tenant-mod-cb').forEach(cb => cb.checked = false)"
                                    class="btn btn-sm btn-outline-secondary bg-white">Clear All</button>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        @foreach($modules as $key => $label)
                            <div class="col-md-3 col-sm-6">
                                <label class="pro-check-tile d-flex align-items-center gap-2 p-2 rounded-3"
                                       style="font-size: 12px; cursor: pointer; border-color: {{ $tenant->hasModule($key) ? '#0B1F3A' : '#dee2e6' }} !important;">
                                    <input type="checkbox" name="enabled_modules[]" value="{{ $key }}"
                                           {{ $tenant->hasModule($key) ? 'checked' : '' }}
                                           class="pro-checkbox tenant-mod-cb"
                                           style="accent-color: #0B1F3A;">
                                    <span class="fw-medium" style="color: #0B1F3A;">{{ $label }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-sm text-white fw-semibold px-4" style="background: #0B1F3A; border-radius: 8px;">
                        Save Module Permissions
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
            No client organizations found.
        </div>
    @endforelse
    <div class="mt-4">{{ $tenants->links('pagination::tailwind') }}</div>
</div>
@endsection

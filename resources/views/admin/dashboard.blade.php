@extends('layouts.app')

@section('content')
@php $platformBrand = \App\Models\SiteSetting::getPlatformBrand(); @endphp

<div class="container-fluid px-0">
    {{-- Hero Header --}}
    <div class="rounded-4 p-4 mb-4 text-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3"
         style="background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 1.5px; color: #93c5fd;">
                {{ $platformBrand['upper_name'] }} • SAAS CONTROL CENTER
            </div>
            <h2 class="fw-bold mb-1 text-white" style="font-size: 24px;">Super Admin Dashboard</h2>
            <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.8);">
                Monitor white-label clients, branch limits, subscription lifecycles, and platform backups.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.tenants.index') }}" class="btn btn-sm fw-semibold px-3 py-2 text-white"
               style="background: #10b981; border-radius: 10px;">
                <i class="fas fa-users-cog me-1"></i> Manage Clients
            </a>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-sm fw-semibold px-3 py-2 text-white"
               style="background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.22); border-radius: 10px;">
                <i class="fas fa-palette me-1"></i> Branding Studio
            </a>
            <a href="{{ route('admin.backup') }}" class="btn btn-sm fw-semibold px-3 py-2 text-white"
               style="background: #E11D2E; border-radius: 10px;">
                <i class="fas fa-download me-1"></i> JSON Backup
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4">{{ session('success') }}</div>
    @endif

    {{-- 5 SaaS KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: #ffffff; border-left: 4px solid #0B1F3A !important;">
                <div class="card-body p-3">
                    <div class="text-muted fw-semibold text-uppercase" style="font-size: 11px;">Total Clients</div>
                    <div class="fw-bold mt-1" style="font-size: 26px; color: #0B1F3A;">{{ $totalClients }}</div>
                    <div class="mt-2 d-flex gap-2" style="font-size: 12px;">
                        <span class="badge" style="background: #dcfce7; color: #10b981;">{{ $activeClients }} Active</span>
                        <span class="badge" style="background: #fee2e2; color: #E11D2E;">{{ $suspendedClients }} Suspended</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: #ffffff; border-left: 4px solid #0E2A4A !important;">
                <div class="card-body p-3">
                    <div class="text-muted fw-semibold text-uppercase" style="font-size: 11px;">Deployment Mode</div>
                    <div class="fw-bold mt-1" style="font-size: 26px; color: #0E2A4A;">{{ $singleModeCount }} / {{ $multiModeCount }}</div>
                    <div class="mt-2 text-muted" style="font-size: 12px;">Single vs Multi-Branch</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: #ffffff; border-left: 4px solid #10b981 !important;">
                <div class="card-body p-3">
                    <div class="text-muted fw-semibold text-uppercase" style="font-size: 11px;">Total Branches</div>
                    <div class="fw-bold mt-1" style="font-size: 26px; color: #0B1F3A;">{{ $totalBranches }}</div>
                    <div class="mt-2 text-muted" style="font-size: 12px;">Active Retail Stations</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: #ffffff; border-left: 4px solid #2563eb !important;">
                <div class="card-body p-3">
                    <div class="text-muted fw-semibold text-uppercase" style="font-size: 11px;">Tenant Users</div>
                    <div class="fw-bold mt-1" style="font-size: 26px; color: #0B1F3A;">{{ $totalTenantUsers }}</div>
                    <div class="mt-2 text-muted" style="font-size: 12px;">Client Admins & Cashiers</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: #ffffff; border-left: 4px solid #10b981 !important;">
                <div class="card-body p-3">
                    <div class="text-muted fw-semibold text-uppercase" style="font-size: 11px;">Subscription Revenue</div>
                    <div class="fw-bold mt-1" style="font-size: 24px; color: #10b981;">Rs. {{ number_format($totalRevenue, 0) }}</div>
                    <div class="mt-2 text-muted" style="font-size: 12px;">Total Plan Billing</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Expiring Soon, Grace Period & Expired Alerts Strip --}}
    @if($expiringSoon->isNotEmpty() || $graceClients->isNotEmpty() || $expiredClients->isNotEmpty())
        <div class="row g-3 mb-4">
            @if($graceClients->isNotEmpty())
                <div class="col-md-4">
                    <div class="p-3 rounded-4 border shadow-sm" style="background: #fffbeb; border-color: #fde68a !important;">
                        <div class="fw-bold text-warning-emphasis mb-2" style="font-size: 13px;">
                            <i class="fas fa-hourglass-half me-1"></i> In 7-Day Grace Period ({{ $graceClients->count() }})
                        </div>
                        @foreach($graceClients as $c)
                            <div class="d-flex justify-content-between align-items-center py-1 border-top" style="font-size: 12px;">
                                <span class="fw-semibold">{{ $c->name }}</span>
                                <a href="{{ route('admin.tenants.index', ['q' => $c->slug]) }}" class="text-decoration-none fw-bold" style="color: #0B1F3A;">Renew →</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($expiredClients->isNotEmpty())
                <div class="col-md-4">
                    <div class="p-3 rounded-4 border shadow-sm" style="background: #fef2f2; border-color: #fecaca !important;">
                        <div class="fw-bold mb-2" style="font-size: 13px; color: #E11D2E;">
                            <i class="fas fa-exclamation-triangle me-1"></i> Expired Beyond Grace ({{ $expiredClients->count() }})
                        </div>
                        @foreach($expiredClients as $c)
                            <div class="d-flex justify-content-between align-items-center py-1 border-top" style="font-size: 12px;">
                                <span class="fw-semibold">{{ $c->name }}</span>
                                <a href="{{ route('admin.tenants.index', ['q' => $c->slug]) }}" class="text-decoration-none fw-bold" style="color: #E11D2E;">Manage →</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($expiringSoon->isNotEmpty())
                <div class="col-md-4">
                    <div class="p-3 rounded-4 border shadow-sm" style="background: #eff6ff; border-color: #bfdbfe !important;">
                        <div class="fw-bold mb-2" style="font-size: 13px; color: #0E2A4A;">
                            <i class="fas fa-calendar-alt me-1"></i> Expiring Within 15 Days ({{ $expiringSoon->count() }})
                        </div>
                        @foreach($expiringSoon as $c)
                            <div class="d-flex justify-content-between align-items-center py-1 border-top" style="font-size: 12px;">
                                <span class="fw-semibold">{{ $c->name }} ({{ $c->subscription_expires_at?->format('d M') }})</span>
                                <a href="{{ route('admin.tenants.index', ['q' => $c->slug]) }}" class="text-decoration-none fw-bold" style="color: #0E2A4A;">Renew →</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Recent Registered Clients Table --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center text-white"
             style="background: #0B1F3A;">
            <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">Recent Registered Clients</h5>
            <a href="{{ route('admin.tenants.index') }}" class="btn btn-sm text-white fw-semibold"
               style="background: #0E2A4A; border-radius: 8px; font-size: 12px;">
                View All Clients →
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead style="background: #F1F5F9; color: #0B1F3A;">
                    <tr>
                        <th class="ps-4">Client / Company</th>
                        <th>Mode</th>
                        <th>Branches / Users</th>
                        <th>Plan & Status</th>
                        <th>Revenue</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentTenants as $tenant)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold" style="color: #0B1F3A;">{{ $tenant->name }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ $tenant->owner_name }} • /?client={{ $tenant->slug }}</div>
                            </td>
                            <td>
                                <span class="badge" style="background: #F1F5F9; color: #0B1F3A;">
                                    {{ $tenant->branchLimitLabel() }}
                                </span>
                            </td>
                            <td>{{ $tenant->branches_count }} Branches • {{ $tenant->users_count }} Users</td>
                            <td>
                                @php $st = $tenant->statusLabel(); @endphp
                                <span class="badge"
                                      style="background: {{ in_array($st, ['LIFETIME', 'ACTIVE']) ? '#dcfce7' : ($st === 'GRACE PERIOD' ? '#fef3c7' : '#fee2e2') }};
                                             color: {{ in_array($st, ['LIFETIME', 'ACTIVE']) ? '#10b981' : ($st === 'GRACE PERIOD' ? '#b45309' : '#E11D2E') }};">
                                    {{ $st }}
                                </span>
                            </td>
                            <td class="fw-semibold">Rs. {{ number_format((float) $tenant->subscription_amount, 0) }}</td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex gap-2">
                                    <a href="{{ route('admin.settings.index', ['tenant_id' => $tenant->id]) }}"
                                       class="btn btn-sm fw-semibold text-white"
                                       style="background: #0E2A4A; border-radius: 8px; font-size: 11px;">
                                        CMS
                                    </a>
                                    <form method="POST" action="{{ route('admin.tenants.toggle', $tenant) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm fw-semibold text-white"
                                                style="background: {{ $tenant->is_active ? '#E11D2E' : '#10b981' }}; border-radius: 8px; font-size: 11px;">
                                            {{ $tenant->is_active ? 'Suspend' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No clients registered yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('content')
@php
    $user = auth()->user();
    $isSuper = $user->isSuperAdmin();
    $pillBrand = $isSuper
        ? \App\Models\SiteSetting::getPlatformBrand()
        : \App\Models\SiteSetting::brandContext($user->tenant_id);
@endphp

<div class="container-fluid px-0">
    {{-- Profile Hero Banner --}}
    <div class="rounded-4 p-4 mb-4 text-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3"
         style="background: linear-gradient(135deg, #0A2540 0%, #123A62 100%);">
        <div class="d-flex align-items-center gap-3">
            @if($user->avatarUrl())
                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}"
                     class="rounded-circle object-fit-cover shadow"
                     style="width: 68px; height: 68px; border: 3px solid rgba(255,255,255,0.35);">
            @else
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold shadow"
                     style="width: 68px; height: 68px; background: rgba(255,255,255,0.16); color: #ffffff; font-size: 24px; border: 2px solid rgba(255,255,255,0.3);">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
            @endif
            <div>
                <div class="text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 1.4px; color: #93c5fd;">
                    ACCOUNT &amp; SECURITY SETTINGS
                </div>
                <h2 class="fw-bold mb-1 text-white" style="font-size: 24px;">{{ $user->name }}</h2>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge px-2 py-1" style="background: #00A651; font-size: 11px;">
                        {{ $pillBrand['full_name'] }}
                    </span>
                    <span class="badge px-2 py-1" style="background: rgba(255,255,255,0.16); font-size: 11px;">
                        {{ $isSuper ? 'SUPER ADMIN' : strtoupper($user->role) }}
                    </span>
                    @if($user->branch)
                        <span class="badge px-2 py-1" style="background: rgba(255,255,255,0.12); font-size: 11px;">
                            {{ $user->branch->name }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <a href="{{ $isSuper ? route('admin.dashboard') : route('dashboard') }}"
           class="btn btn-sm fw-semibold text-white px-3 py-2"
           style="background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.22); border-radius: 10px;">
            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    @if(session('status') === 'profile-updated')
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4">
            <i class="fas fa-check-circle me-1"></i> Profile information updated successfully.
        </div>
    @elseif(session('status') === 'password-updated')
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4">
            <i class="fas fa-check-circle me-1"></i> Password updated successfully.
        </div>
    @endif

    {{-- Account & Login Details Strip --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
        <div class="card-header py-2 px-4 text-white d-flex justify-content-between align-items-center" style="background: #0A2540;">
            <span class="fw-bold" style="font-size: 13px;"><i class="fas fa-id-card me-2"></i> Login &amp; Membership Details</span>
            <span class="badge" style="background: #00A651; font-size: 11px;">Joined {{ $user->created_at?->format('F Y') ?? 'N/A' }}</span>
        </div>
        <div class="card-body p-3 px-4" style="background: #F1F5F9;">
            <div class="row g-3" style="font-size: 13px;">
                <div class="col-6 col-md-3">
                    <div class="text-muted small fw-semibold">Date of Joining</div>
                    <div class="fw-bold" style="color: #0A2540;">{{ $user->created_at?->format('d M Y') ?? 'N/A' }}</div>
                    <div class="text-muted" style="font-size: 11px;">{{ $user->created_at?->diffForHumans() }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small fw-semibold">Login Email</div>
                    <div class="fw-bold text-truncate" style="color: #0A2540;">{{ $user->email }}</div>
                    <div style="font-size: 11px; color: {{ $user->email_verified_at ? '#00A651' : '#E11D2E' }};">
                        {{ $user->email_verified_at ? '✓ Verified (' . $user->email_verified_at->format('d M Y') . ')' : 'Unverified' }}
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small fw-semibold">Account Role</div>
                    <div class="fw-bold" style="color: #123A62;">{{ $isSuper ? 'Super Admin' : ucfirst($user->role) }}</div>
                    <div class="text-muted" style="font-size: 11px;">{{ $isSuper ? 'Platform SaaS Control' : ($user->tenant?->name ?? 'Client Workspace') }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small fw-semibold">Last Updated</div>
                    <div class="fw-bold" style="color: #0A2540;">{{ $user->updated_at?->format('d M Y') ?? 'N/A' }}</div>
                    <div class="text-muted" style="font-size: 11px;">{{ $user->updated_at?->format('h:i A') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Left Column: Profile Information --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                <div class="card-header py-3 px-4 text-white" style="background: #0A2540;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">
                        <i class="fas fa-user-edit me-2"></i> Profile Information &amp; Photo
                    </h5>
                </div>
                <div class="card-body p-4">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>
        </div>

        {{-- Right Column: Password & Danger Zone --}}
        <div class="col-lg-6 d-flex flex-column gap-4">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white" style="background: #123A62;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">
                        <i class="fas fa-lock me-2"></i> Update Password
                    </h5>
                </div>
                <div class="card-body p-4">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white" style="background: #E11D2E;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">
                        <i class="fas fa-exclamation-triangle me-2"></i> Danger Zone
                    </h5>
                </div>
                <div class="card-body p-4">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

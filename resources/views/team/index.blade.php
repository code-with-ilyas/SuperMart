@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="page-hero p-4 mb-4 text-white d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 1.4px; color: #7dd3b8;">
                ORGANIZATION WORKSPACE
            </div>
            <h2 class="fw-bold mb-1 text-white" style="font-size: 24px;">Staff, Roles &amp; Branches</h2>
            <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.82);">
                Create your own roles, assign module permissions, and manage staff access ({{ $tenant->branchLimitLabel() }}).
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="badge px-3 py-2" style="background: linear-gradient(135deg,#10b981,#059669); font-size: 12px;">
                {{ $users->total() }} Staff
            </span>
            <span class="badge px-3 py-2" style="background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.25); font-size: 12px;">
                {{ $roles->count() }} Roles • {{ $branches->count() }} {{ $branches->count() === 1 ? 'Branch' : 'Branches' }}
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 mb-4"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 mb-4">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-4">
        {{-- Left column: Add Staff + Create Role --}}
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header py-3 px-4">
                    <h5 class="mb-0 fw-bold" style="font-size: 15px;">
                        <i class="fas fa-user-plus me-2"></i> Add Staff Member
                    </h5>
                </div>
                <form method="POST" action="{{ route('team.users.store') }}" class="card-body p-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Email Address *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="form-control">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Role *</label>
                            <select name="role_id" class="form-select" required>
                                @foreach($roles as $r)
                                    <option value="{{ $r->id }}" @selected(old('role_id') == $r->id || (!old('role_id') && $r->slug === 'cashier'))>{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Branch *</label>
                            <select name="branch_id" class="form-select" required>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Password *</label>
                        <input type="password" name="password" required class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold w-100 py-2">
                        <i class="fas fa-user-check me-1"></i> Create Staff Account
                    </button>
                </form>
            </div>

            {{-- Create Role --}}
            <div class="card mb-4">
                <div class="card-header py-3 px-4">
                    <h5 class="mb-0 fw-bold" style="font-size: 15px;">
                        <i class="fas fa-shield-halved me-2"></i> Create New Role
                    </h5>
                </div>
                <form method="POST" action="{{ route('team.roles.store') }}" class="card-body p-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Role Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="form-control" placeholder="e.g. Store Manager">
                    </div>
                    <label class="form-label fw-semibold small">Module Permissions</label>
                    <div class="row g-2 mb-4">
                        @foreach(\App\Models\TenantRole::PERMISSIONS as $key => $label)
                            <div class="col-6">
                                <label class="d-flex align-items-center gap-2 px-2 py-2 rounded-3 border h-100" style="border-color: #e3ebf2; cursor: pointer; font-size: 12.5px;">
                                    <input type="checkbox" name="permissions[]" value="{{ $key }}" class="form-check-input mt-0" @checked(in_array($key, old('permissions', ['dashboard']), true))>
                                    <span>{{ $label }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-navy fw-semibold w-100 py-2">
                        <i class="fas fa-plus me-1"></i> Create Role
                    </button>
                </form>
            </div>

            {{-- Branches --}}
            <div class="card">
                <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold" style="font-size: 15px;">
                        <i class="fas fa-code-branch me-2"></i> Retail Branches
                    </h5>
                    <span class="badge" style="background: rgba(255,255,255,0.16);">{{ $tenant->branchLimitLabel() }}</span>
                </div>
                <div class="card-body p-4">
                    @if($tenant->isMultiBranch() && ($tenant->branch_limit === null || $branches->count() < $tenant->branch_limit))
                        <form method="POST" action="{{ route('client.branches.store') }}" class="mb-3 pb-3 border-bottom">
                            @csrf
                            <div class="row g-2">
                                <div class="col-8">
                                    <input type="text" name="name" required placeholder="New Branch Name" class="form-control form-control-sm">
                                </div>
                                <div class="col-4">
                                    <button type="submit" class="btn btn-navy btn-sm w-100 fw-semibold">
                                        + Add Branch
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif

                    <div class="list-group list-group-flush">
                        @foreach($branches as $b)
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold" style="color: #0B1F3A; font-size: 13px;">
                                        {{ $b->name }}
                                        @if($b->is_primary)
                                            <span class="badge ms-1" style="background: #10b981; font-size: 10px;">Primary</span>
                                        @endif
                                    </div>
                                    <div class="text-muted" style="font-size: 11px;">Code: {{ $b->code ?? 'MAIN' }}</div>
                                </div>
                                <span class="badge" style="background: {{ $b->is_active ? '#dcfce7' : '#fee2e2' }}; color: {{ $b->is_active ? '#059669' : '#E11D2E' }};">
                                    {{ $b->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Right column: Staff table + Roles --}}
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header py-3 px-4">
                    <h5 class="mb-0 fw-bold" style="font-size: 15px;">
                        <i class="fas fa-users me-2"></i> Team Members
                    </h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th class="ps-4">S.No</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Branch</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $u)
                                <tr>
                                    <td class="ps-4 text-muted">{{ $users->firstItem() + $loop->index }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="d-inline-flex align-items-center justify-content-center fw-bold text-white"
                                                  style="width: 30px; height: 30px; border-radius: 50%; font-size: 11px; background: linear-gradient(135deg,#10b981,#0E2A4A);">
                                                {{ strtoupper(substr($u->name, 0, 2)) }}
                                            </span>
                                            <span class="fw-bold" style="color: #0B1F3A;">{{ $u->name }}</span>
                                        </div>
                                    </td>
                                    <td>{{ $u->email }}</td>
                                    <td>
                                        <span class="badge" style="background: {{ $u->isAdmin() ? '#0B1F3A' : '#e8f7f0' }}; color: {{ $u->isAdmin() ? '#ffffff' : '#059669' }}; border: 1px solid {{ $u->isAdmin() ? '#0B1F3A' : '#a7e8cd' }};">
                                            {{ $u->roleLabel() }}
                                        </span>
                                    </td>
                                    <td>{{ $u->branch?->name ?? 'Unassigned' }}</td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-1 align-items-center">
                                            <button type="button" class="btn btn-sm btn-navy" style="font-size: 11px;"
                                                    data-bs-toggle="collapse" data-bs-target="#editUser{{ $u->id }}" aria-expanded="false">
                                                <i class="fas fa-pen"></i> Edit
                                            </button>
                                            @if($u->id !== auth()->id())
                                                <form method="POST" action="{{ route('team.users.destroy', $u) }}" onsubmit="return confirm('Remove this user?');" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" style="font-size: 11px;">
                                                        Remove
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small">You</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                <tr class="collapse" id="editUser{{ $u->id }}">
                                    <td colspan="6" style="background: #f8fbf9;">
                                        <form method="POST" action="{{ route('team.users.update', $u) }}" class="row g-2 align-items-end py-1">
                                            @csrf
                                            @method('PATCH')
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold small mb-1">Full Name</label>
                                                <input type="text" name="name" value="{{ $u->name }}" required class="form-control form-control-sm">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold small mb-1">Role</label>
                                                <select name="role_id" class="form-select form-select-sm" required>
                                                    @foreach($roles as $r)
                                                        <option value="{{ $r->id }}" @selected($u->role_id === $r->id)>{{ $r->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold small mb-1">Branch</label>
                                                <select name="branch_id" class="form-select form-select-sm" required>
                                                    @foreach($branches as $b)
                                                        <option value="{{ $b->id }}" @selected($u->branch_id === $b->id)>{{ $b->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <button type="submit" class="btn btn-primary btn-sm w-100">Save</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3">{{ $users->links('pagination::tailwind') }}</div>
            </div>

            {{-- Roles list --}}
            <div class="card">
                <div class="card-header py-3 px-4">
                    <h5 class="mb-0 fw-bold" style="font-size: 15px;">
                        <i class="fas fa-shield-halved me-2"></i> Roles &amp; Permissions
                    </h5>
                </div>
                <div class="card-body p-4">
                    @foreach($roles as $r)
                        <div class="border rounded-4 p-3 mb-3" style="border-color: #e3ebf2;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="fw-bold" style="color: #0B1F3A;">{{ $r->name }}</span>
                                    @if($r->is_system)
                                        <span class="badge ms-1" style="background: #eef3f7; color: #4b5b70; border: 1px solid #dbe6ef;">System</span>
                                    @endif
                                    <span class="text-muted small ms-1">{{ $r->users_count }} {{ $r->users_count === 1 ? 'user' : 'users' }}</span>
                                </div>
                                <div class="d-flex gap-1">
                                    @if(!$r->isAdminRole())
                                        <button type="button" class="btn btn-sm btn-navy" style="font-size: 11px;"
                                                data-bs-toggle="collapse" data-bs-target="#editRole{{ $r->id }}" aria-expanded="false">
                                            <i class="fas fa-pen"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('team.roles.destroy', $r) }}" onsubmit="return confirm('Delete role {{ $r->name }}?');" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" style="font-size: 11px;">Delete</button>
                                        </form>
                                    @else
                                        <span class="badge" style="background: #0B1F3A;">Full Access</span>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-2 d-flex flex-wrap gap-1">
                                @forelse($r->permissionList() as $perm)
                                    <span class="badge" style="background: #ecfdf5; color: #059669; border: 1px solid #a7e8cd; font-size: 10.5px;">
                                        {{ \App\Models\TenantRole::PERMISSIONS[$perm] ?? $perm }}
                                    </span>
                                @empty
                                    <span class="text-muted small">No module access</span>
                                @endforelse
                            </div>

                            @if(!$r->isAdminRole())
                                <form method="POST" action="{{ route('team.roles.update', $r) }}" class="collapse mt-3 pt-3 border-top" id="editRole{{ $r->id }}">
                                    @csrf
                                    @method('PATCH')
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small">Role Name *</label>
                                        <input type="text" name="name" value="{{ $r->name }}" required class="form-control form-control-sm">
                                    </div>
                                    <label class="form-label fw-semibold small">Module Permissions</label>
                                    <div class="row g-2 mb-3">
                                        @foreach(\App\Models\TenantRole::PERMISSIONS as $key => $label)
                                            <div class="col-6 col-md-4">
                                                <label class="d-flex align-items-center gap-2 px-2 py-2 rounded-3 border h-100" style="border-color: #e3ebf2; cursor: pointer; font-size: 12px;">
                                                    <input type="checkbox" name="permissions[]" value="{{ $key }}" class="form-check-input mt-0" @checked($r->hasPermission($key))>
                                                    <span>{{ $label }}</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm px-4">Save Role</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

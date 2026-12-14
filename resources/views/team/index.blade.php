@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="rounded-4 p-4 mb-4 text-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3"
         style="background: linear-gradient(135deg, #0A2540 0%, #123A62 100%);">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 1.4px; color: #93c5fd;">
                ORGANIZATION WORKSPACE
            </div>
            <h2 class="fw-bold mb-1 text-white" style="font-size: 24px;">Staff &amp; Branches</h2>
            <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.8);">
                Manage your cashiers, store admins, and retail branches ({{ $tenant->branchLimitLabel() }}).
            </p>
        </div>
        <span class="badge px-3 py-2 rounded-pill" style="background: #00A651; font-size: 12px;">
            {{ $users->count() }} Staff • {{ $branches->count() }} {{ $branches->count() === 1 ? 'Branch' : 'Branches' }}
        </span>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 mb-4">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-4">
        {{-- Add Staff Member --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header py-3 px-4 text-white" style="background: #0A2540;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">
                        <i class="fas fa-user-plus me-2"></i> Add Staff / Cashier
                    </h5>
                </div>
                <form method="POST" action="{{ route('team.users.store') }}" class="card-body p-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Full Name *</label>
                        <input type="text" name="name" required class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Email Address *</label>
                        <input type="email" name="email" required class="form-control">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Role *</label>
                            <select name="role" class="form-select">
                                <option value="cashier">Cashier</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Branch *</label>
                            <select name="branch_id" class="form-select">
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
                    <button type="submit" class="btn fw-semibold text-white w-100 py-2" style="background: #00A651; border-radius: 10px;">
                        Create Staff Account
                    </button>
                </form>
            </div>

            {{-- Add Branch (Multi-Branch Only) --}}
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white d-flex justify-content-between align-items-center" style="background: #123A62;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">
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
                                    <button type="submit" class="btn btn-sm text-white w-100 fw-semibold" style="background: #0A2540;">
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
                                    <div class="fw-bold" style="color: #0A2540; font-size: 13px;">
                                        {{ $b->name }}
                                        @if($b->is_primary)
                                            <span class="badge ms-1" style="background: #00A651; font-size: 10px;">Primary</span>
                                        @endif
                                    </div>
                                    <div class="text-muted" style="font-size: 11px;">Code: {{ $b->code ?? 'MAIN' }}</div>
                                </div>
                                <span class="badge" style="background: {{ $b->is_active ? '#dcfce7' : '#fee2e2' }}; color: {{ $b->is_active ? '#00A651' : '#E11D2E' }};">
                                    {{ $b->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Staff Table --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white" style="background: #0A2540;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">
                        <i class="fas fa-users me-2"></i> Registered Team Members
                    </h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead style="background: #F1F5F9; color: #0A2540;">
                            <tr>
                                <th class="ps-4">Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Branch</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $u)
                                <tr>
                                    <td class="ps-4 fw-bold" style="color: #0A2540;">{{ $u->name }}</td>
                                    <td>{{ $u->email }}</td>
                                    <td>
                                        <span class="badge" style="background: {{ $u->role === 'admin' ? '#0A2540' : '#123A62' }};">
                                            {{ ucfirst($u->role) }}
                                        </span>
                                    </td>
                                    <td>{{ $u->branch?->name ?? 'Unassigned' }}</td>
                                    <td class="text-end pe-4">
                                        @if($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('team.users.destroy', $u) }}" onsubmit="return confirm('Remove this user?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm text-white" style="background: #E11D2E; font-size: 11px;">
                                                    Remove
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted small">You</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

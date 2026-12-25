@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="page-hero p-4 mb-4 text-white d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 1.4px; color: #7dd3b8;">
                BAQAYA OVERVIEW
            </div>
            <h2 class="fw-bold mb-1 text-white" style="font-size: 24px;">Customer Ledger</h2>
            <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.82);">
                Har customer ka baqaya ek jagah — naam ya phone likh kar foran dhoonden.
            </p>
        </div>
        <a href="{{ route('customers.index') }}" class="btn fw-bold px-3 py-2" style="background: #ffffff; color: #0B1F3A; border-radius: 10px;">
            <i class="fas fa-users me-1"></i> All Customers
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card p-4 h-100" style="{{ $totalBaqaya > 0 ? 'background: linear-gradient(135deg,#ffffff,#fff1f2); border-color: #fecdd3;' : '' }}">
                <div class="d-flex align-items-center gap-3">
                    <span class="stat-icon" style="background: {{ $totalBaqaya > 0 ? '#ffe4e6' : '#ecfdf5' }}; color: {{ $totalBaqaya > 0 ? '#e11d48' : '#059669' }};"><i class="fas fa-book-open"></i></span>
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 1px; color: {{ $totalBaqaya > 0 ? '#e11d48' : '#059669' }};">Total Baqaya</div>
                        <div class="fw-bold" style="font-size: 21px; color: {{ $totalBaqaya > 0 ? '#e11d48' : '#0B1F3A' }};">Rs {{ number_format($totalBaqaya, 2) }}</div>
                        @if(($totalAdvance ?? 0) > 0)
                            <div style="font-size: 11.5px; color: #059669;">Advance credit (returns): Rs {{ number_format($totalAdvance, 2) }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <span class="stat-icon" style="background: #fffbeb; color: #d97706;"><i class="fas fa-user-clock"></i></span>
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 1px; color: #d97706;">Customers with Baqaya</div>
                        <div class="fw-bold" style="font-size: 21px; color: #0B1F3A;">{{ $baqayaCount }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <span class="stat-icon" style="background: #eff6ff; color: #2563eb;"><i class="fas fa-users"></i></span>
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 1px; color: #2563eb;">Total Customers</div>
                        <div class="fw-bold" style="font-size: 21px; color: #0B1F3A;">{{ $totalCustomers }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Live search + ledger table --}}
    <div class="stat-card p-0 overflow-hidden"
         x-data="{
            q: '',
            filter: 'all',
            meta: {{ Illuminate\Support\Js::from(collect($rows->items())->map(fn ($r) => ['name' => strtolower($r['name']), 'phone' => strtolower($r['phone']), 'baqaya' => $r['baqaya']])->values()) }},
            match(i) {
                const m = this.meta[i];
                if (this.filter === 'baqaya' && !(m.baqaya > 0)) return false;
                if (this.filter === 'cleared' && m.baqaya > 0) return false;
                const q = this.q.trim().toLowerCase();
                if (!q) return true;
                return m.name.includes(q) || m.phone.includes(q);
            },
            get visible() { return this.meta.filter((m, i) => this.match(i)).length; }
         }">
        <div class="p-4 pb-3">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="position-relative flex-grow-1" style="min-width: 240px;">
                    <i class="fas fa-magnifying-glass position-absolute" style="left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                    <input id="ledger-search" type="search" x-model="q" @keydown.enter.prevent
                           class="form-control form-control-lg"
                           style="padding-left: 42px; border-radius: 12px; border-color: #dbe4ef;"
                           placeholder="Customer ka naam ya phone number likhen…" autocomplete="off" autofocus>
                </div>
                <div class="d-flex gap-2" role="group" aria-label="Ledger filter">
                    <button type="button" data-filter="all" @click="filter = 'all'"
                            class="btn btn-sm fw-bold px-3 py-2 rounded-pill"
                            :class="filter === 'all' ? 'btn-primary' : 'btn-outline-secondary'">All</button>
                    <button type="button" data-filter="baqaya" @click="filter = 'baqaya'"
                            class="btn btn-sm fw-bold px-3 py-2 rounded-pill"
                            :class="filter === 'baqaya' ? 'btn-danger' : 'btn-outline-secondary'">With Baqaya</button>
                    <button type="button" data-filter="cleared" @click="filter = 'cleared'"
                            class="btn btn-sm fw-bold px-3 py-2 rounded-pill"
                            :class="filter === 'cleared' ? 'btn-success' : 'btn-outline-secondary'">Cleared</button>
                </div>
            </div>
            <div class="mt-2" style="font-size: 12.5px; color: #64748b;">
                Showing <span class="fw-bold" style="color: #0B1F3A;">{{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }}</span>
                of {{ $totalCustomers }} {{ $totalCustomers === 1 ? 'customer' : 'customers' }}
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr style="background: #f8fafc;">
                        <th class="ps-4 py-3 text-uppercase" style="font-size: 11px; letter-spacing: 0.8px; color: #64748b;">S.No</th>
                        <th class="py-3 text-uppercase" style="font-size: 11px; letter-spacing: 0.8px; color: #64748b;">Customer</th>
                        <th class="py-3 text-uppercase text-end" style="font-size: 11px; letter-spacing: 0.8px; color: #64748b;">Total Sales</th>
                        <th class="py-3 text-uppercase text-end" style="font-size: 11px; letter-spacing: 0.8px; color: #64748b;">Returns</th>
                        <th class="py-3 text-uppercase text-end" style="font-size: 11px; letter-spacing: 0.8px; color: #64748b;">Received</th>
                        <th class="py-3 text-uppercase text-end" style="font-size: 11px; letter-spacing: 0.8px; color: #64748b;">Baqaya</th>
                        <th class="py-3 text-uppercase" style="font-size: 11px; letter-spacing: 0.8px; color: #64748b;">Last Order</th>
                        <th class="pe-4 py-3 text-uppercase text-center" style="font-size: 11px; letter-spacing: 0.8px; color: #64748b;">Ledger</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr data-row x-show="match({{ $loop->index }})">
                            <td class="ps-4 py-3 text-muted">{{ $rows->firstItem() + $loop->index }}</td>
                            <td class="py-3">
                                <div class="fw-bold" style="color: #0B1F3A; font-size: 14px;">{{ $row['name'] }}</div>
                                <div style="font-size: 12px; color: #94a3b8;">{{ $row['phone'] ?: '—' }} · {{ $row['orders_count'] }} {{ $row['orders_count'] === 1 ? 'order' : 'orders' }}</div>
                            </td>
                            <td class="py-3 text-end" style="font-size: 13.5px; color: #334155;">Rs {{ number_format($row['total_sales'], 2) }}</td>
                            <td class="py-3 text-end" style="font-size: 13.5px; color: #e11d48;">{{ ($row['total_returns'] ?? 0) > 0 ? 'Rs ' . number_format($row['total_returns'], 2) : '—' }}</td>
                            <td class="py-3 text-end" style="font-size: 13.5px; color: #059669;">Rs {{ number_format($row['total_received'], 2) }}</td>
                            <td class="py-3 text-end">
                                @if($row['baqaya'] > 0)
                                    <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #ffe4e6; color: #be123c; font-size: 12.5px;">Rs {{ number_format($row['baqaya'], 2) }}</span>
                                @elseif($row['baqaya'] < 0)
                                    <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #d1fae5; color: #047857; font-size: 12.5px;"><i class="fas fa-piggy-bank me-1"></i>Advance Rs {{ number_format(abs($row['baqaya']), 2) }}</span>
                                @else
                                    <span class="badge rounded-pill px-3 py-2 fw-bold" style="background: #d1fae5; color: #047857; font-size: 12.5px;"><i class="fas fa-check me-1"></i>Cleared</span>
                                @endif
                            </td>
                            <td class="py-3" style="font-size: 13px; color: #64748b;">{{ $row['last_order'] ?? '—' }}</td>
                            <td class="pe-4 py-3 text-center">
                                <a href="{{ $row['ledger_url'] }}" class="btn btn-sm btn-primary fw-bold px-3 py-2" style="border-radius: 9px;">
                                    <i class="fas fa-book-open me-1"></i> View Ledger
                                </a>
                            </td>
                        </tr>
                    @empty
                    @endforelse
                    <tr x-show="visible === 0" x-cloak>
                        <td colspan="8" class="text-center py-5">
                            <div style="font-size: 30px; color: #cbd5e1;"><i class="fas fa-magnifying-glass"></i></div>
                            <div class="fw-bold mt-2" style="color: #0B1F3A;">Koi customer nahi mila</div>
                            <div style="font-size: 13px; color: #94a3b8;">Search ya filter badal kar dobara dekhen.</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $rows->links('pagination::tailwind') }}</div>

</div>
@endsection

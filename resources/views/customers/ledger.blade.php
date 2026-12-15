@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    {{-- Header --}}
    <div class="page-hero p-4 mb-4 text-white d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 1.4px; color: #7dd3b8;">
                CUSTOMER LEDGER (BAQAYA)
            </div>
            <h2 class="fw-bold mb-1 text-white" style="font-size: 24px;">{{ $customer->name }}</h2>
            <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.82);">
                @if($customer->phone) 📞 {{ $customer->phone }} @endif
                @if($customer->email) • ✉️ {{ $customer->email }} @endif
                @if($customer->address) • 📍 {{ $customer->address }} @endif
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('customers.ledger.print', $customer) }}" target="_blank" class="btn fw-bold text-white px-3 py-2" style="background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.3); border-radius: 10px;">
                <i class="fas fa-print me-1"></i> Print Ledger
            </a>
            <a href="{{ route('customer-ledger.index') }}" class="btn fw-bold px-3 py-2" style="background: #ffffff; color: #0B1F3A; border-radius: 10px;">
                <i class="fas fa-arrow-left me-1"></i> Customer Ledger
            </a>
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

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <span class="stat-icon" style="background: #eff6ff; color: #2563eb;"><i class="fas fa-cart-shopping"></i></span>
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 1px; color: #2563eb;">Total Sales</div>
                        <div class="fw-bold" style="font-size: 21px; color: #0B1F3A;">Rs {{ number_format($summary['total_sales'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <span class="stat-icon" style="background: #fff1f2; color: #e11d48;"><i class="fas fa-rotate-left"></i></span>
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 1px; color: #e11d48;">Sale Returns</div>
                        <div class="fw-bold" style="font-size: 21px; color: #0B1F3A;">Rs {{ number_format($summary['total_returns'] ?? 0, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card p-4 h-100">
                <div class="d-flex align-items-center gap-3">
                    <span class="stat-icon" style="background: #ecfdf5; color: #059669;"><i class="fas fa-hand-holding-dollar"></i></span>
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 1px; color: #059669;">Total Received</div>
                        <div class="fw-bold" style="font-size: 21px; color: #0B1F3A;">Rs {{ number_format($summary['total_received'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card p-4 h-100" style="{{ $summary['baqaya'] > 0 ? 'border-color: #fecdd3; background: linear-gradient(135deg,#ffffff,#fff1f2);' : 'border-color: #a7e8cd; background: linear-gradient(135deg,#ffffff,#ecfdf5);' }}">
                <div class="d-flex align-items-center gap-3">
                    <span class="stat-icon" style="background: {{ $summary['baqaya'] > 0 ? '#ffe4e6' : '#d1fae5' }}; color: {{ $summary['baqaya'] > 0 ? '#e11d48' : '#059669' }};"><i class="fas fa-scale-balanced"></i></span>
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size: 10.5px; letter-spacing: 1px; color: {{ $summary['baqaya'] > 0 ? '#e11d48' : '#059669' }};">{{ $summary['baqaya'] < 0 ? 'Advance Credit' : 'Baqaya Due' }}</div>
                        <div class="fw-bold" style="font-size: 21px; color: #0B1F3A;">Rs {{ number_format(abs($summary['baqaya']), 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Ledger Table --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold" style="font-size: 15px;"><i class="fas fa-book-open me-2"></i> Ledger Entries</h5>
                    <span class="badge" style="background: rgba(255,255,255,0.16);">{{ count($entries) }} entries</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th class="ps-4">Date</th>
                                <th>Description</th>
                                <th class="text-end">Debit (Sale)</th>
                                <th class="text-end">Credit (Received)</th>
                                <th class="text-end pe-4">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($entries as $entry)
                                <tr>
                                    <td class="ps-4 text-nowrap">{{ $entry['date']->format('d M Y') }}</td>
                                    <td>
                                        @if($entry['type'] === 'sale')
                                            <span class="badge me-1" style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe;">SALE</span>
                                        @elseif($entry['type'] === 'sale_payment')
                                            <span class="badge me-1" style="background: #ecfdf5; color: #059669; border: 1px solid #a7e8cd;">AT SALE</span>
                                        @elseif($entry['type'] === 'sale_return')
                                            <span class="badge me-1" style="background: #fff1f2; color: #e11d48; border: 1px solid #fecdd3;">RETURN</span>
                                        @else
                                            <span class="badge me-1" style="background: #ecfdf5; color: #059669; border: 1px solid #a7e8cd;">PAYMENT</span>
                                        @endif
                                        {{ $entry['description'] }}
                                        @if($entry['type'] === 'payment' && !empty($entry['payment']->notes))
                                            <div class="text-muted small">{{ $entry['payment']->notes }}</div>
                                        @endif
                                        @if($entry['type'] === 'payment')
                                            <form method="POST" action="{{ route('customers.payments.destroy', [$customer, $entry['payment']]) }}" class="d-inline" onsubmit="return confirm('Ye payment reverse kar dein? Baqaya wapas barh jayega.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-link btn-sm text-danger p-0 ms-2" title="Reverse this payment">Reverse</button>
                                            </form>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold" style="color: #0B1F3A;">{{ $entry['debit'] > 0 ? 'Rs ' . number_format($entry['debit'], 2) : '—' }}</td>
                                    <td class="text-end fw-semibold" style="color: {{ $entry['type'] === 'sale_return' ? '#e11d48' : '#059669' }};">{{ $entry['credit'] > 0 ? 'Rs ' . number_format($entry['credit'], 2) : '—' }}</td>
                                    <td class="text-end pe-4 fw-bold" style="color: {{ $entry['balance'] > 0 ? '#e11d48' : '#059669' }};">Rs {{ number_format(abs($entry['balance']), 2) }}{{ $entry['balance'] < 0 ? ' (Advance)' : '' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5">
                                        <i class="fas fa-book-open fa-2x mb-2 d-block" style="color: #cbd5e1;"></i>
                                        No sales or payments recorded for this customer yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($entries))
                            <tfoot>
                                <tr style="background: #f8fafc;">
                                    <td colspan="2" class="ps-4 fw-bold" style="color: #0B1F3A;">Closing Balance ({{ $summary['baqaya'] < 0 ? 'Advance Credit' : 'Baqaya' }})</td>
                                    <td class="text-end fw-bold">Rs {{ number_format($summary['total_sales'], 2) }}</td>
                                    <td class="text-end fw-bold" style="color: #059669;">Rs {{ number_format($summary['total_received'] + ($summary['total_returns'] ?? 0), 2) }}</td>
                                    <td class="text-end pe-4 fw-bold" style="color: {{ $summary['baqaya'] > 0 ? '#e11d48' : '#059669' }};">Rs {{ number_format(abs($summary['baqaya']), 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        {{-- Receive Payment --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header py-3 px-4">
                    <h5 class="mb-0 fw-bold" style="font-size: 15px;"><i class="fas fa-money-bill-wave me-2"></i> Receive Payment</h5>
                </div>
                <form method="POST" action="{{ route('customers.payments.store', $customer) }}" class="card-body p-4">
                    @csrf
                    @if($summary['baqaya'] > 0)
                        <div class="alert mb-3 py-2 px-3" style="background: #fff1f2; color: #9f1239; font-size: 12.5px;">
                            Outstanding baqaya: <strong>Rs {{ number_format($summary['baqaya'], 2) }}</strong><br>
                            <span class="small">Payment is applied to the oldest unpaid sales first.</span>
                        </div>
                    @elseif($summary['baqaya'] < 0)
                        <div class="alert mb-3 py-2 px-3" style="background: #ecfdf5; color: #065f46; font-size: 12.5px;">
                            <i class="fas fa-piggy-bank me-1"></i> Customer ke paas <strong>Rs {{ number_format(abs($summary['baqaya']), 2) }}</strong> advance credit hai (sale returns se). Agli sale/payment par khud adjust ho jayega.
                        </div>
                    @else
                        <div class="alert mb-3 py-2 px-3" style="background: #ecfdf5; color: #065f46; font-size: 12.5px;">
                            <i class="fas fa-check-circle me-1"></i> No outstanding baqaya — account is clear.
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Amount Received (Rs) *</label>
                        <input type="number" name="amount" step="0.01" min="0.01" max="{{ $summary['baqaya'] }}" value="{{ old('amount') }}" required class="form-control" placeholder="0.00">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Payment Method *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cash" @selected(old('payment_method') === 'cash')>💵 Cash</option>
                            <option value="bank" @selected(old('payment_method') === 'bank')>🏦 Bank Transfer</option>
                            <option value="card" @selected(old('payment_method') === 'card')>💳 Card</option>
                            <option value="other" @selected(old('payment_method') === 'other')>Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Date</label>
                        <input type="date" name="paid_at" value="{{ old('paid_at', now()->format('Y-m-d')) }}" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Reference (optional)</label>
                        <input type="text" name="reference" value="{{ old('reference') }}" class="form-control" placeholder="e.g. Bank slip / cheque no.">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Notes (optional)</label>
                        <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold w-100 py-2" @disabled($summary['baqaya'] <= 0)>
                        <i class="fas fa-check me-1"></i> Receive Payment
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

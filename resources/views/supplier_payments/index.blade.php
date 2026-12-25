@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="rounded-4 p-4 mb-4 text-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3"
         style="background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 1.4px; color: #93c5fd;">
                SUPPLIER LEDGER
            </div>
            <h2 class="fw-bold mb-1 text-white" style="font-size: 24px;">Supplier Payments</h2>
            <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.8);">
                Record and track payments made to suppliers.
            </p>
        </div>
        <span class="badge px-3 py-2 rounded-pill" style="background: #10b981; font-size: 13px;">
            Total Paid: Rs. {{ number_format((float) $totalPaid, 2) }}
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
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">Record Supplier Payment</h5>
                </div>
                <form method="POST" action="{{ route('supplier-payments.store') }}" class="card-body p-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Supplier *</label>
                        <select name="supplier_id" required class="form-select">
                            <option value="">Select Supplier</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Amount (Rs.) *</label>
                            <input type="number" step="0.01" name="amount" required class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Payment Date *</label>
                            <input type="date" name="payment_date" value="{{ now()->format('Y-m-d') }}" required class="form-control">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Cheque">Cheque</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Reference No</label>
                            <input type="text" name="reference_no" class="form-control">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Note</label>
                        <textarea name="note" rows="2" class="form-control"></textarea>
                    </div>
                    <button type="submit" class="btn fw-semibold text-white w-100 py-2" style="background: #10b981; border-radius: 10px;">
                        Save Payment
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">Payment History</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead style="background: #F1F5F9; color: #0B1F3A;">
                            <tr>
                                <th class="ps-4">S.No</th>
                                <th>Date</th>
                                <th>Supplier</th>
                                <th>Method / Ref</th>
                                <th>Amount</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $p)
                                <tr>
                                    <td class="ps-4 text-muted">{{ $payments->firstItem() + $loop->index }}</td>
                                <td class="ps-4">{{ \Carbon\Carbon::parse($p->payment_date)->format('d M Y') }}</td>
                                    <td class="fw-bold" style="color: #0B1F3A;">{{ $p->supplier?->name ?? 'N/A' }}</td>
                                    <td>{{ $p->payment_method ?? 'Cash' }} @if($p->reference_no) • {{ $p->reference_no }} @endif</td>
                                    <td class="fw-bold" style="color: #10b981;">Rs. {{ number_format((float) $p->amount, 2) }}</td>
                                    <td class="text-end pe-4">
                                        <form method="POST" action="{{ route('supplier-payments.destroy', $p) }}" onsubmit="return confirm('Delete this payment?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm text-white" style="background: #E11D2E; font-size: 11px;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No supplier payments recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3">{{ $payments->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection

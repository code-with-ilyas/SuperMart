@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="rounded-4 p-4 mb-4 text-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3"
         style="background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 1.4px; color: #93c5fd;">
                SUPPLIER RETURNS
            </div>
            <h2 class="fw-bold mb-1 text-white" style="font-size: 24px;">Purchase Returns</h2>
            <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.8);">
                Track damaged or excess inventory returned to suppliers.
            </p>
        </div>
        <span class="badge px-3 py-2 rounded-pill" style="background: #E11D2E; font-size: 13px;">
            Total Returned: Rs. {{ number_format((float) $totalReturned, 2) }}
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
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">New Purchase Return</h5>
                </div>
                <form method="POST" action="{{ route('purchase-returns.store') }}" class="card-body p-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Purchase Invoice *</label>
                        <select name="supplier_purchase_id" required class="form-select">
                            <option value="">Select Purchase</option>
                            @foreach($purchases as $pur)
                                <option value="{{ $pur->id }}">#{{ $pur->id }} — {{ $pur->supplier?->name ?? 'Supplier' }} (Rs. {{ number_format((float) $pur->total_amount, 0) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Supplier *</label>
                        <select name="supplier_id" required class="form-select">
                            <option value="">Select Supplier</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Product *</label>
                        <select name="product_id" required class="form-select">
                            <option value="">Select Product</option>
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Qty *</label>
                            <input type="number" name="quantity" min="1" value="1" required class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Unit Price (Rs.) *</label>
                            <input type="number" step="0.01" name="price" required class="form-control">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Return Date *</label>
                            <input type="date" name="return_date" value="{{ now()->format('Y-m-d') }}" required class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Status *</label>
                            <select name="status" class="form-select">
                                <option value="completed">Completed</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Reason</label>
                        <textarea name="reason" rows="2" class="form-control"></textarea>
                    </div>
                    <button type="submit" class="btn fw-semibold text-white w-100 py-2" style="background: #0B1F3A; border-radius: 10px;">
                        Save Purchase Return
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">Purchase Return History</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                        <thead style="background: #F1F5F9; color: #0B1F3A;">
                            <tr>
                                <th class="ps-4">S.No</th>
                                <th>Date</th>
                                <th>Supplier / Product</th>
                                <th>Qty × Price</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($returns as $r)
                                <tr>
                                    <td class="ps-4 text-muted">{{ $returns->firstItem() + $loop->index }}</td>
                                <td class="ps-4">{{ $r->return_date?->format('d M Y') }}</td>
                                    <td>
                                        <div class="fw-bold" style="color: #0B1F3A;">{{ $r->product?->name ?? 'N/A' }}</div>
                                        <div class="text-muted" style="font-size: 11px;">{{ $r->supplier?->name ?? 'N/A' }} • Purchase #{{ $r->supplier_purchase_id }}</div>
                                    </td>
                                    <td>{{ $r->quantity }} × Rs. {{ number_format((float) $r->price, 2) }}</td>
                                    <td class="fw-bold" style="color: #E11D2E;">Rs. {{ number_format((float) $r->total_amount, 2) }}</td>
                                    <td>
                                        <span class="badge" style="background: {{ $r->status === 'completed' ? '#10b981' : '#0E2A4A' }};">
                                            {{ ucfirst($r->status) }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-flex gap-1 justify-content-end">
                                            <a href="{{ route('purchase-returns.edit', $r) }}" class="btn btn-sm text-white" style="background: #0E2A4A; font-size: 11px;">Edit</a>
                                            <form method="POST" action="{{ route('purchase-returns.destroy', $r) }}" onsubmit="return confirm('Delete this return?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm text-white" style="background: #E11D2E; font-size: 11px;">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center py-4 text-muted">No purchase returns recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3">{{ $returns->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="rounded-4 p-4 mb-4 text-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3"
         style="background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);">
        <div>
            <div class="text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 1.4px; color: #93c5fd;">
                SUPPLIER RETURNS
            </div>
            <h2 class="fw-bold mb-1 text-white" style="font-size: 24px;">Edit Purchase Return #{{ $purchaseReturn->id }}</h2>
            <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.8);">
                {{ $purchaseReturn->product?->name ?? 'Product' }} — {{ $purchaseReturn->supplier?->name ?? 'Supplier' }} • Purchase #{{ $purchaseReturn->supplier_purchase_id }}
            </p>
        </div>
        <a href="{{ route('purchase-returns.index') }}" class="btn btn-light fw-semibold px-3 py-2" style="border-radius: 10px; font-size: 13px;">
            ← Back to Purchase Returns
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">Return Details</h5>
                </div>
                <form method="POST" action="{{ route('purchase-returns.update', $purchaseReturn) }}" class="card-body p-4">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Purchase Invoice *</label>
                        <select name="supplier_purchase_id" required class="form-select">
                            <option value="">Select Purchase</option>
                            @foreach($purchases as $pur)
                                <option value="{{ $pur->id }}" {{ (int) old('supplier_purchase_id', $purchaseReturn->supplier_purchase_id) === (int) $pur->id ? 'selected' : '' }}>
                                    #{{ $pur->id }} — {{ $pur->supplier?->name ?? 'Supplier' }} (Rs. {{ number_format((float) $pur->total_amount, 0) }}){{ $pur->isReceived() ? '' : ' — ' . ucfirst($pur->status) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Supplier *</label>
                        <select name="supplier_id" required class="form-select">
                            <option value="">Select Supplier</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ (int) old('supplier_id', $purchaseReturn->supplier_id) === (int) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Product *</label>
                        <select name="product_id" required class="form-select">
                            <option value="">Select Product</option>
                            @foreach($products as $prod)
                                <option value="{{ $prod->id }}" {{ (int) old('product_id', $purchaseReturn->product_id) === (int) $prod->id ? 'selected' : '' }}>{{ $prod->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Qty *</label>
                            <input type="number" name="quantity" min="1" value="{{ old('quantity', $purchaseReturn->quantity) }}" required class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Unit Price (Rs.) *</label>
                            <input type="number" step="0.01" name="price" value="{{ old('price', $purchaseReturn->price) }}" required class="form-control">
                            <div class="form-text" style="font-size: 11px;">Price purchase cost se khud set hota hai.</div>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Return Date *</label>
                            <input type="date" name="return_date" value="{{ old('return_date', $purchaseReturn->return_date?->format('Y-m-d')) }}" required class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Status *</label>
                            <select name="status" class="form-select">
                                <option value="completed" {{ old('status', $purchaseReturn->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                                <option value="pending" {{ old('status', $purchaseReturn->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="cancelled" {{ old('status', $purchaseReturn->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Reason</label>
                        <textarea name="reason" rows="2" class="form-control">{{ old('reason', $purchaseReturn->reason) }}</textarea>
                    </div>
                    <button type="submit" class="btn fw-semibold text-white w-100 py-2" style="background: #10b981; border-radius: 10px;">
                        Update Purchase Return
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header py-3 px-4 text-white" style="background: #0B1F3A;">
                    <h5 class="mb-0 fw-bold text-white" style="font-size: 15px;">Current Return</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-4">
                            <div class="rounded-3 p-3 text-center" style="background: #F1F5F9;">
                                <div class="text-muted" style="font-size: 11px;">PURCHASED QTY</div>
                                <div class="fw-bold" style="font-size: 18px; color: #0B1F3A;">{{ rtrim(rtrim(number_format($purchasedQty, 2), '0'), '.') }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="rounded-3 p-3 text-center" style="background: #FFFBEB;">
                                <div class="text-muted" style="font-size: 11px;">RETURNED (OTHERS)</div>
                                <div class="fw-bold" style="font-size: 18px; color: #B45309;">{{ rtrim(rtrim(number_format($returnedByOthers, 2), '0'), '.') }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="rounded-3 p-3 text-center" style="background: #ECFDF5;">
                                <div class="text-muted" style="font-size: 11px;">MAX RETURNABLE NOW</div>
                                <div class="fw-bold" style="font-size: 18px; color: #059669;">{{ rtrim(rtrim(number_format(max($purchasedQty - $returnedByOthers, 0), 2), '0'), '.') }}</div>
                            </div>
                        </div>
                    </div>
                    <table class="table table-sm align-middle mb-0" style="font-size: 13px;">
                        <tbody>
                            <tr><td class="text-muted ps-0">Product</td><td class="fw-semibold text-end pe-0">{{ $purchaseReturn->product?->name ?? 'N/A' }}</td></tr>
                            <tr><td class="text-muted ps-0">Supplier</td><td class="fw-semibold text-end pe-0">{{ $purchaseReturn->supplier?->name ?? 'N/A' }}</td></tr>
                            <tr><td class="text-muted ps-0">Quantity × Price</td><td class="fw-semibold text-end pe-0">{{ $purchaseReturn->quantity }} × Rs. {{ number_format((float) $purchaseReturn->price, 2) }}</td></tr>
                            <tr><td class="text-muted ps-0">Total</td><td class="fw-bold text-end pe-0" style="color: #E11D2E;">Rs. {{ number_format((float) $purchaseReturn->total_amount, 2) }}</td></tr>
                            <tr><td class="text-muted ps-0">Status</td><td class="text-end pe-0"><span class="badge" style="background: {{ $purchaseReturn->status === 'completed' ? '#10b981' : '#0E2A4A' }};">{{ ucfirst($purchaseReturn->status) }}</span></td></tr>
                            <tr><td class="text-muted ps-0">Return Date</td><td class="fw-semibold text-end pe-0">{{ $purchaseReturn->return_date?->format('d M Y') }}</td></tr>
                        </tbody>
                    </table>
                    <div class="alert border-0 rounded-3 mt-3 mb-0" style="background: #FFFBEB; color: #92400E; font-size: 12.5px;">
                        Update karne par purana stock asar wapas ho kar naya lag jayega, aur supplier ki due bhi khud theek ho jayegi. Jo maal bik chuka hai, us ka return barhaya nahi ja sakta.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

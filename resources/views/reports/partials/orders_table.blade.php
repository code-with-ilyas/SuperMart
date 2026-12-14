<div class="table-responsive">
    <table class="table table-hover align-middle" id="ordersTable">
        <thead class="table-light">
            <tr>
                <th>Order #</th>
                <th>Customer</th>
                <th>Items</th>
                <th class="text-end">Total</th>
                <th>Payment</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
            <tr>
                <td>
                    <span class="fw-semibold">#{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</span>
                </td>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="avatar-sm bg-primary bg-opacity-10 rounded-circle me-2 p-2">
                            <i class="fas fa-user text-primary"></i>
                        </div>
                        <div>
                            <div class="fw-semibold">{{ $order->customer->name ?? 'Walk-In' }}</div>
                            <small class="text-muted">{{ $order->customer->phone ?? 'No phone' }}</small>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="badge bg-info bg-opacity-10 text-info">
                        {{ $order->items->sum('quantity') }} items
                    </span>
                </td>
                <td class="text-end">
                    <span class="fw-bold text-success">Rs {{ number_format($order->total_amount, 0) }}</span>
                </td>
                <td>
                    <span class="badge bg-success bg-opacity-10 text-success">
                        {{ ucfirst($order->payment_method ?? 'Cash') }}
                    </span>
                </td>
                <td>
                    <div class="small">
                        <div>{{ $order->created_at->format('d-m-Y') }}</div>
                        <small class="text-muted">{{ $order->created_at->format('h:i A') }}</small>
                    </div>
                </td>
                <td>
                    <span class="badge {{ $order->total_amount > 5000 ? 'bg-success' : ($order->total_amount > 1000 ? 'bg-warning' : 'bg-secondary') }}">
                        {{ $order->total_amount > 5000 ? 'High' : ($order->total_amount > 1000 ? 'Medium' : 'Low') }}
                    </span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center py-4">
                    <div class="text-muted">
                        <i class="fas fa-inbox fs-2 d-block mb-2"></i>
                        No orders found for the selected criteria
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
        <tfoot class="table-light">
            <tr>
                <th colspan="3" class="text-end">Total:</th>
                <th class="text-end fw-bold">Rs {{ number_format($orders->sum('total_amount'), 0) }}</th>
                <th colspan="3"></th>
            </tr>
        </tfoot>
    </table>
</div>

@if($orders->hasPages())
<div class="d-flex justify-content-between align-items-center mt-3">
    <div class="small text-muted order-count">
        Showing {{ $orders->firstItem() ?? 0 }} to {{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} orders
    </div>
    <div>
        {{ $orders->appends(request()->query())->links('pagination::bootstrap-5') }}
    </div>
</div>
@endif

<style>
    .avatar-sm {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .avatar-sm i {
        font-size: 12px;
    }
    .bg-opacity-10 {
        --bs-bg-opacity: 0.1;
    }
    .table-hover tbody tr {
        transition: background-color 0.2s ease;
    }
    .table-hover tbody tr:hover {
        background-color: rgba(59, 130, 246, 0.04);
    }
</style>
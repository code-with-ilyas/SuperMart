@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">📝 Draft Orders</h1>
            <p class="text-gray-500 mt-1">Saved drafts ready to process or delete</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('pos.history') }}"
                class="bg-white hover:bg-gray-50 text-gray-700 px-5 py-2.5 rounded-xl font-semibold transition flex items-center gap-2 shadow-sm border border-gray-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                View Transactions
            </a>
            <a href="{{ route('pos.index') }}"
                class="bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white px-5 py-2.5 rounded-xl font-semibold transition flex items-center gap-2 shadow-md">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.5 6M17 13l1.5 6M9 21h6"></path>
                </svg>
                Back to POS
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-sm font-semibold text-amber-600 uppercase tracking-wider">Total Drafts</h4>
                <div class="bg-amber-50 rounded-full p-2">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-900">{{ number_format($draftCount ?? 0) }}</p>
            <p class="text-xs text-gray-500 mt-2">Saved Draft Orders</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-200">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-sm font-semibold text-emerald-600 uppercase tracking-wider">Total Draft Value</h4>
                <div class="bg-emerald-50 rounded-full p-2">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-900">RS {{ number_format($totalDraftValue ?? 0, 2) }}</p>
            <p class="text-xs text-gray-500 mt-2">Pending Draft Value</p>
        </div>
    </div>

    <!-- Draft Orders Table -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-200">
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="bg-amber-100 rounded-full p-2">
                        <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">📝 Draft Orders</h3>
                        <p class="text-xs text-amber-600">Loaded drafts are automatically removed from this list</p>
                    </div>
                </div>
                <span class="bg-gray-200 text-gray-700 px-3 py-1 rounded-full text-sm font-bold">Total: {{ $drafts->total() }}</span>
            </div>
        </div>
        <div class="p-6">
            @if($drafts->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Draft #</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Items</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Created</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($drafts as $draft)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">#{{ $draft->id }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $draft->customer->name ?? 'Walk-In' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ count(json_decode($draft->items, true)) }}</td>
                            <td class="px-4 py-3 text-sm font-bold text-amber-600">RS {{ number_format($draft->total, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $draft->created_at->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('pos.index') }}?load_draft={{ $draft->id }}"
                                        class="bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1 shadow-sm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        Load to POS
                                    </a>
                                    <button onclick="deleteDraft({{ $draft->id }})"
                                        class="text-red-600 hover:text-red-700 transition text-xs font-medium flex items-center gap-1 px-2 py-1 rounded-lg hover:bg-red-50">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $drafts->links('pagination::tailwind') }}
            </div>
            @else
            <div class="text-center py-12">
                <svg class="w-16 h-16 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                </svg>
                <p class="text-gray-600 font-semibold text-lg">No draft orders</p>
                <p class="text-gray-400">Save drafts from POS for later processing.</p>
            </div>
            @endif
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function deleteDraft(draftId) {
        Swal.fire({
            title: '⚠️ Delete Draft?',
            text: 'This action cannot be undone!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#eab308',
            cancelButtonColor: '#ef4444',
            background: '#ffffff',
            color: '#111827',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/pos/draft/${draftId}/delete`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: '✅ Deleted!',
                            text: 'Draft order deleted successfully.',
                            confirmButtonColor: '#eab308',
                            background: '#ffffff',
                            color: '#111827',
                            timer: 2000,
                            timerProgressBar: true
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '❌ Error!',
                            text: data.message || 'Error deleting draft.',
                            confirmButtonColor: '#eab308',
                            background: '#ffffff',
                            color: '#111827'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: '❌ Error!',
                        text: 'Error deleting draft. Please try again.',
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
                });
            }
        });
    }
</script>

<style>
    .pagination {
        display: flex;
        gap: 4px;
        flex-wrap: wrap;
        justify-content: center;
    }

    .pagination li {
        list-style: none;
    }

    .pagination li a,
    .pagination li span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 500;
        border-radius: 8px;
        background: #ffffff;
        color: #4b5563;
        text-decoration: none;
        transition: all 0.2s;
        border: 1px solid #e5e7eb;
        min-width: 36px;
    }

    .pagination li.active span {
        background: #eab308;
        color: #ffffff;
        border-color: #eab308;
        font-weight: 600;
    }

    .pagination li a:hover {
        background: #fffbeb;
        color: #ca8a04;
        border-color: #fde68a;
    }

    .pagination li.disabled span {
        opacity: 0.5;
        cursor: not-allowed;
    }
</style>
@endsection
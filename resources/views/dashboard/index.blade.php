@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto p-6">
    <h2 class="text-3xl font-bold mb-8">Dashboard</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">

        <div class="p-5 rounded-xl shadow-lg bg-emerald-600 text-white">
            <p class="text-sm opacity-90">Total Sales Today</p>
            <p class="text-3xl font-bold">PKR  {{ $totalSales }}</p>
        </div>

        <div class="p-5 rounded-xl shadow-lg bg-green-600 text-white">
            <p class="text-sm opacity-90">Total Orders Today</p>
            <p class="text-3xl font-bold">{{ $totalOrders }}</p>
        </div>

        <div class="p-5 rounded-xl shadow-lg bg-yellow-600 !text-white">
            <p class="text-sm opacity-90">Total Products</p>
            <p class="text-3xl font-bold">{{ $totalProducts }}</p>
        </div>

        <div class="p-5 rounded-xl shadow-lg bg-red-600 text-white">
            <p class="text-sm opacity-90">Low Stock Alerts</p>
            <p class="text-3xl font-bold">{{ $lowStockProducts->count() }}</p>
        </div>

    </div>



    @if($lowStockProducts->count())
    <div class="bg-white rounded-xl shadow-lg p-4">
        <h3 class="text-lg font-bold text-red-700 mb-3">
            Low Stock Products
        </h3>

        <table class="w-full border border-gray-300 text-gray-800">
            <thead class="bg-gray-100">
                <tr>
                    <th class="border px-4 py-2">Product</th>
                    <th class="border px-4 py-2 text-center">Quantity</th>
                </tr>
            </thead>
            <tbody>
                @foreach($lowStockProducts as $stock)
                <tr class="text-center hover:bg-red-50">
                    <td class="border px-4 py-2 font-medium">
                        {{ $stock->product->name ?? 'N/A' }}
                    </td>
                    <td class="border px-4 py-2 text-red-600 font-bold">
                        {{ $stock->quantity }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="bg-green-100 text-green-800 p-4 rounded font-semibold">
        ✅ All products are sufficiently stocked.
    </div>
    @endif

</div>
@endsection
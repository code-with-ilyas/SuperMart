@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto px-6 py-10">

    <div class="bg-white shadow-lg rounded-2xl p-6 border border-gray-200">

        <!-- Header -->
        <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="bg-amber-50 rounded-xl p-2.5 border border-amber-100">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 tracking-tight">Edit Customer</h2>
                    <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Update customer profile</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" form="customerForm" 
                        class="group flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                    <svg class="w-3.5 h-3.5 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Update Customer
                </button>
            </div>
        </div>

        <form id="customerForm" action="{{ route('customers.update', $customer->id) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $customer->name) }}"
                       class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm">
                @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}"
                       class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm">
                @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Email</label>
                <input type="email" name="email" value="{{ old('email', $customer->email) }}"
                       class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm">
                @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Address</label>
                <textarea name="address" rows="3"
                          class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm">{{ old('address', $customer->address) }}</textarea>
                @error('address')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

        </form>

    </div>

</div>
@endsection
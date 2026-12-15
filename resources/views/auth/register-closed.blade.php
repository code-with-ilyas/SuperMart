<x-guest-layout>
    <div class="text-center">
        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl" style="background: rgba(16,185,129,.12);">
            <i class="fas fa-lock text-2xl" style="color: #059669;"></i>
        </div>

        <h2 class="text-2xl font-bold tracking-tight" style="color: #0B1F3A;">
            Registration Band Hai
        </h2>
        <p class="text-sm text-slate-500 mt-2 leading-relaxed">
            Is system mein naya account khud nahi banaya ja sakta.
            Account sirf <strong>Super Admin</strong> banata hai — naya account chahiye to un se rabta karen.
        </p>

        <a href="{{ route('login') }}"
           class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-bold text-white transition"
           style="background: linear-gradient(135deg, #10b981, #059669);">
            <i class="fas fa-sign-in-alt"></i> Login par jayen
        </a>

        <p class="text-xs text-slate-400 mt-4">
            Agar aap ka account pehle se bana hua hai to login karen — aap ki shop ka data mehfooz hai.
        </p>
    </div>
</x-guest-layout>

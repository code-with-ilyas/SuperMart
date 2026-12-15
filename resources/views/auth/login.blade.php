<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-bold tracking-tight" style="color: #0B1F3A;">
            Sign in to your account
        </h2>
        <p class="text-sm text-slate-500 mt-1">
            Enter your registered email and password to access your workspace.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" autocomplete="off" id="loginForm" class="space-y-5">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: #0B1F3A;">
                Email Address
            </label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                    <i class="fas fa-envelope text-sm"></i>
                </span>
                <input id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="off"
                    readonly
                    onfocus="this.removeAttribute('readonly');"
                    placeholder="name@company.com"
                    class="block w-full pl-10 pr-4 py-3 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none transition"
                    style="box-shadow: none;" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password with Eye Toggle -->
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-xs font-bold uppercase tracking-wider" style="color: #0B1F3A;">
                    Password
                </label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-semibold hover:underline transition"
                       style="color: #0E2A4A;"
                       href="{{ route('password.request') }}">
                        Forgot password?
                    </a>
                @endif
            </div>

            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                    <i class="fas fa-lock text-sm"></i>
                </span>
                <input id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    readonly
                    onfocus="this.removeAttribute('readonly');"
                    placeholder="••••••••"
                    class="block w-full pl-10 pr-12 py-3 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none transition" />

                <!-- Eye Toggle Button -->
                <button type="button"
                    id="togglePassword"
                    aria-label="Show password"
                    tabindex="-1"
                    class="absolute inset-y-0 right-0 flex items-center justify-center w-11 text-slate-400 hover:text-slate-700 focus:outline-none transition-colors rounded-r-xl">
                    <i id="eyeClosed" class="fas fa-eye-slash text-sm"></i>
                    <i id="eyeOpen" class="fas fa-eye text-sm" style="display: none;"></i>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                <input id="remember_me" type="checkbox" name="remember" value="1" class="pro-login-checkbox" />
                <span class="text-xs font-medium text-slate-600">Keep me signed in</span>
            </label>
        </div>

        <button type="submit"
            class="w-full py-3.5 px-4 text-white text-sm font-bold rounded-xl shadow-md hover:opacity-95 active:scale-[0.99] transition-all flex items-center justify-center gap-2"
            style="background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);">
            <span>Sign In to Workspace</span>
            <i class="fas fa-arrow-right text-xs"></i>
        </button>
    </form>

    <p class="text-center text-xs text-slate-400 mt-5">
        Naya account chahiye? Account sirf Super Admin banata hai — un se rabta karen.
    </p>

    <style>
        #email:focus, #password:focus {
            border-color: #10b981 !important;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.18) !important;
        }
        .pro-login-checkbox {
            appearance: none;
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            border: 2px solid #cbd5e1;
            border-radius: 5px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .pro-login-checkbox:checked {
            background-color: #0B1F3A !important;
            border-color: #0B1F3A !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23ffffff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='m6 10 3 3 6-6'/%3e%3c/svg%3e") !important;
            background-position: center;
            background-repeat: no-repeat;
            background-size: 13px 13px;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const passwordInput = document.getElementById('password');
            const toggleBtn     = document.getElementById('togglePassword');
            const eyeClosedIcon = document.getElementById('eyeClosed');
            const eyeOpenIcon   = document.getElementById('eyeOpen');

            toggleBtn.addEventListener('click', function () {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                eyeClosedIcon.style.display = isHidden ? 'none' : 'inline-block';
                eyeOpenIcon.style.display   = isHidden ? 'inline-block' : 'none';
                toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                passwordInput.focus();
            });

            const emailInput = document.getElementById('email');
            let userTouched  = false;

            [emailInput, passwordInput].forEach(function (el) {
                el.addEventListener('input', function () { userTouched = true; });
                el.addEventListener('keydown', function () { userTouched = true; });
            });

            setTimeout(function () {
                if (!userTouched && passwordInput.value !== '' && !passwordInput.dataset.userTyped) {
                    passwordInput.value = '';
                }
            }, 300);
        });
    </script>
</x-guest-layout>

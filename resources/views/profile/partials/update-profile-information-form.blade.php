<section>
    <p class="text-muted small mb-4">
        Update your account's display name, email address, and profile avatar.
    </p>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data"
          x-data="{ avatarPreview: '{{ $user->avatarUrl() ?? '' }}' }">
        @csrf
        @method('patch')

        <div class="d-flex align-items-center gap-3 p-3 rounded-4 border mb-4" style="background: #F1F5F9;">
            <template x-if="avatarPreview">
                <img :src="avatarPreview" alt="{{ $user->name }}"
                     class="rounded-circle object-fit-cover border bg-white"
                     style="width: 64px; height: 64px;">
            </template>
            <template x-if="!avatarPreview">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white"
                     style="width: 64px; height: 64px; background: #0A2540; font-size: 20px;">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
            </template>
            <div class="flex-fill">
                <label for="profile_photo" class="form-label fw-semibold small mb-1" style="color: #0A2540;">
                    Profile Photo
                </label>
                <input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp"
                       @change="if ($event.target.files[0]) avatarPreview = URL.createObjectURL($event.target.files[0])"
                       class="form-control form-control-sm">
                <div class="text-muted mt-1" style="font-size: 11px;">JPG, PNG or WebP (max 2MB)</div>
                @error('profile_photo')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="mb-3">
            <label for="name" class="form-label fw-semibold small" style="color: #0A2540;">Full Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                   required autofocus autocomplete="name" class="form-control">
            @error('name')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="email" class="form-label fw-semibold small" style="color: #0A2540;">Email Address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                   required autocomplete="username" class="form-control">
            @error('email')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="alert alert-warning small mt-2 mb-0">
                    Your email address is unverified.
                    <button form="send-verification" class="btn btn-link btn-sm p-0 fw-semibold">
                        Click here to re-send the verification email.
                    </button>
                </div>
            @endif
        </div>

        <div class="d-flex align-items-center justify-content-end gap-3">
            <button type="submit" class="btn fw-semibold text-white px-4 py-2"
                    style="background: #00A651; border-radius: 10px;">
                <i class="fas fa-save me-1"></i> Save Profile
            </button>
        </div>
    </form>
</section>

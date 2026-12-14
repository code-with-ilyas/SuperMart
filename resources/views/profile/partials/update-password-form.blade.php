<section>
    <p class="text-muted small mb-4">
        Ensure your account is using a strong, unique password to stay secure.
    </p>

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div class="mb-3">
            <label for="update_password_current_password" class="form-label fw-semibold small" style="color: #0A2540;">
                Current Password
            </label>
            <input id="update_password_current_password" name="current_password" type="password"
                   autocomplete="current-password" class="form-control">
            @if($errors->updatePassword->has('current_password'))
                <div class="text-danger small mt-1">{{ $errors->updatePassword->first('current_password') }}</div>
            @endif
        </div>

        <div class="mb-3">
            <label for="update_password_password" class="form-label fw-semibold small" style="color: #0A2540;">
                New Password
            </label>
            <input id="update_password_password" name="password" type="password"
                   autocomplete="new-password" class="form-control">
            @if($errors->updatePassword->has('password'))
                <div class="text-danger small mt-1">{{ $errors->updatePassword->first('password') }}</div>
            @endif
        </div>

        <div class="mb-4">
            <label for="update_password_password_confirmation" class="form-label fw-semibold small" style="color: #0A2540;">
                Confirm New Password
            </label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password"
                   autocomplete="new-password" class="form-control">
            @if($errors->updatePassword->has('password_confirmation'))
                <div class="text-danger small mt-1">{{ $errors->updatePassword->first('password_confirmation') }}</div>
            @endif
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn fw-semibold text-white px-4 py-2"
                    style="background: #0A2540; border-radius: 10px;">
                <i class="fas fa-key me-1"></i> Update Password
            </button>
        </div>
    </form>
</section>

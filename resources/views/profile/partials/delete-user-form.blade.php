<section x-data="{ confirmDelete: {{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }} }">
    <p class="text-muted small mb-3">
        Once your account is deleted, all of its resources and data will be permanently removed. Please be certain before proceeding.
    </p>

    <button type="button" @click="confirmDelete = !confirmDelete"
            class="btn fw-semibold text-white px-4 py-2"
            style="background: #E11D2E; border-radius: 10px;">
        <i class="fas fa-trash-alt me-1"></i> Delete Account
    </button>

    <div x-show="confirmDelete" x-transition class="mt-3 p-3 rounded-4 border bg-light">
        <form method="post" action="{{ route('profile.destroy') }}">
            @csrf
            @method('delete')

            <div class="fw-bold mb-1" style="color: #E11D2E; font-size: 14px;">
                Confirm Permanent Account Deletion
            </div>
            <p class="text-muted small mb-3">
                Enter your current password to permanently delete your account.
            </p>

            <div class="mb-3">
                <input id="delete_password" name="password" type="password"
                       placeholder="Enter your password" class="form-control">
                @if($errors->userDeletion->has('password'))
                    <div class="text-danger small mt-1">{{ $errors->userDeletion->first('password') }}</div>
                @endif
            </div>

            <div class="d-flex justify-content-end gap-2">
                <button type="button" @click="confirmDelete = false" class="btn btn-sm btn-outline-secondary px-3">
                    Cancel
                </button>
                <button type="submit" class="btn btn-sm text-white fw-semibold px-3" style="background: #E11D2E;">
                    Yes, Delete Account
                </button>
            </div>
        </form>
    </div>
</section>

<?php

namespace App\Http\Controllers;

use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\Order;
use App\Models\StockAdjustment;
use App\Models\StockDisposal;
use App\Models\StockOut;
use App\Models\User;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->validate([
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->hasFile('profile_photo')) {
            $dir = public_path('uploads/avatars');
            File::ensureDirectoryExists($dir);
            $file = $request->file('profile_photo');
            $filename = 'user-' . $user->id . '-' . time() . '-' . Str::random(4) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);

            if ($user->profile_photo && str_starts_with($user->profile_photo, 'uploads/avatars/')) {
                $old = public_path($user->profile_photo);
                if (File::exists($old)) {
                    File::delete($old);
                }
            }

            $user->profile_photo = 'uploads/avatars/' . $filename;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->tenant_id && $user->isAdmin()) {
            $otherAdmins = User::where('tenant_id', $user->tenant_id)
                ->where('id', '!=', $user->id)
                ->get()
                ->filter(fn (User $u) => $u->isAdmin())
                ->count();

            if ($otherAdmins === 0) {
                return Redirect::back()->withErrors(['password' => 'This is the last Admin account and cannot be deleted.'], 'userDeletion');
            }
        }

        $hasHistory = Order::where('user_id', $user->id)->exists()
            || Expense::where('user_id', $user->id)->exists()
            || CustomerPayment::where('received_by', $user->id)->exists()
            || StockOut::where('user_id', $user->id)->exists()
            || StockAdjustment::where('user_id', $user->id)->exists()
            || StockDisposal::where('disposed_by', $user->id)->exists();

        if ($hasHistory) {
            return Redirect::back()->withErrors(['password' => 'This account has sales or expense history and cannot be deleted.'], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

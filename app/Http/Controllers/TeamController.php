<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TeamController extends Controller
{
    public function index()
    {
        $tenant = auth()->user()->tenant;
        $users = User::with('branch')
            ->where('tenant_id', $tenant->id)
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $branches = $tenant->branches()->orderByDesc('is_primary')->orderBy('name')->get();

        return view('team.index', compact('tenant', 'users', 'branches'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $tenant = auth()->user()->tenant;

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'email'     => ['required', 'email', 'max:150', 'unique:users,email'],
            'password'  => ['required', 'string', 'min:6'],
            'role'      => ['required', 'in:admin,cashier'],
            'branch_id' => ['required', 'integer'],
        ]);

        $branch = $tenant->branches()->findOrFail($data['branch_id']);

        User::create([
            'tenant_id'         => $tenant->id,
            'branch_id'         => $branch->id,
            'name'              => $data['name'],
            'email'             => $data['email'],
            'password'          => Hash::make($data['password']),
            'role'              => $data['role'],
            'email_verified_at' => now(),
        ]);

        return back()->with('success', "Staff account '{$data['name']}' created successfully.");
    }

    public function destroyUser(User $user): RedirectResponse
    {
        $auth = auth()->user();
        if ($user->tenant_id !== $auth->tenant_id || $user->id === $auth->id) {
            abort(403, 'Unauthorized action.');
        }

        $user->delete();

        return back()->with('success', 'Staff account removed.');
    }
}

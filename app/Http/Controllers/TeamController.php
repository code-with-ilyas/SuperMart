<?php

namespace App\Http\Controllers;

use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\Order;
use App\Models\StockAdjustment;
use App\Models\StockDisposal;
use App\Models\StockOut;
use App\Models\TenantRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $tenant = auth()->user()->tenant;

        TenantRole::ensureSystemRoles($tenant->id);

        $users = User::with(['branch', 'tenantRole'])
            ->where('tenant_id', $tenant->id)
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('email', 'like', '%'.$request->search.'%')
                ->orWhere('role', 'like', '%'.$request->search.'%')))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(100)->withQueryString();

        $roles = TenantRole::withCount('users')
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        $branches = $tenant->branches()->orderByDesc('is_primary')->orderBy('name')->get();

        return view('team.index', compact('tenant', 'users', 'roles', 'branches'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $tenant = auth()->user()->tenant;

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'email'     => ['required', 'email', 'max:150', 'unique:users,email'],
            'password'  => ['required', 'string', 'min:6'],
            'role_id'   => ['nullable', 'integer'],
            'role'      => ['nullable', 'in:admin,cashier'],
            'branch_id' => ['required', 'integer'],
        ]);

        $branch = $tenant->branches()->findOrFail($data['branch_id']);
        $role = $this->resolveRole($tenant->id, $data);

        if ($guard = $this->guardRoleAssignment($role)) {
            return $guard;
        }

        User::create([
            'tenant_id'         => $tenant->id,
            'branch_id'         => $branch->id,
            'name'              => $data['name'],
            'email'             => $data['email'],
            'password'          => Hash::make($data['password']),
            'role'              => $this->legacyRoleFor($role),
            'role_id'           => $role->id,
            'email_verified_at' => now(),
        ]);

        return redirect()->route('team.index')->with('success', "Staff account '{$data['name']}' created with role '{$role->name}'.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $auth = auth()->user();
        $tenant = $auth->tenant;

        if ($user->tenant_id !== $tenant->id) {
            abort(404);
        }

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'branch_id' => ['required', 'integer'],
            'role_id'   => ['required', 'integer'],
        ]);

        $branch = $tenant->branches()->findOrFail($data['branch_id']);
        $role = $this->resolveRole($tenant->id, $data);

        if ($guard = $this->guardRoleAssignment($role, $user)) {
            return $guard;
        }

        // Guard: never leave the account without an Admin, and never let
        // the signed-in owner demote themselves out of Admin access.
        $wasAdmin = $user->isAdmin();
        $willBeAdmin = $role->isAdminRole();

        if ($wasAdmin && ! $willBeAdmin) {
            if ($user->id === $auth->id) {
                return redirect()->route('team.index')->withInput()->withErrors(['role_id' => 'You cannot remove your own Admin access.']);
            }

            $otherAdmins = User::where('tenant_id', $tenant->id)
                ->where('id', '!=', $user->id)
                ->get()
                ->filter(fn (User $u) => $u->isAdmin())
                ->count();

            if ($otherAdmins === 0) {
                return redirect()->route('team.index')->withInput()->withErrors(['role_id' => 'This is the last Admin account. Assign Admin to another user first.']);
            }
        }

        $user->update([
            'name'      => $data['name'],
            'branch_id' => $branch->id,
            'role'      => $this->legacyRoleFor($role),
            'role_id'   => $role->id,
        ]);

        return redirect()->route('team.index')->with('success', "'{$user->name}' updated — role '{$role->name}' assigned.");
    }

    public function destroyUser(User $user): RedirectResponse
    {
        $auth = auth()->user();
        if ($user->tenant_id !== $auth->tenant_id || $user->id === $auth->id) {
            abort(403, 'Unauthorized action.');
        }

        if (! $auth->isAdmin() && $user->isAdmin()) {
            return redirect()->route('team.index')->withErrors(['user' => 'Only an Admin can remove an Admin account.']);
        }

        if ($user->isAdmin()) {
            $otherAdmins = User::where('tenant_id', $auth->tenant_id)
                ->where('id', '!=', $user->id)
                ->get()
                ->filter(fn (User $u) => $u->isAdmin())
                ->count();

            if ($otherAdmins === 0) {
                return redirect()->route('team.index')->withInput()->withErrors(['user' => 'This is the last Admin account and cannot be removed.']);
            }
        }

        $hasHistory = Order::where('user_id', $user->id)->exists()
            || Expense::where('user_id', $user->id)->exists()
            || CustomerPayment::where('received_by', $user->id)->exists()
            || StockOut::where('user_id', $user->id)->exists()
            || StockAdjustment::where('user_id', $user->id)->exists()
            || StockDisposal::where('disposed_by', $user->id)->exists();

        if ($hasHistory) {
            return redirect()->route('team.index')->withErrors(['user' => 'This staff account has sales or expense history and cannot be removed.']);
        }

        $user->delete();

        return redirect()->route('team.index')->with('success', 'Staff account removed.');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $tenant = auth()->user()->tenant;

        $data = $this->validateRole($request, $tenant->id);

        if ($guard = $this->guardRolePermissions($data['permissions'])) {
            return $guard;
        }

        $role = TenantRole::create([
            'tenant_id'   => $tenant->id,
            'name'        => $data['name'],
            'slug'        => $data['slug'],
            'permissions' => $data['permissions'],
            'is_system'   => false,
        ]);

        return redirect()->route('team.index')->with('success', "Role '{$role->name}' created. You can now assign it to staff members.");
    }

    public function updateRole(Request $request, TenantRole $role): RedirectResponse
    {
        $tenant = auth()->user()->tenant;

        if ($role->tenant_id !== $tenant->id) {
            abort(404);
        }

        if ($role->isAdminRole()) {
            return redirect()->route('team.index')->withInput()->withErrors(['role' => 'The Admin role always has full access and cannot be edited.']);
        }

        $data = $this->validateRole($request, $tenant->id, $role);

        if ($guard = $this->guardRolePermissions($data['permissions'])) {
            return $guard;
        }

        $role->update([
            'name'        => $data['name'],
            'slug'        => $data['slug'],
            'permissions' => $data['permissions'],
        ]);

        // Keep the legacy role string in sync for members of this role.
        $role->users()->update(['role' => $this->legacyRoleFor($role)]);

        return redirect()->route('team.index')->with('success', "Role '{$role->name}' updated.");
    }

    public function destroyRole(TenantRole $role): RedirectResponse
    {
        $tenant = auth()->user()->tenant;

        if ($role->tenant_id !== $tenant->id) {
            abort(404);
        }

        if ($role->isAdminRole()) {
            return redirect()->route('team.index')->withInput()->withErrors(['role' => 'The Admin role cannot be deleted.']);
        }

        $assigned = $role->users()->count();
        if ($assigned > 0) {
            return redirect()->route('team.index')->withInput()->withErrors(['role' => "Role '{$role->name}' is assigned to {$assigned} user(s). Reassign them before deleting this role."]);
        }

        $role->delete();

        return redirect()->route('team.index')->with('success', "Role '{$role->name}' deleted.");
    }

    /**
     * Privilege-escalation guard: the `team` permission alone must not be
     * full Admin. Non-admins may not assign the Admin role, may not assign
     * a role with permissions beyond their own, and may not edit Admin
     * accounts.
     */
    protected function guardRoleAssignment(TenantRole $role, ?User $target = null): ?RedirectResponse
    {
        $auth = auth()->user();

        if ($auth->isAdmin()) {
            return null;
        }

        if ($target && $target->isAdmin()) {
            return redirect()->route('team.index')->withInput()
                ->withErrors(['role_id' => 'Only an Admin can edit an Admin account.']);
        }

        if ($role->isAdminRole()) {
            return redirect()->route('team.index')->withInput()
                ->withErrors(['role_id' => 'Only an Admin can assign the Admin role.']);
        }

        $excess = array_diff($role->permissionList(), $this->ownPermissionKeys($auth));
        if ($excess !== []) {
            return redirect()->route('team.index')->withInput()
                ->withErrors(['role_id' => 'You cannot assign a role with permissions you do not hold yourself.']);
        }

        return null;
    }

    protected function guardRolePermissions(array $permissions): ?RedirectResponse
    {
        $auth = auth()->user();

        if ($auth->isAdmin()) {
            return null;
        }

        $excess = array_diff($permissions, $this->ownPermissionKeys($auth));
        if ($excess !== []) {
            return redirect()->route('team.index')->withInput()
                ->withErrors(['permissions' => 'You cannot grant permissions you do not hold yourself.']);
        }

        return null;
    }

    protected function ownPermissionKeys(User $user): array
    {
        return collect(array_keys(TenantRole::PERMISSIONS))
            ->filter(fn ($key) => $user->hasPermission($key))
            ->values()
            ->all();
    }

    /**
     * Resolve the tenant role from role_id, falling back to the legacy
     * admin/cashier string for older forms.
     */
    protected function resolveRole(int $tenantId, array $data): TenantRole
    {
        TenantRole::ensureSystemRoles($tenantId);

        if (! empty($data['role_id'])) {
            $role = TenantRole::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->find($data['role_id']);

            if (! $role) {
                abort(404, 'Role not found for this account.');
            }

            return $role;
        }

        $slug = ($data['role'] ?? 'cashier') === 'admin' ? 'admin' : 'cashier';

        return TenantRole::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('slug', $slug)
            ->firstOrFail();
    }

    /**
     * Legacy `role` string kept in sync so older checks keep working.
     */
    protected function legacyRoleFor(TenantRole $role): string
    {
        return match ($role->slug) {
            'admin'   => 'admin',
            'cashier' => 'cashier',
            default   => $role->slug,
        };
    }

    protected function validateRole(Request $request, int $tenantId, ?TenantRole $existing = null): array
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(TenantRole::PERMISSIONS))],
        ]);

        $slug = Str::slug($data['name']);

        if ($slug === '') {
            $slug = 'role-' . Str::random(6);
        }

        $slugTaken = TenantRole::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('slug', $slug)
            ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
            ->exists();

        if ($slugTaken) {
            $slug .= '-' . Str::random(4);
        }

        return [
            'name'        => $data['name'],
            'slug'        => $slug,
            'permissions' => array_values(array_unique($data['permissions'] ?? [])),
        ];
    }
}

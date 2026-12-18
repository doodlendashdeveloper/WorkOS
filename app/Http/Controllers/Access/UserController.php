<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use App\Models\User\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::with('employeeProfile.department', 'roles')
            ->when($request->filled('q'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->string('q').'%')
                    ->orWhere('email', 'like', '%'.$request->string('q').'%');
            }))
            ->when($request->filled('role'), fn ($q) => $q->role($request->string('role')->toString()))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->string('status')->toString() === 'active'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'title' => 'User Management',
            'breadcrumbs' => [['label' => 'Administration'], ['label' => 'Users']],
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'filters' => $request->only(['q', 'role', 'status']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.form', [
            'title' => 'New User',
            'breadcrumbs' => [['label' => 'Administration', 'href' => '/admin/users'], ['label' => 'New User']],
            'user' => null,
            'roles' => Role::orderBy('name')->get(),
            'assignableRoles' => $this->assignableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'is_active' => ['boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);

        $this->guardPrivilegedRoles($request->user(), $data['roles'] ?? []);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => $request->boolean('is_active', true),
        ]);
        $user->syncRoles($data['roles'] ?? []);

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.form', [
            'title' => 'Edit User',
            'breadcrumbs' => [['label' => 'Administration', 'href' => '/admin/users'], ['label' => $user->name]],
            'user' => $user->load('roles', 'employeeProfile'),
            'roles' => Role::orderBy('name')->get(),
            'assignableRoles' => $this->assignableRoles(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'is_active' => ['boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);

        $this->guardPrivilegedRoles($request->user(), $data['roles'] ?? []);

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'is_active' => $request->boolean('is_active'),
            ...($data['password'] ?? null ? ['password' => $data['password']] : []),
        ]);
        $user->syncRoles($data['roles'] ?? []);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function activate(User $user): RedirectResponse
    {
        $this->authorize('activate', $user);
        $user->update(['is_active' => true]);

        return back()->with('success', 'User activated.');
    }

    public function deactivate(User $user): RedirectResponse
    {
        $this->authorize('deactivate', $user);

        if ($user->id === request()->user()->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => false]);

        return back()->with('success', 'User deactivated.');
    }

    public function impersonate(Request $request, User $user): RedirectResponse
    {
        $this->authorize('impersonate', $user);

        abort_if($request->session()->has('impersonation_original_id'), 403, 'Exit the current impersonation session before impersonating another account.');
        abort_if($request->user()->id === $user->id, 403, 'You cannot impersonate your own account.');
        abort_if(! $user->is_active, 403, 'You cannot impersonate an inactive account.');

        $originalUser = $request->user();
        $request->session()->put('impersonation_original_id', $originalUser->id);
        SecurityLog::record(
            'auth.impersonation_started',
            'Administrator started impersonating '.$user->name,
            ['target_user_id' => $user->id, 'target_email' => $user->email]
        );

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect('/')->with('warning', 'You are impersonating '.$user->name.'.');
    }

    public function leaveImpersonation(Request $request): RedirectResponse
    {
        $originalUserId = $request->session()->get('impersonation_original_id');
        abort_if(! $originalUserId, 400, 'There is no active impersonation session.');

        $originalUser = User::find($originalUserId);
        if (! $originalUser || ! $originalUser->is_active) {
            $request->session()->forget('impersonation_original_id');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'The original administrator account is no longer available.',
            ]);
        }

        $impersonatedUser = $request->user();
        $request->session()->forget('impersonation_original_id');
        SecurityLog::create([
            'user_id' => $originalUser->id,
            'event' => 'auth.impersonation_stopped',
            'description' => 'Administrator stopped impersonating '.$impersonatedUser->name,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'meta' => ['target_user_id' => $impersonatedUser->id],
        ]);

        Auth::login($originalUser);
        $request->session()->regenerate();

        return redirect()->route('admin.users.index')->with('success', 'Impersonation ended. Returned to '.$originalUser->name.'.');
    }

    /**
     * Roles a non-Super-Admin may assign. The Super Admin role itself can
     * only be granted by a Super Admin (privilege-escalation guard).
     */
    private function assignableRoles(): \Illuminate\Support\Collection
    {
        $roles = Role::orderBy('name')->get();

        if (request()->user()->hasRole('Super Admin')) {
            return $roles->loadCount('permissions');
        }

        return $roles->reject(fn ($r) => $r->name === 'Super Admin')->values()
            ->loadCount('permissions');
    }

    private function guardPrivilegedRoles(User $actor, array $roleNames): void
    {
        if (! $actor->hasRole('Super Admin') && in_array('Super Admin', $roleNames, true)) {
            abort(403, 'Only a Super Admin can assign the Super Admin role.');
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\CreateUserWithTemporaryCredentials;
use App\Actions\Users\IssueTemporaryCredentials;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(Role::class)],
        ]);

        $users = User::query()
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(
                fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"),
            ))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'mobile_number' => $user->mobile_number,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'is_active' => $user->is_active,
                'must_change_password' => $user->must_change_password,
            ]);

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => Role::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/form', [
            'user' => null,
            'roles' => Role::options(),
        ]);
    }

    public function store(UserRequest $request, CreateUserWithTemporaryCredentials $createUser): RedirectResponse
    {
        $user = $createUser->handle($request->validated(), $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Account created. Temporary credentials for :username were sent to :mobile.', [
                'username' => $user->username,
                'mobile' => $user->mobile_number,
            ]),
        ]);

        return to_route('admin.users.index');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('admin/users/form', [
            'user' => $user->only(['id', 'name', 'username', 'email', 'mobile_number', 'is_active']) + ['role' => $user->role->value],
            'roles' => Role::options(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        abort_if(
            $user->is($request->user()) && $request->validated('role') !== Role::Admin->value,
            403,
            __('You cannot remove your own administrator role.'),
        );

        $user->update($request->validated());

        Audit::record('user.updated', $user, "Updated account of {$user->name}", ['changes' => array_keys($user->getChanges())]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Account updated.')]);

        return to_route('admin.users.index');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, __('You cannot deactivate your own account.'));

        $user->update(['is_active' => ! $user->is_active]);

        Audit::record($user->is_active ? 'user.activated' : 'user.deactivated', $user);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $user->is_active ? __('Account activated.') : __('Account deactivated.'),
        ]);

        return back();
    }

    public function resendCredentials(Request $request, User $user, IssueTemporaryCredentials $issueTemporaryCredentials): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);

        $issueTemporaryCredentials->handle($user, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('New temporary credentials were sent to :mobile.', ['mobile' => $user->mobile_number])]);

        return back();
    }
}

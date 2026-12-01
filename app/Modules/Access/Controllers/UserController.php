<?php

namespace App\Modules\Access\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Actions\ActivateUser;
use App\Modules\Access\Actions\CreateUser;
use App\Modules\Access\Actions\DeactivateUser;
use App\Modules\Access\Actions\ResetUserPassword;
use App\Modules\Access\Actions\UpdateUser;
use App\Modules\Access\Enums\UserRole;
use App\Modules\Access\Enums\UserStatus;
use App\Modules\Access\Models\User;
use App\Modules\Access\Requests\ChangeUserStatusRequest;
use App\Modules\Access\Requests\ResetUserPasswordRequest;
use App\Modules\Access\Requests\StoreUserRequest;
use App\Modules\Access\Requests\UpdateUserRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        // Whitelisted filters only (search by name/email, status).
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $status = UserStatus::tryFrom((string) $request->query('status', ''));

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'status', 'deactivated_at', 'created_at'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($q) => $q
                    ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhere('email', 'like', '%'.addcslashes($search, '%_\\').'%'));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('access::users.index', [
            'users' => $users,
            'search' => $search,
            'status' => $status,
            'statuses' => UserStatus::cases(),
            'filtered' => $search !== '' || $status !== null,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('access::users.create', ['roles' => UserRole::cases()]);
    }

    public function store(StoreUserRequest $request, CreateUser $createUser): RedirectResponse
    {
        $createUser->handle(
            $request->validated('name'),
            $request->validated('email'),
            $request->validated('password'),
            UserRole::from($request->validated('role')),
        );

        return redirect()->route('access.users.index')->with('status', __('access::users.messages.created'));
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('access::users.edit', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUser $updateUser): RedirectResponse
    {
        $updateUser->handle(
            $user,
            $request->validated('name'),
            $request->validated('email'),
            UserRole::from($request->validated('role')),
        );

        return redirect()->route('access.users.edit', $user)->with('status', __('access::users.messages.updated'));
    }

    public function deactivate(ChangeUserStatusRequest $request, User $user, DeactivateUser $deactivateUser): RedirectResponse
    {
        $deactivateUser->handle($request->user(), $user, $request->validated('reason'));

        return redirect()->route('access.users.edit', $user)->with('status', __('access::users.messages.deactivated'));
    }

    public function activate(ChangeUserStatusRequest $request, User $user, ActivateUser $activateUser): RedirectResponse
    {
        $activateUser->handle($user, $request->validated('reason'));

        return redirect()->route('access.users.edit', $user)->with('status', __('access::users.messages.activated'));
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user, ResetUserPassword $resetUserPassword): RedirectResponse
    {
        $resetUserPassword->handle($request->user(), $user, $request->validated('password'));

        return redirect()->route('access.users.edit', $user)->with('status', __('access::users.messages.password_reset'));
    }
}

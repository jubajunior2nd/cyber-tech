<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\DeleteCustomerRequest;
use App\Http\Requests\Identity\ProvisionCoreUserRequest;
use App\Models\User;
use App\Services\Identity\DeleteCustomerAccount;
use App\Services\Identity\ProvisionCoreUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CoreUserController extends Controller
{
    public function index(): View
    {
        return view('identity.users.index', [
            'users' => User::query()
                ->with(['staffProfile', 'roles'])
                ->withCount('orders')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->query('type', 'customer');

        if (! in_array($type, ['customer', 'staff'], true)) {
            throw ValidationException::withMessages([
                'type' => __('Select a valid account type.'),
            ]);
        }

        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        abort_unless(
            $type === 'staff'
                ? $actor->can('identity.staff.create') && $actor->can('identity.roles.assign')
                : $actor->can('identity.customers.create'),
            403,
        );

        $actorPermissions = $actor->getAllPermissions()->pluck('name')->all();
        $assignableRoles = $type === 'staff'
            ? Role::query()
                ->where('guard_name', 'web')
                ->with('permissions')
                ->orderBy('name')
                ->get()
                ->filter(fn (Role $role): bool => $role->permissions->every(
                    fn (Permission $permission): bool => in_array(
                        $permission->name,
                        $actorPermissions,
                        true,
                    ),
                ))
                ->values()
            : collect();

        return view('identity.users.create', [
            'type' => $type,
            'assignableRoles' => $assignableRoles,
        ]);
    }

    public function store(
        ProvisionCoreUserRequest $request,
        ProvisionCoreUser $provisionCoreUser,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        /** @var array{name: string, email: string, phone: string, type: 'customer'|'staff', reason: string, job_title?: string, roles?: list<string>} $data */
        $data = $request->validated();
        $provisionCoreUser->handle($actor, $data);

        return redirect()
            ->route('identity.users.index')
            ->with('status', __('Account created. A password setup link was sent to the user.'));
    }

    public function destroy(
        DeleteCustomerRequest $request,
        User $user,
        DeleteCustomerAccount $deleteCustomerAccount,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $deleteCustomerAccount->handle($actor, $user, $request->validated('reason'));

        return redirect()
            ->route('identity.users.index')
            ->with('status', __('Customer account deleted.'));
    }
}

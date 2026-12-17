<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\UpdateStaffRolesRequest;
use App\Http\Requests\Identity\UpdateStaffStatusRequest;
use App\Models\User;
use App\Services\Identity\AssignRolesToStaff;
use App\Services\Identity\SetStaffAccountStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('identity.staff.index', [
            'staffMembers' => User::query()
                ->whereHas('staffProfile')
                ->with(['staffProfile', 'roles'])
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20),
        ]);
    }

    public function show(Request $request, User $staff): View
    {
        abort_unless($staff->staffProfile()->exists(), 404);

        $staff->load(['staffProfile', 'roles']);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $assignableRoles = collect();

        if ($actor->can('identity.roles.view') && $actor->can('identity.roles.assign')) {
            $actorPermissions = $actor->getAllPermissions()->pluck('name')->all();
            $assignableRoles = Role::query()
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
                ->values();
        }

        return view('identity.staff.show', [
            'staff' => $staff,
            'assignableRoles' => $assignableRoles,
        ]);
    }

    public function updateRoles(
        UpdateStaffRolesRequest $request,
        User $staff,
        AssignRolesToStaff $assignRoles,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        /** @var list<string> $roleNames */
        $roleNames = $request->validated('roles');
        /** @var string $reason */
        $reason = $request->validated('reason');

        $assignRoles->handle($actor, $staff, $roleNames, $reason);

        return redirect()
            ->route('identity.staff.show', $staff)
            ->with('status', __('Staff roles saved.'));
    }

    public function updateStatus(
        UpdateStaffStatusRequest $request,
        User $staff,
        SetStaffAccountStatus $setStaffAccountStatus,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $validated = $request->validated();
        /** @var string $reason */
        $reason = $validated['reason'];

        $isActive = match ($validated['is_active']) {
            true, 1, '1' => true,
            false, 0, '0' => false,
            default => throw new LogicException('Validated staff status is malformed.'),
        };

        $setStaffAccountStatus->handle($actor, $staff, $isActive, $reason);

        return redirect()
            ->route('identity.staff.show', $staff)
            ->with('status', __('Staff account status saved.'));
    }
}

<?php

namespace App\Services\Identity;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class BootstrapInitialSuperAdmin
{
    use PasswordValidationRules, ProfileValidationRules;

    public function handle(
        string $name,
        string $email,
        string $phone,
        string $password,
        string $passwordConfirmation,
    ): User {
        $input = [
            'name' => $name,
            'email' => Str::lower($email),
            'phone' => $phone,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ];

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $assignPermission = Permission::query()
                ->where('name', 'identity.roles.assign')
                ->where('guard_name', 'web')
                ->lockForUpdate()
                ->firstOrFail();

            $superAdminRole = Role::findByName('super-admin', 'web');

            if (! $superAdminRole->hasPermissionTo($assignPermission)) {
                throw new \LogicException('The super-admin role is missing its role-assignment permission.');
            }

            $grantorExists = User::query()
                ->where(function (Builder $query) use ($assignPermission): void {
                    $query
                        ->whereHas('permissions', fn (Builder $permissions) => $permissions->whereKey($assignPermission->getKey()))
                        ->orWhereHas('roles.permissions', fn (Builder $permissions) => $permissions->whereKey($assignPermission->getKey()));
                })
                ->exists();

            if ($grantorExists) {
                throw new \LogicException('An account with role-assignment permission already exists; initial bootstrap is closed.');
            }

            $user = User::query()->create([
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'password' => $input['password'],
            ]);

            $user->staffProfile()->create(['job_title' => 'Super Admin']);
            $user->assignRole($superAdminRole);

            app(AuditLogger::class)->record(
                null,
                'identity.staff.initial_super_admin_bootstrapped',
                $user,
                null,
                ['roles' => ['super-admin']],
                'Initial Super Admin account provisioned through the console.',
            );

            return $user;
        });
    }
}

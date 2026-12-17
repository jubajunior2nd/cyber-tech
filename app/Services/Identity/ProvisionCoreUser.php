<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ProvisionCoreUser
{
    private const SAFE_MAIL_TRANSPORTS = [
        'smtp',
        'sendmail',
        'mailgun',
        'ses',
        'ses-v2',
        'postmark',
        'resend',
    ];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{name: string, email: string, phone: string, type: 'customer'|'staff', reason: string, job_title?: string, roles?: list<string>}  $data
     */
    public function handle(User $actor, array $data): User
    {
        Gate::forUser($actor)->authorize(
            $data['type'] === 'staff' ? 'identity.staff.create' : 'identity.customers.create',
        );

        if ($data['type'] === 'staff') {
            Gate::forUser($actor)->authorize('identity.roles.assign');
        }

        if (! $this->usesSafeMailTransport((string) config('mail.default'))) {
            throw ValidationException::withMessages([
                'email' => __('Account invitations require a configured non-logging mail transport.'),
            ]);
        }

        $reason = trim($data['reason']);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => __('A reason of up to 1000 characters is required.'),
            ]);
        }

        $actorId = $actor->getKey();

        return DB::transaction(function () use ($actorId, $data, $reason): User {
            $lockedActor = User::query()->lockForUpdate()->whereKey($actorId)->firstOrFail();
            $this->assertEligibleActor($lockedActor);
            Gate::forUser($lockedActor)->authorize(
                $data['type'] === 'staff' ? 'identity.staff.create' : 'identity.customers.create',
            );

            $roles = collect();

            if ($data['type'] === 'staff') {
                Permission::query()
                    ->where('name', 'identity.roles.assign')
                    ->where('guard_name', 'web')
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::forUser($lockedActor)->authorize('identity.roles.assign');
                $roleNames = $data['roles'] ?? [];

                $roles = Role::query()
                    ->where('guard_name', 'web')
                    ->whereIn('name', $roleNames)
                    ->with('permissions')
                    ->get();

                if ($roles->count() !== count($roleNames)) {
                    throw ValidationException::withMessages([
                        'roles' => __('One or more selected roles are invalid.'),
                    ]);
                }

                $actorPermissions = $lockedActor->getAllPermissions()->pluck('name')->all();
                $ungrantablePermissions = $roles
                    ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
                    ->unique()
                    ->diff($actorPermissions);

                if ($ungrantablePermissions->isNotEmpty()) {
                    throw new AuthorizationException('You cannot grant permissions you do not hold.');
                }
            }

            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Str::random(64),
            ]);
            $user->refresh();

            if ($data['type'] === 'staff') {
                $user->staffProfile()->create([
                    'created_by' => $lockedActor->getKey(),
                    'job_title' => $data['job_title'] ?? null,
                ]);
                $user->syncRoles($roles);
            }

            try {
                $status = Password::sendResetLink(['email' => $user->email]);
            } catch (TransportExceptionInterface) {
                throw ValidationException::withMessages([
                    'email' => __('The account invitation could not be sent. No account was created.'),
                ]);
            }

            if ($status !== PasswordBroker::RESET_LINK_SENT) {
                throw ValidationException::withMessages([
                    'email' => __('The account invitation could not be sent. No account was created.'),
                ]);
            }

            $this->auditLogger->record(
                $lockedActor,
                $data['type'] === 'staff' ? 'identity.staff.created' : 'identity.customer.created',
                $user,
                null,
                [
                    'account_type' => $data['type'],
                    'is_active' => $user->is_active,
                    ...($data['type'] === 'staff' ? ['roles' => $roles->pluck('name')->sort()->values()->all()] : []),
                ],
                $reason,
            );

            return $user;
        });
    }

    /**
     * @param  list<string>  $visited
     */
    private function usesSafeMailTransport(string $mailer, array $visited = []): bool
    {
        if ($mailer === '' || in_array($mailer, $visited, true)) {
            return false;
        }

        $visited[] = $mailer;
        $configuration = config("mail.mailers.{$mailer}");

        if (! is_array($configuration)) {
            return false;
        }

        $transport = $configuration['transport'] ?? null;

        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $mailers = $configuration['mailers'] ?? null;

            return is_array($mailers)
                && $mailers !== []
                && collect($mailers)->every(
                    fn (mixed $nestedMailer): bool => is_string($nestedMailer)
                        && $this->usesSafeMailTransport($nestedMailer, $visited),
                );
        }

        return is_string($transport)
            && in_array($transport, self::SAFE_MAIL_TRANSPORTS, true);
    }

    private function assertEligibleActor(User $actor): void
    {
        if (! $actor->is_active || ! $actor->staffProfile()->exists()) {
            throw new AuthorizationException('An active staff account is required.');
        }

        if ($actor->can('security.mfa.required') && $actor->two_factor_confirmed_at === null) {
            throw new AuthorizationException('Two-factor authentication is required.');
        }
    }
}

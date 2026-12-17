<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'identity.users.view',
        'identity.customers.create',
        'identity.customers.delete',
    ];

    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');

        throw_if(
            ! is_array($tableNames) || ! is_array($columnNames),
            'Permission table configuration is unavailable.',
        );

        $now = now();

        foreach (self::PERMISSIONS as $name) {
            DB::table($tableNames['permissions'])->insertOrIgnore([
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $roleId = DB::table($tableNames['roles'])
            ->where('name', 'super-admin')
            ->where('guard_name', 'web')
            ->value('id');

        if ($roleId !== null) {
            $permissionIds = DB::table($tableNames['permissions'])
                ->whereIn('name', self::PERMISSIONS)
                ->where('guard_name', 'web')
                ->pluck('id');

            foreach ($permissionIds as $permissionId) {
                DB::table($tableNames['role_has_permissions'])->insertOrIgnore([
                    $columnNames['role_pivot_key'] ?? 'role_id' => $roleId,
                    $columnNames['permission_pivot_key'] ?? 'permission_id' => $permissionId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $tableNames = config('permission.table_names');

        if (is_array($tableNames)) {
            DB::table($tableNames['permissions'])
                ->whereIn('name', self::PERMISSIONS)
                ->where('guard_name', 'web')
                ->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

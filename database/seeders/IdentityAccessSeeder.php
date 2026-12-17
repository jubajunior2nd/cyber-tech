<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class IdentityAccessSeeder extends Seeder
{
    /**
     * Seed roles and permissions without creating user accounts.
     */
    public function run(): void
    {
        $roleNames = [
            'super-admin',
            'admin',
            'manager',
            'product-manager',
            'inventory-manager',
            'order-manager',
            'support-agent',
            'delivery-manager',
            'delivery-agent',
            'accountant',
        ];

        foreach ($roleNames as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        $permissions = collect([
            'catalog.products.view',
            'catalog.products.create',
            'catalog.products.update',
            'catalog.products.publish',
            'catalog.prices.update',
            'catalog.categories.manage',
            'catalog.brands.manage',
            'catalog.tax.assign',
            'inventory.stock.view',
            'inventory.stock.adjust',
            'checkout.settings.manage',
            'checkout.tax.manage',
            'orders.view',
            'orders.cancel',
            'fulfillment.shipments.view',
            'fulfillment.shipments.assign',
            'fulfillment.shipments.update',
            'fulfillment.cod.collect',
            'fulfillment.cod.view',
            'fulfillment.cod.reconcile',
            'identity.staff.view',
            'identity.staff.create',
            'identity.staff.update',
            'identity.staff.activate',
            'identity.staff.deactivate',
            'identity.users.view',
            'identity.customers.create',
            'identity.customers.delete',
            'identity.roles.view',
            'identity.roles.assign',
            'identity.permissions.manage',
            'security.mfa.required',
        ])->map(fn (string $name) => Permission::findOrCreate($name, 'web'));

        Role::findByName('super-admin', 'web')->givePermissionTo($permissions->all());
        Role::findByName('admin', 'web')->givePermissionTo(
            Permission::findByName('security.mfa.required', 'web'),
        );

        Role::findByName('product-manager', 'web')->givePermissionTo(
            $permissions->filter(fn ($permission) => str_starts_with($permission->name, 'catalog.'))->all(),
        );

        Role::findByName('inventory-manager', 'web')->givePermissionTo(
            $permissions->filter(fn ($permission) => str_starts_with($permission->name, 'inventory.'))->all(),
        );

        Role::findByName('order-manager', 'web')->givePermissionTo(
            $permissions->filter(fn ($permission) => str_starts_with($permission->name, 'orders.'))->all(),
        );

        Role::findByName('delivery-manager', 'web')->givePermissionTo(
            $permissions->filter(fn ($permission) => in_array($permission->name, [
                'fulfillment.shipments.view',
                'fulfillment.shipments.assign',
            ], true))->all(),
        );

        Role::findByName('delivery-agent', 'web')->givePermissionTo(
            $permissions->filter(fn ($permission) => in_array($permission->name, [
                'fulfillment.shipments.view',
                'fulfillment.shipments.update',
                'fulfillment.cod.collect',
            ], true))->all(),
        );

        Role::findByName('accountant', 'web')->givePermissionTo(
            $permissions->filter(fn ($permission) => in_array($permission->name, [
                'fulfillment.cod.view',
                'fulfillment.cod.reconcile',
            ], true))->all(),
        );
    }
}

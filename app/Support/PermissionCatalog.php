<?php

namespace App\Support;

class PermissionCatalog
{
    public static function all(): array
    {
        return [
            'dashboard.view',
            'products.view', 'products.create', 'products.update', 'products.delete',
            'inventory.view', 'inventory.adjust', 'inventory.transfer',
            'customers.view', 'customers.create', 'customers.update',
            'suppliers.view', 'suppliers.create', 'suppliers.update',
            'sales.view', 'sales.create', 'sales.return', 'sales.void', 'sales.edit-finalized',
            'purchases.view', 'purchases.create', 'purchases.return',
            'payments.view', 'payments.create',
            'expenses.view', 'expenses.create',
            'reports.view',
            'settings.view', 'settings.update',
            'roles.manage',
        ];
    }

    public static function forRole(string $role): array
    {
        return match ($role) {
            'Cashier' => ['dashboard.view', 'products.view', 'customers.view', 'customers.create', 'sales.view', 'sales.create'],
            'Accountant' => ['dashboard.view', 'payments.view', 'payments.create', 'expenses.view', 'expenses.create', 'reports.view'],
            'Inventory Staff' => ['dashboard.view', 'products.view', 'products.create', 'products.update', 'inventory.view', 'inventory.adjust', 'purchases.view', 'purchases.create'],
            'Manager' => array_values(array_diff(self::all(), ['settings.update', 'roles.manage'])),
            default => self::all(),
        };
    }
}

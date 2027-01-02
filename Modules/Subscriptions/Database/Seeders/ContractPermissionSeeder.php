<?php

namespace Modules\Subscriptions\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class ContractPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['view', 'create', 'confirm', 'activate'] as $action) {
            Permission::findOrCreate("subscriptions.contracts.$action", 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

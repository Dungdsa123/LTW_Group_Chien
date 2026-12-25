<?php
namespace Modules\Subscriptions\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PlanPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['view', 'manage', 'approve'] as $action) {
            Permission::findOrCreate("subscriptions.plans.$action", 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

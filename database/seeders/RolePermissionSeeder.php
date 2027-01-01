<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Granular permissions defined by the platform's access control design.
     *
     * @var list<string>
     */
    protected array $permissions = [
        'dashboard.view',
        'user.view',
        'user.create',
        'user.update',
        'user.delete',
        'user.assign-role',
        'role.manage',
        'permission.manage',
        'member-application.view',
        'member-application.review',
        'member-application.approve',
        'member-application.reject',
        'program.view',
        'program.create',
        'program.update',
        'program.submit',
        'program.approve',
        'program.publish',
        'program.archive',
        'news.view',
        'news.create',
        'news.update',
        'news.submit',
        'news.approve',
        'news.publish',
        'news.archive',
        'donation.view',
        'donation.export',
        'payment.view',
        'payment.verify',
        'payment.record',
        'category.manage',
        'contact-message.view',
        'contact-message.update',
        'settings.manage',
        'audit-log.view',
    ];

    public function run(): void
    {
        foreach ($this->permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Super Admin also receives an unconditional Gate::before bypass
        // (see AppServiceProvider) — the explicit sync below just keeps the
        // permission-management UI accurate about what the role "has".
        $superAdmin = Role::findOrCreate('Super Admin', 'web');
        $superAdmin->syncPermissions($this->permissions);

        $administrator = Role::findOrCreate('Administrator', 'web');
        $administrator->syncPermissions($this->permissions);

        $contentManager = Role::findOrCreate('Content Manager', 'web');
        $contentManager->syncPermissions([
            'program.view',
            'program.create',
            'program.update',
            'program.submit',
            'news.view',
            'news.create',
            'news.update',
            'news.submit',
            'category.manage',
        ]);

        $contentApprover = Role::findOrCreate('Content Approver', 'web');
        $contentApprover->syncPermissions([
            'program.view',
            'program.approve',
            'program.publish',
            'program.archive',
            'news.view',
            'news.approve',
            'news.publish',
            'news.archive',
        ]);

        $financeManager = Role::findOrCreate('Finance Manager', 'web');
        $financeManager->syncPermissions([
            'donation.view',
            'donation.export',
            'payment.view',
            'payment.verify',
            'payment.record',
        ]);

        Role::findOrCreate('Member', 'web');
    }
}

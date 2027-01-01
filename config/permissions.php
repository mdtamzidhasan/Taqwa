<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Permission Groups
    |--------------------------------------------------------------------------
    |
    | Used purely to organize the permission-assignment UI into grouped
    | checkboxes. Every permission seeded by RolePermissionSeeder must appear
    | in exactly one group here.
    |
    */

    'groups' => [
        'User management' => [
            'user.view',
            'user.create',
            'user.update',
            'user.delete',
            'user.assign-role',
            'role.manage',
            'permission.manage',
        ],
        'Membership' => [
            'member-application.view',
            'member-application.review',
            'member-application.approve',
            'member-application.reject',
        ],
        'Content' => [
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
            'category.manage',
        ],
        'Donations' => [
            'donation.view',
            'donation.export',
        ],
        'Payments' => [
            'payment.view',
            'payment.verify',
            'payment.record',
        ],
        'Settings' => [
            'settings.manage',
            'contact-message.view',
            'contact-message.update',
        ],
        'Reports' => [
            'dashboard.view',
        ],
        'Audit' => [
            'audit-log.view',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Protected (System) Permissions
    |--------------------------------------------------------------------------
    |
    | These permission names are relied upon by hardcoded checks throughout
    | the codebase (controllers, policies, Blade @can). Renaming one here
    | would silently break those checks, so the permission-editing UI blocks
    | renames (and deletes) for anything in this list. Custom permissions an
    | administrator creates later are not in this list and may be freely
    | renamed or removed.
    |
    */

    'protected' => [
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
    ],

    /*
    |--------------------------------------------------------------------------
    | Protected Roles
    |--------------------------------------------------------------------------
    |
    | Roles that cannot be deleted and that only an existing holder of the
    | role may grant to someone else (prevents privilege escalation via the
    | role-assignment UI).
    |
    */

    'protected_roles' => [
        'Super Admin',
    ],

];

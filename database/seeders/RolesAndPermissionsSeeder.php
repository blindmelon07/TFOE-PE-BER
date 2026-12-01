<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Every permission in the system.
     *
     * @var list<string>
     */
    public const array PERMISSIONS = [
        'dashboard.view',
        'members.view',
        'members.manage',
        'applicants.manage',
        'meetings.manage',
        'announcements.manage',
        'chapters.manage',
        'officers.manage',
        'fee-types.manage',
        'billings.view',
        'billings.manage',
        'payments.view',
        'payments.record',
        'payments.void',
        'remittances.view',
        'remittances.manage',
        'documents.view',
        'documents.issue',
        'documents.revoke',
        'reports.view',
        'reports.financial',
        'audit.view',
        'users.manage',
        'settings.manage',
    ];

    /**
     * Permissions granted to each role. Admin receives every permission.
     *
     * @var array<string, list<string>>
     */
    public const array ROLE_PERMISSIONS = [
        User::ROLE_PRESIDENT => [
            'dashboard.view', 'members.view', 'announcements.manage', 'billings.view', 'payments.view', 'remittances.view',
            'documents.view', 'documents.issue', 'reports.view', 'reports.financial', 'audit.view',
        ],
        User::ROLE_SECRETARY => [
            'dashboard.view', 'members.view', 'members.manage', 'applicants.manage', 'meetings.manage', 'announcements.manage', 'chapters.manage', 'officers.manage', 'billings.view',
            'documents.view', 'documents.issue', 'documents.revoke', 'reports.view',
        ],
        User::ROLE_TREASURER => [
            'dashboard.view', 'members.view', 'fee-types.manage', 'billings.view', 'billings.manage', 'payments.view',
            'payments.record', 'payments.void', 'remittances.view', 'remittances.manage', 'documents.view', 'reports.view',
            'reports.financial',
        ],
        User::ROLE_MEMBER => [],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Model events may be muted while seeding, so the permission cache must be flushed by hand.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate(User::ROLE_ADMIN, 'web')->syncPermissions(self::PERMISSIONS);

        foreach (self::ROLE_PERMISSIONS as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

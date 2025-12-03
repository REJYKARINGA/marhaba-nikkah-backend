<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Roles
        $superAdminRole = Role::create(['name' => 'Super Admin', 'slug' => 'superadmin']);
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $userRole = Role::create(['name' => 'User', 'slug' => 'user']);

        // 2. Create Permissions
        $permissions = [
            // User Management
            ['name' => 'View Users', 'slug' => 'view_users'],
            ['name' => 'Create User', 'slug' => 'create_user'],
            ['name' => 'Edit User', 'slug' => 'edit_user'],
            ['name' => 'Delete User', 'slug' => 'delete_user'],
            ['name' => 'Manage User Roles', 'slug' => 'manage_user_roles'],

            // Profile Management
            ['name' => 'View Own Profile', 'slug' => 'view_own_profile'],
            ['name' => 'Edit Own Profile', 'slug' => 'edit_own_profile'],
            ['name' => 'View All Profiles', 'slug' => 'view_all_profiles'],
            ['name' => 'Edit All Profiles', 'slug' => 'edit_all_profiles'],

            // Role & Permission Management
            ['name' => 'View Roles', 'slug' => 'view_roles'],
            ['name' => 'Manage Roles', 'slug' => 'manage_roles'],
            ['name' => 'View Permissions', 'slug' => 'view_permissions'],
            ['name' => 'Manage Permissions', 'slug' => 'manage_permissions'],

            // System
            ['name' => 'View Audit Logs', 'slug' => 'view_audit_logs'],
            ['name' => 'Manage Settings', 'slug' => 'manage_settings'],
        ];

        foreach ($permissions as $perm) {
            Permission::create($perm);
        }

        // 3. Assign Permissions to Roles

        // Super Admin gets ALL permissions
        $allPermissions = Permission::all();
        $superAdminRole->permissions()->attach($allPermissions);

        // Admin gets most permissions (except maybe some system ones if desired, but let's give most)
        $adminPermissions = Permission::whereNotIn('slug', ['manage_permissions'])->get();
        $adminRole->permissions()->attach($adminPermissions);

        // User gets basic permissions
        $userPermissions = Permission::whereIn('slug', [
            'view_own_profile',
            'edit_own_profile'
        ])->get();
        $userRole->permissions()->attach($userPermissions);

        // 4. Create Default Super Admin User
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin',
            'email' => 'superadmin@marhabanikkah.com',
            'password' => Hash::make('SuperAdmin@123'),
            'is_active' => true,
        ]);

        $superAdmin->roles()->attach($superAdminRole);

        echo "✅ RBAC Seeding Completed!\n";
        echo "   - Roles created: Super Admin, Admin, User\n";
        echo "   - Permissions created: " . count($permissions) . "\n";
        echo "   - Super Admin user created (superadmin@marhabanikkah.com)\n";
    }
}

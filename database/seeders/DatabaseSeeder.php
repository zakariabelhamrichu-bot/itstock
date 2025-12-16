<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. إعادة تعيين تخزين الصلاحيات المؤقت
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. إنشاء الصلاحيات (Permissions)
        $permissions = [
            'view_assets',      // مشاهدة الأصول
            'create_assets',    // إضافة أصل جديد (للمبيعات)
            'edit_assets',      // تعديل بيانات أصل
            'delete_assets',    // حذف أصل
            'approve_assets',   // اعتماد المخزون (IT)
            'transfer_assets',  // نقل بين المخازن (IT)
            'checkout_assets',  // صرف عهدة (IT)
            'checkin_assets',   // استرجاع عهدة (IT)
            'view_users',       // عرض المستخدمين
            'create_users',     // إضافة مستخدمين
            'edit_users',       // تعديل المستخدمين
            'manage_roles',     // إدارة الأدوار
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 3. إنشاء الأدوار وتوزيع الصلاحيات (Roles)

        // --- دور المدير العام (تحكم كامل على كل شيء) ---
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdminRole->givePermissionTo(Permission::all());

        // --- دور مدير المبيعات (إدخال وعرض المشتريات فقط) ---
        $salesRole = Role::firstOrCreate(['name' => 'sales_manager']);
        $salesRole->givePermissionTo(['view_assets', 'create_assets']);

        // --- دور مدير IT (اعتماد وعمليات المخزون) ---
        $itManagerRole = Role::firstOrCreate(['name' => 'it_manager']);
        $itManagerRole->givePermissionTo([
            'view_assets', 'create_assets', 'edit_assets',
            'approve_assets', 'transfer_assets', 'checkout_assets', 'checkin_assets'
        ]);

        // --- دور فني IT (صرف واسترجاع العهدات فقط) ---
        $itSupportRole = Role::firstOrCreate(['name' => 'it_support']);
        $itSupportRole->givePermissionTo(['view_assets', 'checkout_assets', 'checkin_assets']);

        // 4. إنشاء السجلات الأساسية

        // فئات الأصول الأساسية
        $categories = [
            ['name' => 'Computers', 'require_return' => true],
            ['name' => 'Laptops', 'require_return' => true],
            ['name' => 'Printers', 'require_return' => true],
            ['name' => 'Network Equipment', 'require_return' => true],
            ['name' => 'Monitor', 'require_return' => true],
            ['name' => 'Office Supplies', 'require_return' => false],
            ['name' => 'Electronics', 'require_return' => false],
        ];

        foreach ($categories as $category) {
            \App\Models\Category::firstOrCreate(['name' => $category['name']], $category);
        }

        // المخازن الأساسية
        $warehouses = [
            ['name' => 'Main Warehouse', 'is_main' => true],
            ['name' => 'IT Department Store', 'is_main' => false],
            ['name' => 'Office Branch', 'is_main' => false],
        ];

        foreach ($warehouses as $warehouse) {
            \App\Models\Warehouse::firstOrCreate(['name' => $warehouse['name']], $warehouse);
        }

        // 5. إنشاء المستخدمين (Users)

        // أ. مدير عام
        $superAdmin = User::firstOrCreate([
            'email' => 'admin@example.com',
        ], [
            'name' => 'Super Admin',
            'password' => Hash::make('password'),
        ]);
        $superAdmin->assignRole('super_admin');

        // ب. مدير مبيعات
        $salesManager = User::firstOrCreate([
            'email' => 'sales@example.com',
        ], [
            'name' => 'Sales Manager',
            'password' => Hash::make('password'),
        ]);
        $salesManager->assignRole('sales_manager');

        // ج. مدير IT
        $itManager = User::firstOrCreate([
            'email' => 'manager@example.com',
        ], [
            'name' => 'IT Manager',
            'password' => Hash::make('password'),
        ]);
        $itManager->assignRole('it_manager');

        // د. فني IT
        $itSupport = User::firstOrCreate([
            'email' => 'support@example.com',
        ], [
            'name' => 'IT Support',
            'password' => Hash::make('password'),
        ]);
        $itSupport->assignRole('it_support');

        $this->command->info('Database seeded! Users created:');
        $this->command->info('Super Admin: admin@example.com / password');
        $this->command->info('Sales Manager: sales@example.com / password');
        $this->command->info('IT Manager: manager@example.com / password');
        $this->command->info('IT Support: support@example.com / password');
    }
}

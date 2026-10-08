<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Standalone Menu: Dashboard
        Menu::firstOrCreate(
            ['route' => 'dashboard'],
            [
                'name' => 'Dashboard',
                'parent_id' => null,
                'order' => 1,
            ]
        );

        // 2. Menu Header (Dropdown): Finance
        $financeHeader = Menu::firstOrCreate(
            ['name' => 'Finance', 'parent_id' => null],
            [
                'route' => null,
                'order' => 2,
            ]
        );

        Menu::firstOrCreate(
            ['route' => 'transactions.index'],
            [
                'name' => 'Transactions',
                'parent_id' => $financeHeader->id,
                'order' => 1,
            ]
        );

        Menu::firstOrCreate(
            ['route' => 'debt-loans.index'],
            [
                'name' => 'Debt/Loans',
                'parent_id' => $financeHeader->id,
                'order' => 2,
            ]
        );

        Menu::firstOrCreate(
            ['route' => 'import-export.index'],
            [
                'name' => 'Import/Export',
                'parent_id' => $financeHeader->id,
                'order' => 3,
            ]
        );
        
        // 3. Menu Header (Dropdown): Setup
        $setupHeader = Menu::firstOrCreate(
            ['name' => 'Setup', 'parent_id' => null],
            [
                'route' => null,
                'order' => 3,
            ]
        );

        // 4. Child Menus (Under Setup)
        Menu::firstOrCreate(
            ['route' => 'accounts.index'],
            [
                'name' => 'Accounts',
                'parent_id' => $setupHeader->id,
                'order' => 1,
            ]
        );

        Menu::firstOrCreate(
            ['route' => 'categories.index'],
            [
                'name' => 'Categories',
                'parent_id' => $setupHeader->id,
                'order' => 2,
            ]
        );

        Menu::firstOrCreate(
            ['route' => 'contacts.index'],
            [
                'name' => 'Contacts',
                'parent_id' => $setupHeader->id,
                'order' => 3,
            ]
        );

        Menu::firstOrCreate(
            ['route' => 'subscription.index'],
            [
                'name' => 'Subscription',
                'parent_id' => $setupHeader->id,
                'order' => 4,
            ]
        );
    }
}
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
        Menu::create([
            'name' => 'Dashboard',
            'route' => 'dashboard',
            'parent_id' => null,
            'order' => 1,
        ]);

        // 2. Menu Header (Dropdown): Finance
        $financeHeader = Menu::create([
            'name' => 'Finance',
            'route' => null, // Headers don't have routes, they just open the dropdown
            'parent_id' => null,
            'order' => 2,
        ]);

        Menu::create([
            'name' => 'Transactions',
            'route' => 'transactions.index',
            'parent_id' => $financeHeader->id,
            'order' => 1,
        ]);

        Menu::create([
            'name' => 'Debt/Loans',
            'route' => 'debt-loans.index',
            'parent_id' => $financeHeader->id,
            'order' => 2,
        ]);

        Menu::create([
            'name' => 'Import/Export',
            'route' => 'import-export.index',
            'parent_id' => $financeHeader->id,
            'order' => 3,
        ]);
        
        // 3. Menu Header (Dropdown): Setup
        $setupHeader = Menu::create([
            'name' => 'Setup',
            'route' => null, // Headers don't have routes, they just open the dropdown
            'parent_id' => null,
            'order' => 3,
        ]);

        // 4. Child Menus (Under Setup)
        Menu::create([
            'name' => 'Accounts',
            'route' => 'accounts.index',
            'parent_id' => $setupHeader->id,
            'order' => 1,
        ]);

        Menu::create([
            'name' => 'Categories',
            'route' => 'categories.index',
            'parent_id' => $setupHeader->id,
            'order' => 2,
        ]);

        Menu::create([
            'name' => 'Contacts',
            'route' => 'contacts.index',
            'parent_id' => $setupHeader->id,
            'order' => 3,
        ]);
    }
}

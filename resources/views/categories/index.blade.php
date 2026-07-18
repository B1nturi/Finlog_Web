<x-app-layout>
    <!-- Alpine Data Context for Editing -->
    <div x-data="{
        editingCategory: { id: null, category_name: '', transaction_type_id: '' },
        openEditModal(category) {
            this.editingCategory.id = category.id;
            this.editingCategory.category_name = category.category_name;
            this.editingCategory.transaction_type_id = category.transaction_type_id;
            $dispatch('open-modal', 'edit-category-modal');
        }
    }">
        <x-slot name="header">
            <div class="flex justify-between items-center">
                <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ 'Categories' }}
                </h2>
                <!-- Trigger Create Modal -->
                <button 
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-category-modal')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-bold text-sm text-white uppercase tracking-wide hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Add New Category
                </button>
            </div>
        </x-slot>

        <div class="space-y-6">
            <!-- Status Message -->
            @if (session('status'))
                <div 
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 3000)"
                    class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700 text-green-700 dark:text-green-300 px-4 py-3 rounded-lg relative transition-all duration-500" role="alert">
                    <span class="block sm:inline">{{ session('status') }}</span>
                </div>
            @endif

            <!-- Categories Table -->
            <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Category Name
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Type
                                </th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($categories as $category)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/25 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $category->category_name }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <!-- Dynamically showing Transaction Type Name -->
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ strtolower(optional($category->transactionType)->transaction_type_name) === 'income' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300' }}">
                                            {{ ucfirst(optional($category->transactionType)->transaction_type_name ?? 'N/A') }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <!-- Edit Button -->
                                        <button 
                                            @click="openEditModal({{ json_encode($category) }})"
                                            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 font-semibold mr-4 focus:outline-none">
                                            Edit
                                        </button>
                                        
                                        <!-- Delete Form -->
                                        <form action="{{ route('categories.destroy', $category->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 font-semibold focus:outline-none">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                        No categories found. Add one above!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($categories->hasPages())
                    <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700">
                        {{ $categories->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- ==================== CREATE CATEGORY MODAL ==================== -->
        <x-modal name="create-category-modal" :show="$errors->has('category_name') || $errors->has('transaction_type_id')" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ 'Create New Category' }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ 'Add a new category to organize your transactions.' }}
                </p>

                <form method="POST" action="{{ route('categories.store') }}" class="mt-6 space-y-6">
                    @csrf

                    <!-- Category Name -->
                    <div>
                        <x-input-label for="create_category_name" :value="__('Category Name')" />
                        <x-text-input id="create_category_name" name="category_name" type="text" class="mt-1 block w-full" :value="old('category_name')" required autofocus placeholder="e.g., Groceries" />
                        <x-input-error :messages="$errors->get('category_name')" class="mt-2" />
                    </div>

                    <!-- Dynamic Transaction Type Select -->
                    <div>
                        <x-input-label for="create_type" :value="__('Type')" />
                        <select id="create_type" name="transaction_type_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="" disabled selected>Select a type...</option>
                            @foreach($transactionTypes as $type)
                                <option value="{{ $type->transaction_type_id }}" {{ old('transaction_type_id') == $type->transaction_type_id ? 'selected' : '' }}>
                                    {{ ucfirst($type->transaction_type_name) }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('transaction_type_id')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ 'Cancel' }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ 'Create Category' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

        <!-- ==================== EDIT CATEGORY MODAL ==================== -->
        <x-modal name="edit-category-modal" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ 'Edit Category' }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ 'Update the category details below.' }}
                </p>

                <form method="POST" x-bind:action="'{{ route('categories.index') }}/' + editingCategory.id" class="mt-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Category Name -->
                    <div>
                        <x-input-label for="edit_category_name" :value="__('Category Name')" />
                        <x-text-input id="edit_category_name" name="category_name" type="text" class="mt-1 block w-full" x-model="editingCategory.category_name" required />
                        <x-input-error :messages="$errors->get('category_name')" class="mt-2" />
                    </div>

                    <!-- Dynamic Transaction Type Select (x-model binding) -->
                    <div>
                        <x-input-label for="edit_type" :value="__('Type')" />
                        <select id="edit_type" name="transaction_type_id" x-model="editingCategory.transaction_type_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            @foreach($transactionTypes as $type)
                                <option value="{{ $type->transaction_type_id }}">
                                    {{ ucfirst($type->transaction_type_name) }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('transaction_type_id')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{'Cancel' }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ 'Update Category' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

    </div>
</x-app-layout>
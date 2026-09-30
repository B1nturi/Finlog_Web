<x-app-layout>
    <!-- Alpine Data Context for Editing -->
    <div x-data="{
        creatingCategoryType: '',
        editingCategory: { id: null, name: '', type: '', icon: '', parent_id: '', can_be_parent: false },
        openEditModal(category) {
            this.editingCategory.id = category.id;
            this.editingCategory.name = category.name;
            this.editingCategory.type = category.type;
            this.editingCategory.icon = category.icon || '';
            this.editingCategory.parent_id = category.parent_id || '';
            this.editingCategory.can_be_parent = Boolean(category.can_be_parent);
            $dispatch('open-modal', 'edit-category-modal');
        }
    }">
        <x-slot name="header">
            <div class="flex justify-between items-center">
                <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Categories') }}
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

        <div class="space-y-6 max-w-7xl mx-auto sm:px-6 lg:px-8 py-8">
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

            <!-- Category Filters -->
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <div class="flex flex-col gap-1 mb-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Find a category</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Search by name or narrow the list by type and hierarchy.</p>
                </div>

                <form method="GET" action="{{ route('categories.index') }}" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4 items-end">
                    <div class="xl:col-span-2">
                        <x-input-label for="category_search" :value="__('Search')" />
                        <x-text-input id="category_search" name="search" type="search" class="mt-1 block w-full" :value="$search" placeholder="Search category names" />
                    </div>

                    <div>
                        <x-input-label for="category_type" :value="__('Type')" />
                        <select id="category_type" name="type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="">All types</option>
                            <option value="Income" {{ $type === 'Income' ? 'selected' : '' }}>Income</option>
                            <option value="Expense" {{ $type === 'Expense' ? 'selected' : '' }}>Expense</option>
                        </select>
                    </div>

                    <div>
                        <x-input-label for="category_hierarchy" :value="__('Structure')" />
                        <select id="category_hierarchy" name="hierarchy" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="all" {{ $hierarchy === 'all' ? 'selected' : '' }}>All categories</option>
                            <option value="root" {{ $hierarchy === 'root' ? 'selected' : '' }}>Root categories</option>
                            <option value="child" {{ $hierarchy === 'child' ? 'selected' : '' }}>Child categories</option>
                        </select>
                    </div>

                    <div>
                        <x-input-label for="category_parent" :value="__('Parent')" />
                        <select id="category_parent" name="parent_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="">Any parent</option>
                            @foreach($parentCategories as $parentOption)
                                <option value="{{ $parentOption->id }}" {{ (string) $parentId === (string) $parentOption->id ? 'selected' : '' }}>{{ $parentOption->name }} ({{ $parentOption->type }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-3 md:col-span-2 xl:col-span-5">
                        <x-primary-button>{{ __('Apply filters') }}</x-primary-button>
                        @if ($search !== '' || in_array($type, ['Income', 'Expense'], true) || $hierarchy !== 'all' || is_numeric($parentId))
                            <a href="{{ route('categories.index') }}" class="text-sm font-semibold text-gray-600 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400">Clear filters</a>
                        @endif
                        <span class="ml-auto text-sm text-gray-500 dark:text-gray-400">{{ $categories->total() }} {{ $categories->total() === 1 ? 'category' : 'categories' }}</span>
                    </div>
                </form>
            </div>

            <!-- Categories Table -->
            <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Icon</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category Name</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Parent</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($categories as $category)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/25 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $category->icon ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $category->name }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        <!-- Utilizes the parent() relationship from your model -->
                                        {{ $category->parent ? $category->parent->name : 'None' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $category->type === 'Income' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300' }}">
                                            {{ ucfirst($category->type) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button 
                                            @click="openEditModal({{ json_encode($category) }})"
                                            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 font-semibold mr-4 focus:outline-none">
                                            Edit
                                        </button>
                                        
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
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                        @if ($search !== '' || in_array($type, ['Income', 'Expense'], true) || $hierarchy !== 'all' || is_numeric($parentId))
                                            No categories match these filters. Try broadening your search.
                                        @else
                                            No categories found. Add one above!
                                        @endif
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
        <x-modal name="create-category-modal" :show="$errors->any()" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ __('Create New Category') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Add a new category to organize your transactions.') }}
                </p>

                <form method="POST" action="{{ route('categories.store') }}" class="mt-6 space-y-6">
                    @csrf

                    <!-- Category Name -->
                    <div>
                        <x-input-label for="create_name" :value="__('Category Name')" />
                        <x-text-input id="create_name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus placeholder="e.g., Groceries" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <!-- Type Enum Select -->
                    <div>
                        <x-input-label for="create_type" :value="__('Type')" />
                        <select id="create_type" name="type" x-model="creatingCategoryType" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="" disabled selected>Select a type...</option>
                            <option value="Income" {{ old('type') === 'Income' ? 'selected' : '' }}>Income</option>
                            <option value="Expense" {{ old('type') === 'Expense' ? 'selected' : '' }}>Expense</option>
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>

                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="can_be_parent" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" {{ old('can_be_parent') ? 'checked' : '' }}>
                        <span class="text-sm text-gray-700 dark:text-gray-300">Allow child categories</span>
                    </label>
                    
                    <!-- Icon String -->
                    <div>
                        <x-input-label for="create_icon" :value="__('Icon (Optional)')" />
                        <x-text-input id="create_icon" name="icon" type="text" class="mt-1 block w-full" :value="old('icon')" placeholder="e.g., fa-solid fa-cart-shopping" />
                        <x-input-error :messages="$errors->get('icon')" class="mt-2" />
                    </div>

                    <!-- Parent Category Select -->
                    <div>
                        <x-input-label for="create_parent_id" :value="__('Parent Category (Optional)')" />
                        <select id="create_parent_id" name="parent_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="">None (Root Category)</option>
                            @foreach($parentCategories as $parentOption)
                                <option value="{{ $parentOption->id }}" x-show="creatingCategoryType === '{{ $parentOption->type }}'" {{ old('parent_id') == $parentOption->id ? 'selected' : '' }}>
                                    {{ $parentOption->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('parent_id')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancel') }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ __('Create Category') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

        <!-- ==================== EDIT CATEGORY MODAL ==================== -->
        <x-modal name="edit-category-modal" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ __('Edit Category') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Update the category details below.') }}
                </p>

                <form method="POST" x-bind:action="'{{ route('categories.index') }}/' + editingCategory.id" class="mt-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Category Name -->
                    <div>
                        <x-input-label for="edit_name" :value="__('Category Name')" />
                        <x-text-input id="edit_name" name="name" type="text" class="mt-1 block w-full" x-model="editingCategory.name" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <!-- Type Enum Select -->
                    <div>
                        <x-input-label for="edit_type" :value="__('Type')" />
                        <select id="edit_type" name="type" x-model="editingCategory.type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="Income">Income</option>
                            <option value="Expense">Expense</option>
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>

                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="can_be_parent" value="1" x-model="editingCategory.can_be_parent" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Allow child categories</span>
                    </label>
                    
                    <!-- Icon String -->
                    <div>
                        <x-input-label for="edit_icon" :value="__('Icon (Optional)')" />
                        <x-text-input id="edit_icon" name="icon" type="text" class="mt-1 block w-full" x-model="editingCategory.icon" />
                        <x-input-error :messages="$errors->get('icon')" class="mt-2" />
                    </div>

                    <!-- Parent Category Select -->
                    <div>
                        <x-input-label for="edit_parent_id" :value="__('Parent Category (Optional)')" />
                        <select id="edit_parent_id" name="parent_id" x-model="editingCategory.parent_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="">None (Root Category)</option>
                            @foreach($parentCategories as $parentOption)
                                <!-- Alpine x-show prevents a user from selecting a category as its own parent visually -->
                                <option value="{{ $parentOption->id }}" x-show="editingCategory.id !== '{{ $parentOption->id }}' && editingCategory.type === '{{ $parentOption->type }}'">
                                    {{ $parentOption->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('parent_id')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancel') }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ __('Update Category') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

    </div>
</x-app-layout>
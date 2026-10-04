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
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                        {{ __('Categories') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Organize your transactions with income and expense categories.
                    </p>
                </div>
                <!-- Trigger Create Modal -->
                <button 
                    type="button"
                    x-on:click.prevent="$dispatch('open-modal', 'create-category-modal')"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 active:from-indigo-800 text-white rounded-xl text-xs sm:text-sm font-semibold shadow-md shadow-indigo-600/20 hover:shadow-lg transition-all duration-150">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    <span>Add New Category</span>
                </button>
            </div>
        </x-slot>

        <div class="space-y-6">
            <!-- Status Message -->
            @if (session('status'))
                <div 
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 4000)"
                    class="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 px-4 py-3 rounded-xl shadow-sm transition-all duration-500" role="alert">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span class="text-sm font-medium">{{ session('status') }}</span>
                </div>
            @endif

            <!-- Category Filters Bar -->
            <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex flex-col gap-0.5">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Filter Categories</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Search by name or narrow by type and structure.</p>
                </div>

                <form method="GET" action="{{ route('categories.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 items-end">
                    <div class="sm:col-span-2 lg:col-span-1">
                        <label for="category_search" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Search Name</label>
                        <input id="category_search" name="search" type="search" value="{{ $search }}" placeholder="Search category names..." class="w-full text-xs py-2 px-3 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500" />
                    </div>

                    <div>
                        <label for="category_type" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Type</label>
                        <select id="category_type" name="type" class="w-full text-xs py-2 px-3 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">All types</option>
                            <option value="Income" {{ $type === 'Income' ? 'selected' : '' }}>Income</option>
                            <option value="Expense" {{ $type === 'Expense' ? 'selected' : '' }}>Expense</option>
                        </select>
                    </div>

                    <div>
                        <label for="category_hierarchy" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Structure</label>
                        <select id="category_hierarchy" name="hierarchy" class="w-full text-xs py-2 px-3 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="all" {{ $hierarchy === 'all' ? 'selected' : '' }}>All categories</option>
                            <option value="root" {{ $hierarchy === 'root' ? 'selected' : '' }}>Root categories</option>
                            <option value="child" {{ $hierarchy === 'child' ? 'selected' : '' }}>Child categories</option>
                        </select>
                    </div>

                    <div>
                        <label for="category_parent" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Parent Category</label>
                        <select id="category_parent" name="parent_id" class="w-full text-xs py-2 px-3 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">Any parent</option>
                            @foreach($parentCategories as $parentOption)
                                <option value="{{ $parentOption->id }}" {{ (string) $parentId === (string) $parentOption->id ? 'selected' : '' }}>{{ $parentOption->name }} ({{ $parentOption->type }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-3 sm:col-span-2 lg:col-span-4 pt-1">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-semibold shadow-sm transition">
                            Apply Filters
                        </button>
                        @if ($search !== '' || in_array($type, ['Income', 'Expense'], true) || $hierarchy !== 'all' || is_numeric($parentId))
                            <a href="{{ route('categories.index') }}" class="text-xs font-semibold text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400">Clear filters</a>
                        @endif
                        <span class="ms-auto text-xs text-gray-500 dark:text-gray-400 font-medium">
                            {{ $categories->total() }} {{ $categories->total() === 1 ? 'category' : 'categories' }}
                        </span>
                    </div>
                </form>
            </div>

            <!-- Categories Listing (Desktop Table + Mobile Cards) -->
            <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl shadow-sm overflow-hidden">
                
                {{-- Desktop Table View --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/60">
                        <thead class="bg-gray-50/70 dark:bg-gray-900/30">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Icon</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category Name</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Parent</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 bg-white dark:bg-gray-800">
                            @forelse ($categories as $category)
                                @php
                                    $isIncome = $category->type === 'Income';
                                    $typeBadge = $isIncome 
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                        : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border-rose-200 dark:border-rose-800';
                                @endphp
                                <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/20 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-xs font-bold text-gray-600 dark:text-gray-300">
                                            {{ $category->icon ?: ($isIncome ? '💰' : '🏷️') }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-bold text-gray-900 dark:text-white">
                                            {{ $category->name }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        @if($category->parent)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                                ↳ {{ $category->parent->name }}
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-400">Root Category</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border {{ $typeBadge }}">
                                            {{ $category->type }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center justify-end gap-2">
                                            <button 
                                                type="button"
                                                @click="openEditModal({{ json_encode($category) }})"
                                                class="px-3 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 rounded-lg transition">
                                                Edit
                                            </button>
                                            
                                            <form action="{{ route('categories.destroy', $category->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg transition">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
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

                {{-- Mobile Cards View (eliminates table horizontal scroll) --}}
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                    @forelse ($categories as $category)
                        @php
                            $isIncome = $category->type === 'Income';
                            $typeBadge = $isIncome 
                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300';
                        @endphp
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-xs font-bold text-gray-600 dark:text-gray-300 shrink-0">
                                        {{ $category->icon ?: ($isIncome ? '💰' : '🏷️') }}
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $category->name }}</h4>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold {{ $typeBadge }}">
                                                {{ $category->type }}
                                            </span>
                                            @if($category->parent)
                                                <span class="text-[10px] text-gray-400 truncate">
                                                    ↳ {{ $category->parent->name }}
                                                </span>
                                            @else
                                                <span class="text-[10px] text-gray-400">Root</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1">
                                    <button 
                                        type="button"
                                        @click="openEditModal({{ json_encode($category) }})"
                                        class="px-3 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/50 rounded-lg">
                                        Edit
                                    </button>
                                    
                                    <form action="{{ route('categories.destroy', $category->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-50/70 dark:bg-rose-950/50 rounded-lg">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-gray-500">
                            No categories found matching your query.
                        </div>
                    @endforelse
                </div>
                
                @if($categories->hasPages())
                    <div class="px-6 py-4 bg-gray-50/70 dark:bg-gray-900/30 border-t border-gray-100 dark:border-gray-700/60">
                        {{ $categories->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- ==================== CREATE CATEGORY MODAL ==================== -->
        <x-modal name="create-category-modal" :show="$errors->any()" focusable>
            <div class="p-6">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/70">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ __('Create New Category') }}
                    </h2>
                    <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form method="POST" action="{{ route('categories.store') }}" class="mt-5 space-y-5">
                    @csrf

                    <div>
                        <x-input-label for="create_name" :value="__('Category Name')" />
                        <x-text-input id="create_name" name="name" type="text" class="mt-1 block w-full rounded-xl" :value="old('name')" required autofocus placeholder="e.g., Groceries, Freelance, Utilities" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="create_type" :value="__('Type')" />
                        <select id="create_type" name="type" x-model="creatingCategoryType" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-xl shadow-sm text-sm" required>
                            <option value="" disabled selected>Select category type...</option>
                            <option value="Income" {{ old('type') === 'Income' ? 'selected' : '' }}>Income</option>
                            <option value="Expense" {{ old('type') === 'Expense' ? 'selected' : '' }}>Expense</option>
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="can_be_parent" value="1" class="rounded-md border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" {{ old('can_be_parent') ? 'checked' : '' }}>
                            <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Allow child / subcategories under this</span>
                        </label>
                    </div>
                    
                    <div>
                        <x-input-label for="create_icon" :value="__('Emoji or Icon (Optional)')" />
                        <x-text-input id="create_icon" name="icon" type="text" class="mt-1 block w-full rounded-xl" :value="old('icon')" placeholder="e.g., 🛒, 💡, 🍔, 💼" />
                        <x-input-error :messages="$errors->get('icon')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="create_parent_id" :value="__('Parent Category (Optional)')" />
                        <select id="create_parent_id" name="parent_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-xl shadow-sm text-sm">
                            <option value="">None (Root Category)</option>
                            @foreach($parentCategories as $parentOption)
                                <option value="{{ $parentOption->id }}" x-show="creatingCategoryType === '{{ $parentOption->type }}'" {{ old('parent_id') == $parentOption->id ? 'selected' : '' }}>
                                    {{ $parentOption->name }} ({{ $parentOption->type }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('parent_id')" class="mt-2" />
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700/70 flex justify-end gap-3">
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
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/70">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ __('Edit Category') }}
                    </h2>
                    <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form method="POST" x-bind:action="'{{ route('categories.index') }}/' + editingCategory.id" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="edit_name" :value="__('Category Name')" />
                        <x-text-input id="edit_name" name="name" type="text" class="mt-1 block w-full rounded-xl" x-model="editingCategory.name" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="edit_type" :value="__('Type')" />
                        <select id="edit_type" name="type" x-model="editingCategory.type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-xl shadow-sm text-sm" required>
                            <option value="Income">Income</option>
                            <option value="Expense">Expense</option>
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="can_be_parent" value="1" x-model="editingCategory.can_be_parent" class="rounded-md border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Allow child / subcategories under this</span>
                        </label>
                    </div>
                    
                    <div>
                        <x-input-label for="edit_icon" :value="__('Emoji or Icon (Optional)')" />
                        <x-text-input id="edit_icon" name="icon" type="text" class="mt-1 block w-full rounded-xl" x-model="editingCategory.icon" />
                        <x-input-error :messages="$errors->get('icon')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="edit_parent_id" :value="__('Parent Category (Optional)')" />
                        <select id="edit_parent_id" name="parent_id" x-model="editingCategory.parent_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-xl shadow-sm text-sm">
                            <option value="">None (Root Category)</option>
                            @foreach($parentCategories as $parentOption)
                                <option value="{{ $parentOption->id }}" x-show="editingCategory.id !== '{{ $parentOption->id }}' && editingCategory.type === '{{ $parentOption->type }}'">
                                    {{ $parentOption->name }} ({{ $parentOption->type }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('parent_id')" class="mt-2" />
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700/70 flex justify-end gap-3">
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

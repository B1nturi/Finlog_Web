<div class="lg:col-span-7 bg-white dark:bg-gray-800/90 rounded-2xl border border-gray-200/80 dark:border-gray-700/80 p-5 sm:p-6 shadow-xs flex flex-col justify-between"
    x-data="{
        importErrors: [],
        previewing: false,
        importReady: false,
        importCount: 0,
        fileName: '',
        isDragging: false,
        async handleFileSelect(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.fileName = file.name;
            await this.runPreview(file);
        },
        async handleDrop(event) {
            this.isDragging = false;
            const file = event.dataTransfer.files[0];
            if (!file) return;
            this.fileName = file.name;
            const input = document.getElementById('unified_file_input');
            if (input) {
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
            }
            await this.runPreview(file);
        },
        async runPreview(file) {
            this.importErrors = [];
            this.importReady = false;
            this.importCount = 0;
            this.previewing = true;

            const formData = new FormData();
            formData.append('file', file);

            try {
                const response = await fetch('{{ route('import-export.import.preview') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const result = await response.json();
                this.importErrors = result.errors || [];
                this.importCount = result.count || 0;
                this.importReady = response.ok && result.valid;
            } catch (error) {
                this.importErrors = ['Unable to validate this file. Please verify it adheres to the spreadsheet format.'];
            } finally {
                this.previewing = false;
            }
        }
    }">
    
    <div>
        {{-- Header & Template Action --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-gray-100 dark:border-gray-700/60 gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                        Import Data Spreadsheet
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Upload Excel file (.xlsx) with Income, Expense, Transfer, Borrow, Lend, Repay, or Collect.
                    </p>
                </div>
            </div>

            <a href="{{ route('import-export.template') }}"
               class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 border border-indigo-200 dark:border-indigo-800 rounded-xl transition shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Download Unified Template (.xlsx)</span>
            </a>
        </div>

        {{-- Import Form --}}
        <form method="POST" action="{{ route('import-export.import') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="unified_file_input" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-2">
                    Select or Drop Excel Workbook (.xlsx)
                </label>

                <div
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="handleDrop($event)"
                    :class="isDragging ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/30' : 'border-gray-300 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40'"
                    class="relative border-2 border-dashed rounded-2xl p-6 sm:p-8 text-center transition-all duration-200">
                    
                    <input
                        id="unified_file_input"
                        name="file"
                        type="file"
                        accept=".xlsx"
                        required
                        @change="handleFileSelect($event)"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" />

                    <div class="flex flex-col items-center justify-center space-y-2 pointer-events-none">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                        </div>

                        <p class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300">
                            <span class="text-indigo-600 dark:text-indigo-400 underline">Browse spreadsheet</span> or drag and drop here
                        </p>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500" x-text="fileName ? 'Selected: ' + fileName : 'Microsoft Excel (.xlsx) up to 10MB'"></p>
                    </div>
                </div>
            </div>

            {{-- Live Validation Status Feedback --}}
            <div x-show="previewing" class="flex items-center gap-2 text-xs font-semibold text-indigo-600 dark:text-indigo-400 py-1">
                <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Validating rows against your accounts, categories, and contacts...</span>
            </div>

            <div x-show="importErrors.length" class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 px-4 py-3 rounded-xl" role="alert">
                <div class="text-xs font-bold mb-1 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Errors to Correct Before Import:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-0.5 ml-2 font-medium max-h-40 overflow-y-auto">
                    <template x-for="error in importErrors" :key="error">
                        <li x-text="error"></li>
                    </template>
                </ul>
            </div>

            <div x-show="importReady" class="flex items-center gap-2 p-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 rounded-xl text-xs font-bold">
                <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                </svg>
                <span x-text="`${importCount} record(s) validated successfully and ready to import!`"></span>
            </div>

            {{-- Submit --}}
            <div class="pt-2 flex items-center justify-end">
                <button
                    type="submit"
                    :disabled="previewing || !importReady"
                    class="w-full sm:w-auto px-6 py-2.5 text-xs font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 rounded-xl shadow-md shadow-indigo-600/20 transition flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Execute Import</span>
                </button>
            </div>
        </form>
    </div>

    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 text-[11px] text-gray-400 dark:text-gray-500 flex items-center justify-between">
        <span>Supports: Income, Expense, Transfer, Borrow, Lend, Repay, Collect</span>
        <span>Atomic database rollback on error</span>
    </div>
</div>
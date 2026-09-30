<x-modal name="import-transactions-modal" :show="session('import_modal')" maxWidth="4xl" focusable>
    <div class="p-6" x-data="{
        guideTab: 'categories',
        copiedName: null,
        importErrors: @js(session('import_modal') ? $errors->all() : []),
        previewing: false,
        importReady: false,
        importCount: 0,
        copyText(text) {
            navigator.clipboard.writeText(text);
            this.copiedName = text;
            setTimeout(() => { if (this.copiedName === text) this.copiedName = null; }, 1800);
        },
        async previewImport(event) {
            const file = event.target.files[0];
            this.importErrors = [];
            this.importReady = false;
            this.importCount = 0;
            if (!file) return;

            this.previewing = true;
            const formData = new FormData();
            formData.append('file', file);

            try {
                const response = await fetch('{{ route('transactions.import.preview') }}', {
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
                this.importErrors = ['Unable to validate this file. Please try again.'];
            } finally {
                this.previewing = false;
            }
        }
    }">
        {{-- Modal Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-gray-200 dark:border-gray-700 gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 tracking-tight">
                        Import Transactions from Excel
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Upload your spreadsheet or download the clean transaction template (.xlsx).
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('transactions.template') }}" class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Download Template (.xlsx)</span>
                </a>
            </div>
        </div>

        @include('transactions.partials.modal-quick-reference')

        {{-- Upload Form --}}
        <form method="POST" action="{{ route('transactions.import') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="transaction_import_file" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-2">
                    Choose Excel File to Import (.xlsx)
                </label>
                <div class="relative border-2 border-dashed border-gray-300 dark:border-gray-700 hover:border-indigo-500 dark:hover:border-indigo-400 rounded-2xl p-4 bg-gray-50/50 dark:bg-gray-900/40 transition text-center">
                    <input id="transaction_import_file" name="file" type="file" accept=".xlsx" required @change="previewImport($event)" class="w-full text-sm text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white dark:file:bg-indigo-600 dark:file:text-white hover:file:bg-indigo-700 cursor-pointer" />
                    <p class="text-[11px] text-gray-400 mt-2">Maximum file size: 10MB. Must contain columns matching the template header.</p>
                </div>
            </div>

            <div x-show="previewing" class="text-xs text-indigo-600 dark:text-indigo-400">Validating workbook...</div>
            <div x-show="importErrors.length" class="bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 px-4 py-3 rounded-xl" role="alert">
                <div class="text-xs font-semibold mb-1">Please correct these errors before importing:</div>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    <template x-for="error in importErrors" :key="error"><li x-text="error"></li></template>
                </ul>
            </div>
            <div x-show="importReady" class="text-xs text-emerald-700 dark:text-emerald-400" x-text="`${importCount} transaction(s) ready to import.`"></div>

            <div class="pt-3 border-t border-gray-200 dark:border-gray-700 flex items-center justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-700 transition">Cancel</button>
                <button type="submit" :disabled="previewing || !importReady" class="px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Upload & Import</span>
                </button>
            </div>
        </form>
    </div>
</x-modal>
{{-- Modal tambah/ubah transaksi budget. Dibuka lewat event window budget-create / budget-edit. --}}
<div x-data="budgetForm" @budget-create.window="openCreate()" @budget-edit.window="openEdit($event.detail)" @keydown.escape.window="close()">
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[100] w-screen h-screen flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs">
            <form method="POST" :action="url" enctype="multipart/form-data" @submit.prevent="submit($event.target)"
                  role="dialog" aria-modal="true" aria-labelledby="budget-modal-title"
                  class="w-full max-w-2xl max-h-[90vh] flex flex-col bg-white dark:bg-gray-900 rounded-2xl shadow-2xl overflow-hidden">
                @csrf
                <input type="hidden" name="_method" :value="editing ? 'PUT' : 'POST'">

                <div class="flex items-center justify-between gap-3 px-6 py-4 border-b border-gray-100 dark:border-gray-800 shrink-0">
                    <h3 id="budget-modal-title" class="text-sm font-bold text-gray-900 dark:text-white" x-text="editing ? 'Edit Transaction' : 'Add Transaction'"></h3>
                    <button type="button" @click="close()" :disabled="saving" aria-label="Close"
                            class="p-1.5 text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 rounded-lg transition cursor-pointer">✕</button>
                </div>

                <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-6 py-5 space-y-4">
                    <div>
                        <label for="budget-label" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Label <span class="font-normal text-gray-500 dark:text-gray-400">(optional)</span></label>
                        <input type="text" id="budget-label" name="label" x-model="label" maxlength="100" placeholder="e.g. December server costs"
                               class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="errors.label ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                        <p x-show="errors.label" x-text="(errors.label || [])[0]" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                        <p x-show="editing ? batchSize > 1 : rows.length > 1" class="text-[11px] text-gray-500 dark:text-gray-400 mt-1"
                           x-text="editing ? `Changing this updates all ${batchSize} transactions saved together.` : `Applies to all ${rows.length} transactions below.`"></p>
                        <p x-show="billing" class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">The client sees this label as the note on the invoice.</p>
                    </div>

                    <template x-for="(row, i) in rows" :key="row.id">
                        <div class="space-y-4" :class="rows.length > 1 && 'rounded-2xl border border-gray-200 dark:border-gray-700 p-4'">
                            <div class="flex items-center justify-between gap-3" x-show="rows.length > 1">
                                <h4 class="text-xs font-bold text-gray-900 dark:text-white" x-text="`Transaction ${i + 1}`"></h4>
                                <button type="button" @click="remove(row.id)" :disabled="saving" :aria-label="`Remove transaction ${i + 1}`"
                                        class="text-xs font-semibold text-gray-500 hover:text-rose-600 transition cursor-pointer">Remove</button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                {{-- Jenis transaksi. Nama radio memakai id baris (bukan index) supaya pilihan tidak tertukar saat baris dihapus. --}}
                                <fieldset class="sm:col-span-2">
                                    <legend class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tipe Transaksi <span class="text-rose-500">*</span></legend>
                                    <input type="hidden" :name="`entries[${i}][type]`" :value="row.type">
                                    <div class="grid grid-cols-2 gap-3">
                                        <label class="relative flex items-center justify-center gap-2 px-3.5 py-3 rounded-xl border text-sm font-bold transition cursor-pointer"
                                            :class="row.type === 'expense' ? 'border-rose-500 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400' : 'border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400'">
                                            <input type="radio" :name="`type-${row.id}`" value="expense" x-model="row.type" class="sr-only">
                                            <span aria-hidden="true">&minus;</span> Pengeluaran
                                        </label>
                                        <label class="relative flex items-center justify-center gap-2 px-3.5 py-3 rounded-xl border text-sm font-bold transition cursor-pointer"
                                            :class="row.type === 'income' ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400'">
                                            <input type="radio" :name="`type-${row.id}`" value="income" x-model="row.type" class="sr-only">
                                            <span aria-hidden="true">+</span> Pemasukan
                                        </label>
                                    </div>
                                    @if($canBill)
                                    <div x-show="row.type === 'income' && !editing" class="mt-3">
                                        <div class="grid grid-cols-2 gap-3">
                                            @foreach(['received' => 'Already received', 'invoice' => 'Bill the client'] as $billValue => $billLabel)
                                            <label class="relative flex items-center justify-center px-3.5 py-2.5 rounded-xl border text-xs font-semibold transition cursor-pointer"
                                                :class="bill === '{{ $billValue }}' ? 'border-blue-500 bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400' : 'border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400'">
                                                <input type="radio" :name="`bill-${row.id}`" value="{{ $billValue }}" x-model="bill" class="sr-only">
                                                {{ $billLabel }}
                                            </label>
                                            @endforeach
                                        </div>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5"
                                           x-text="(bill === 'invoice' ? 'Creates a draft invoice. It counts as income once the invoice is marked paid.' : 'Recorded as income now. Use this only for money that has no invoice.') + (incomeRows.length > 1 ? ` Applies to all ${incomeRows.length} income rows.` : '')"></p>
                                    </div>
                                    @else
                                    <p x-show="row.type === 'income'" class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">Only for income without an invoice. Client payments appear here automatically once their invoice is marked paid.</p>
                                    @endif
                                </fieldset>

                                <div x-show="!isBilled(row)">
                                    <label :for="`budget-entry_date-${row.id}`" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Date <span class="text-rose-500">*</span></label>
                                    <input type="date" :id="`budget-entry_date-${row.id}`" :name="`entries[${i}][entry_date]`" x-model="row.entry_date" required :disabled="isBilled(row)"
                                           class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="error(i, 'entry_date') ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                                    <p x-show="error(i, 'entry_date')" x-text="error(i, 'entry_date')" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                                <div x-show="!isBilled(row)">
                                    <label :for="`budget-category-${row.id}`" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Category <span class="text-rose-500">*</span></label>
                                    <input type="text" maxlength="100" placeholder="e.g. Server, Software, Consultant, Design..." :id="`budget-category-${row.id}`" :name="`entries[${i}][category]`" x-model="row.category" required :disabled="isBilled(row)"
                                           class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="error(i, 'category') ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                                    <p x-show="error(i, 'category')" x-text="error(i, 'category')" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                                <div :class="isBilled(row) && 'sm:col-span-2'">
                                    <label :for="`budget-amount-${row.id}`" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Amount (Rp) <span class="text-rose-500">*</span></label>
                                    <input type="number" step="0.01" :min="isBilled(row) ? 0.01 : 0" placeholder="0" :id="`budget-amount-${row.id}`" :name="`entries[${i}][amount]`" x-model="row.amount" required
                                           class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="error(i, 'amount') ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                                    <p x-show="error(i, 'amount')" x-text="error(i, 'amount')" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                                <div x-show="!isBilled(row)">
                                    <label :for="`budget-reference-${row.id}`" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Reference / Invoice No. / PO</label>
                                    <input type="text" maxlength="100" placeholder="e.g. INV-2026-001" :id="`budget-reference-${row.id}`" :name="`entries[${i}][reference]`" x-model="row.reference" :disabled="isBilled(row)"
                                           class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="error(i, 'reference') ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                                    <p x-show="error(i, 'reference')" x-text="error(i, 'reference')" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                                <div class="sm:col-span-2">
                                    <label :for="`budget-description-${row.id}`" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Transaction Description <span class="text-rose-500">*</span></label>
                                    <input type="text" maxlength="255" placeholder="Describe the transaction details..." :id="`budget-description-${row.id}`" :name="`entries[${i}][description]`" x-model="row.description" required
                                           class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="error(i, 'description') ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                                    <p x-show="error(i, 'description')" x-text="error(i, 'description')" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>

                                {{-- Lampiran (opsional) --}}
                                <div class="sm:col-span-2" x-show="!isBilled(row)">
                                    <label :for="`budget-attachment-${row.id}`" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Attachment <span class="font-normal text-gray-500 dark:text-gray-400">(optional)</span></label>
                                    <div x-show="row.attachment" class="flex items-center justify-between gap-3 mb-2 text-xs">
                                        <span class="min-w-0 truncate text-gray-700 dark:text-gray-300" :class="row.removeAttachment && 'line-through'" x-text="row.attachment"></span>
                                        <button type="button" @click="row.removeAttachment = !row.removeAttachment" class="shrink-0 font-semibold text-gray-500 hover:text-rose-600 transition cursor-pointer"
                                                x-text="row.removeAttachment ? 'Keep file' : 'Remove file'"></button>
                                        <input type="hidden" :name="`entries[${i}][remove_attachment]`" :value="row.removeAttachment ? 1 : 0">
                                    </div>
                                    <input type="file" :id="`budget-attachment-${row.id}`" :name="`entries[${i}][attachment]`" :disabled="isBilled(row)"
                                           accept="{{ '.' . implode(',.', \App\Http\Controllers\Web\BudgetWebController::ATTACHMENT_TYPES) }}"
                                           class="w-full border border-dashed rounded-xl px-3.5 py-2.5 text-xs text-gray-700 dark:text-gray-300 cursor-pointer"
                                           :class="error(i, 'attachment') ? 'border-rose-500' : 'border-gray-200 dark:border-gray-700'">
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">Receipt or proof of payment. PDF, image, Word or Excel, up to 10 MB.<span x-show="row.attachment"> Choosing a new file replaces the current one.</span></p>
                                    <p x-show="error(i, 'attachment')" x-text="error(i, 'attachment')" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                            </div>
                        </div>
                    </template>

                    <button type="button" x-show="!editing" @click="add()" :disabled="saving || rows.length >= max"
                            class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 border border-dashed border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-xl transition cursor-pointer disabled:opacity-60">
                        <span aria-hidden="true">+</span> Add another transaction
                    </button>

                    @if($canBill)
                    {{-- Data invoice; x-if supaya kolomnya tidak ikut terkirim atau tervalidasi saat tidak menagih. --}}
                    <template x-if="billing">
                        <div class="rounded-2xl border border-gray-200 dark:border-gray-700 p-4 space-y-4">
                            <input type="hidden" name="bill_client" value="1">
                            <h4 class="text-xs font-bold text-gray-900 dark:text-white">Invoice details</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="sm:col-span-2">
                                    <label for="budget-inv-client_id" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Client <span class="text-rose-500">*</span></label>
                                    <select id="budget-inv-client_id" name="client_id" x-model="invoice.client_id" required
                                            class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="errors.client_id ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                                        <option value="">Choose a client</option>
                                        @foreach($billClients as $billClient)
                                            <option value="{{ $billClient->id }}">{{ $billClient->name }} ({{ $billClient->email }})</option>
                                        @endforeach
                                    </select>
                                    @if($billClients->isEmpty())
                                        <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-1">There are no active client accounts yet. Add a client user first.</p>
                                    @endif
                                    <p x-show="errors.client_id" x-text="(errors.client_id || [])[0]" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                                <div>
                                    <label for="budget-inv-issue_date" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Invoice date <span class="text-rose-500">*</span></label>
                                    <input type="date" required id="budget-inv-issue_date" name="issue_date" x-model="invoice.issue_date"
                                           class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="errors.issue_date ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                                    <p x-show="errors.issue_date" x-text="(errors.issue_date || [])[0]" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                                <div>
                                    <label for="budget-inv-due_date" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Due date <span class="text-rose-500">*</span></label>
                                    <input type="date" required :min="invoice.issue_date" id="budget-inv-due_date" name="due_date" x-model="invoice.due_date"
                                           class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="errors.due_date ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                                    <p x-show="errors.due_date" x-text="(errors.due_date || [])[0]" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                                <div>
                                    <label for="budget-inv-tax" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tax (%) <span class="font-normal text-gray-500 dark:text-gray-400">(optional)</span></label>
                                    <input type="number" min="0" max="100" step="0.01" placeholder="0" id="budget-inv-tax" name="tax" x-model="invoice.tax"
                                           class="w-full bg-gray-50/80 dark:bg-gray-800/80 border rounded-xl px-3.5 py-2.5 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" :class="errors.tax ? 'border-rose-500' : 'border-gray-200/80 dark:border-gray-700'">
                                    <p x-show="errors.tax" x-text="(errors.tax || [])[0]" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                                <div>
                                    <p class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Invoice total</p>
                                    <p class="py-2 text-sm font-bold text-gray-900 dark:text-white" x-text="invoiceTotal"></p>
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="budget-inv-invoice_attachment" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Attachment <span class="font-normal text-gray-500 dark:text-gray-400">(optional)</span></label>
                                    <input type="file" id="budget-inv-invoice_attachment" name="invoice_attachment"
                                           accept="{{ '.' . implode(',.', \App\Http\Controllers\Web\BudgetWebController::ATTACHMENT_TYPES) }}"
                                           class="w-full border border-dashed rounded-xl px-3.5 py-2.5 text-xs text-gray-700 dark:text-gray-300 cursor-pointer"
                                           :class="errors.invoice_attachment ? 'border-rose-500' : 'border-gray-200 dark:border-gray-700'">
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">Attached to the invoice, so the client can open it. PDF, image, Word or Excel, up to 10 MB.</p>
                                    <p x-show="errors.invoice_attachment" x-text="(errors.invoice_attachment || [])[0]" class="text-[11px] text-rose-600 dark:text-rose-400 mt-1"></p>
                                </div>
                            </div>
                        </div>
                    </template>
                    @endif
                </div>

                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 shrink-0">
                    <p x-show="message" x-text="message" role="alert" class="text-xs font-semibold text-rose-600 dark:text-rose-400 mb-3"></p>
                    <div class="flex items-center justify-end gap-3">
                        <button type="button" @click="close()" :disabled="saving"
                                class="px-4 py-2.5 text-xs font-semibold text-gray-600 dark:text-gray-300 rounded-xl transition cursor-pointer">Cancel</button>
                        <button type="submit" :disabled="saving"
                                class="inline-flex items-center justify-center px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl transition-all cursor-pointer disabled:opacity-60"
                                x-text="saving ? 'Saving...' : submitText">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </template>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', function () {
    Alpine.data('budgetForm', function () {
        const maxFile = {{ \App\Http\Controllers\Web\BudgetWebController::MAX_FILE_KB }} * 1024;
        const maxTotal = {{ \App\Http\Controllers\Web\BudgetWebController::MAX_TOTAL_KB }} * 1024;
        let nextId = 1;
        const blank = (type, date) => ({ id: nextId++, type: type, entry_date: date, category: '', amount: '', reference: '', description: '', attachment: null, removeAttachment: false });
        const createUrl = @js(route('budget.store', $project));
        const today = @js(date('Y-m-d'));
        const canBill = @js($canBill);
        const newInvoice = () => ({ client_id: @js((string) ($project->client_id ?? '')), issue_date: today, due_date: @js(now()->addDays(14)->format('Y-m-d')), tax: '' });

        return {
            max: {{ \App\Http\Controllers\Web\BudgetWebController::MAX_ENTRIES }},
            open: false,
            editing: false,
            url: createUrl,
            label: '',
            batchSize: 1,
            opener: null,
            rows: [blank('expense', today)],
            errors: {},
            message: '',
            saving: false,
            bill: 'received',
            invoice: newInvoice(),

            // Kembali dari halaman invoice (tombol Back) memulihkan modal lama yang sudah tersimpan.
            init() {
                window.addEventListener('pageshow', (e) => { if (e.persisted && this.saving) window.location.reload(); });
            },
            get incomeRows() {
                return this.rows.filter((row) => row.type === 'income');
            },
            get billing() {
                return canBill && !this.editing && this.bill === 'invoice' && this.incomeRows.length > 0;
            },
            isBilled(row) {
                return this.billing && row.type === 'income';
            },
            get invoiceTotal() {
                const subtotal = this.incomeRows.reduce((sum, row) => sum + (parseFloat(row.amount) || 0), 0);
                return 'Rp ' + (subtotal * (1 + (parseFloat(this.invoice.tax) || 0) / 100)).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            },
            get submitText() {
                if (this.editing) return 'Save Changes';
                if (this.billing) return this.incomeRows.length === this.rows.length ? 'Create Draft Invoice' : 'Save & Create Draft Invoice';
                return this.rows.length > 1 ? `Save ${this.rows.length} Transactions` : 'Save Transaction';
            },

            // Isian tambah yang belum disimpan tetap ada kalau modal ditutup lalu dibuka lagi.
            openCreate() {
                if (this.editing) {
                    this.editing = false;
                    this.url = createUrl;
                    this.label = '';
                    this.rows = [blank('expense', today)];
                }
                this.show();
            },
            openEdit(entry) {
                const { url, label, batchSize, ...fields } = entry;
                this.editing = true;
                this.url = url;
                this.label = label;
                this.batchSize = batchSize;
                this.rows = [{ ...blank(fields.type, fields.entry_date), ...fields }];
                this.show();
            },
            show() {
                this.errors = {};
                this.message = '';
                this.opener = document.activeElement;
                this.open = true;
                document.body.style.overflow = 'hidden';
                // x-show baru tampil di frame berikutnya; fokus ke elemen tersembunyi diabaikan browser.
                setTimeout(() => document.getElementById('budget-label')?.focus(), 60);
            },
            close() {
                if (!this.open || this.saving) return;
                this.open = false;
                document.body.style.overflow = '';
                this.opener?.focus();
            },

            error(i, field) {
                return (this.errors[`entries.${i}.${field}`] || [])[0] || '';
            },
            // Baris baru mewarisi tipe & tanggal baris terakhir, biasanya sama saat input banyak nota.
            add() {
                const last = this.rows[this.rows.length - 1];
                const row = blank(last.type, last.entry_date);
                this.rows.push(row);
                this.$nextTick(() => document.getElementById(`budget-${this.isBilled(row) ? 'amount' : 'category'}-${row.id}`)?.focus());
            },
            remove(id) {
                this.rows = this.rows.filter((row) => row.id !== id);
                this.errors = {};
                this.message = '';
            },
            async submit(form) {
                if (this.saving) return;
                this.errors = {};
                this.message = '';

                let total = 0;
                this.rows.forEach((row, i) => {
                    const file = document.getElementById(`budget-attachment-${row.id}`)?.files[0];
                    if (!file || this.isBilled(row)) return;
                    total += file.size;
                    if (file.size > maxFile) this.errors[`entries.${i}.attachment`] = ['This file is larger than 10 MB.'];
                });
                const invoiceFile = document.getElementById('budget-inv-invoice_attachment')?.files[0];
                if (invoiceFile) {
                    total += invoiceFile.size;
                    if (invoiceFile.size > maxFile) this.errors.invoice_attachment = ['This file is larger than 10 MB.'];
                }
                if (Object.keys(this.errors).length) {
                    this.message = 'Nothing was saved. Please check the marked fields.';
                    return;
                }
                if (total > maxTotal) {
                    this.message = 'The attachments are larger than 50 MB in total. Save the transactions in smaller batches.';
                    return;
                }

                this.saving = true;
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: new FormData(form),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok) {
                        if (data.redirect) window.location.href = data.redirect;
                        else window.location.reload();
                        return;
                    }
                    this.errors = data.errors || {};
                    this.message = res.status === 422 ? 'Nothing was saved. Please check the marked fields.'
                        : res.status === 419 ? 'Your session has expired. Reload the page and try again.'
                        : res.status === 403 && data.message ? data.message
                        : 'The transaction could not be saved. Please try again.';
                } catch (e) {
                    this.message = 'Connection lost. Check the transaction history before trying again.';
                }
                this.saving = false;
            },
        };
    });
});
</script>
@endpush

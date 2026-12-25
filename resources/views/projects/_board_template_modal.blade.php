{{-- Pilih template kolom board. Dibuka lewat event window "open-board-template". --}}
<div x-data="boardTemplateModal()" @open-board-template.window="openModal()" @keydown.escape.window="close()">
    <template x-teleport="body">
        <div x-show="show" x-cloak
            class="fixed inset-0 z-[100] w-screen h-screen flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto"
            @click.self="close()">
            <div class="bg-white dark:bg-gray-850 rounded-3xl border border-gray-200 dark:border-gray-700 shadow-2xl w-full max-w-3xl max-h-[90vh] overflow-hidden flex flex-col"
                role="dialog" aria-modal="true" aria-labelledby="board-template-title" @click.stop>
                <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-3 shrink-0">
                    <div>
                        <h3 id="board-template-title" class="text-base font-black text-gray-900 dark:text-white">Choose a Board Template</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Replaces the board columns for everyone in this project. No tasks are deleted.</p>
                    </div>
                    <button type="button" @click="close()" aria-label="Close"
                        class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 overflow-y-auto flex-1 min-h-0">
                    <p x-show="loading" class="text-xs text-gray-500 dark:text-gray-400 text-center py-8">Loading templates...</p>
                    <p x-show="error" x-text="error" class="text-xs text-red-600 dark:text-red-400 text-center py-4"></p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-for="t in templates" :key="t.id">
                            <button type="button" @click="selected = t" :aria-pressed="selected?.id === t.id"
                                class="text-left p-4 rounded-2xl border transition cursor-pointer"
                                :class="selected?.id === t.id ? 'border-blue-500 ring-2 ring-blue-500/20 bg-blue-50/50 dark:bg-blue-950/20' : 'border-gray-200 dark:border-gray-700 hover:border-blue-300'">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-gray-900 dark:text-white" x-text="t.name"></span>
                                    <span x-show="t.category" x-text="t.category"
                                        class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 shrink-0"></span>
                                </span>
                                <span class="block text-[11px] text-gray-500 dark:text-gray-400 mt-1" x-text="t.description"></span>
                                <span class="flex flex-wrap gap-1.5 mt-3">
                                    <template x-for="(c, i) in t.columns" :key="i">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold" :class="c.badge">
                                            <span class="w-1.5 h-1.5 rounded-full" :class="c.dot"></span>
                                            <span x-text="c.name"></span>
                                        </span>
                                    </template>
                                </span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/60 border-t border-gray-100 dark:border-gray-800 shrink-0 space-y-3">
                    <template x-if="selected && selected.moves.length">
                        <div class="text-xs text-gray-600 dark:text-gray-300">
                            <p class="font-bold mb-1">Where your tasks will go</p>
                            <ul class="space-y-0.5">
                                <template x-for="(m, i) in selected.moves" :key="i">
                                    <li><span x-text="m.from"></span> (<span x-text="m.count"></span>) &rarr; <strong x-text="m.to"></strong></li>
                                </template>
                            </ul>
                        </div>
                    </template>
                    <div class="flex items-center justify-end gap-2.5">
                        <button type="button" @click="close()"
                            class="px-4 py-2 text-xs font-semibold text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 cursor-pointer">Cancel</button>
                        <button type="button" @click="apply()" :disabled="!selected || saving"
                            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition disabled:opacity-50 cursor-pointer"
                            x-text="saving ? 'Applying...' : 'Apply Template'">Apply Template</button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
    function boardTemplateModal() {
        return {
            show: false, loading: false, saving: false, error: '', templates: [], selected: null,

            async openModal() {
                this.show = true;
                this.error = '';
                this.selected = null;
                this.templates = [];
                this.loading = true;
                try {
                    // Selalu ambil ulang: jumlah task per kolom bisa sudah berubah.
                    const res = await fetch(@json(route('board-columns.templates', $project)), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error(res.status);
                    this.templates = (await res.json()).templates;
                } catch (e) {
                    this.error = 'Could not load templates. Please try again.';
                } finally {
                    this.loading = false;
                }
            },

            close() {
                if (!this.saving) this.show = false;
            },

            async apply() {
                if (!this.selected || this.saving) return;
                this.saving = true;
                this.error = '';
                try {
                    const res = await fetch(@json(route('board-columns.apply-template', $project)), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                        },
                        body: JSON.stringify({ template_id: this.selected.id }),
                    });
                    if (!res.ok) throw new Error(res.status);
                    window.location.reload();
                } catch (e) {
                    this.error = 'Could not apply the template. Your board was not changed.';
                    this.saving = false;
                }
            },
        };
    }
</script>

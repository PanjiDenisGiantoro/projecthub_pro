@extends('layouts.app')
@section('title', 'Recurring Tasks — ' . $project->name)
@section('page-title', 'Recurring Tasks')

@section('content')
<div class="py-4" x-data="{showForm:false, freq:'daily'}">
    <nav class="text-sm text-gray-500 mb-4">
        <a href="{{ route('projects.show', $project) }}" class="hover:text-blue-600">{{ $project->name }}</a>
        <span class="mx-2">/</span><span class="text-gray-700">Recurring Tasks</span>
    </nav>

    <div class="flex justify-between items-center mb-5 flex-wrap gap-3">
        <div class="flex items-center gap-3">
            <p class="text-sm text-gray-500">{{ $definitions->total() }} definisi terdaftar</p>
            <form method="GET" class="flex gap-2">
                <select name="is_active" onchange="this.form.submit()" class="text-sm border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="">All Statuses</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
                @if(request()->filled('is_active'))
                    <a href="{{ route('recurring.index', $project) }}" class="text-sm text-gray-400 hover:text-gray-600 px-2 py-2">✕ Reset</a>
                @endif
            </form>
        </div>
        @if(!auth()->user()->hasRole('client'))
        <button @click="showForm=!showForm"
                class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span x-text="showForm ? 'Cancel' : 'Add'"></span>
        </button>
        @endif
    </div>

    @if(!auth()->user()->hasRole('client'))
    <div x-show="showForm" x-cloak class="bg-white rounded-xl border border-blue-200 p-5 mb-5">
        <h4 class="text-sm font-semibold text-gray-700 mb-4">New Definition</h4>
        <form method="POST" action="{{ route('recurring.store', $project) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-gray-600 mb-1">Task Title *</label>
                <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-gray-600 mb-1">Description</label>
                <textarea name="description" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Frekuensi *</label>
                <select name="frequency" required x-model="freq"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="daily">Daily</option>
                    <option value="weekly">Weekly</option>
                    <option value="biweekly">Every 2 weeks</option>
                    <option value="monthly">Monthly</option>
                </select>
            </div>
            <div x-show="freq==='weekly' || freq==='biweekly'" x-cloak>
                <label class="block text-xs font-medium text-gray-600 mb-1">Day (for Weekly / Every 2 weeks)</label>
                <select name="day_of_week" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="1" selected>Monday</option>
                    <option value="2">Tuesday</option>
                    <option value="3">Wednesday</option>
                    <option value="4">Thursday</option>
                    <option value="5">Friday</option>
                    <option value="6">Saturday</option>
                    <option value="0">Sunday</option>
                </select>
            </div>
            <div x-show="freq==='monthly'" x-cloak>
                <label class="block text-xs font-medium text-gray-600 mb-1">Date (for Monthly)</label>
                <input type="number" name="day_of_month" value="1" min="1" max="28" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-[11px] text-gray-400 mt-1">Max. day 28 so it applies to every month.</p>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Milestone (opsional)</label>
                <select name="milestone_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">— None —</option>
                    @foreach($milestones as $m)
                    <option value="{{ $m->id }}">{{ $m->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Assignee</label>
                <select name="assigned_to" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">— None —</option>
                    @foreach($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Priority *</label>
                <select name="priority" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Due Offset (days)</label>
                <input type="number" name="due_offset_days" value="1" min="0" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Est. Jam</label>
                <input type="number" name="estimated_hours" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg">Save</button>
            </div>
        </form>
    </div>
    @endif

    <div class="flex justify-end mb-2">
        <x-per-page />
    </div>
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        @if($definitions->isEmpty())
        <div class="text-center py-12 text-gray-400">
            <p class="text-3xl mb-2">🔄</p>
            <p class="font-medium text-gray-500">{{ request()->filled('is_active') ? 'No definitions with this status.' : 'No recurring tasks yet.' }}</p>
        </div>
        @else
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Title</th>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Frekuensi</th>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Assignee</th>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Last Generated</th>
                    <th class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase">Tasks Created</th>
                    @if(!auth()->user()->hasRole('client'))
                    <th class="px-4 py-3"></th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($definitions as $def)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-800">{{ $def->title }}</td>
                    <td class="px-4 py-3 text-gray-600 capitalize">{{ $def->frequency }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $def->assignee?->name ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $def->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $def->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-xs">{{ $def->last_generated_at?->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-3 text-center text-gray-600">{{ $def->tasks_count }}</td>
                    @if(!auth()->user()->hasRole('client'))
                    <td class="px-4 py-3 text-right">
                        <div class="flex gap-3 justify-end items-center">
                            <form method="POST" action="{{ route('recurring.generateNow', [$project, $def]) }}"
                                  data-confirm-submit="Create a task from &quot;{{ $def->title }}&quot; now?" data-confirm-btn="Yes, generate">
                                @csrf
                                <button type="submit" class="text-xs text-blue-600 hover:text-blue-800 font-medium">Generate Now</button>
                            </form>
                            <form method="POST" action="{{ route('recurring.destroy', [$project, $def]) }}"
                                  data-confirm-delete="{{ $def->title }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-500 hover:text-red-700">Delete</button>
                            </form>
                        </div>
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
        @if($definitions->hasPages())
        <div class="px-4 py-3 border-t border-gray-100">{{ $definitions->links() }}</div>
        @endif
        @endif
    </div>
</div>
@endsection

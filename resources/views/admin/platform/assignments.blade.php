@extends('layouts.admin')

@section('content')
    @php
        $modeMeta = [
            'disabled' => ['label' => __('Disabled'), 'class' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400'],
            'pilot' => ['label' => __('Pilot Mode'), 'class' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'],
            'enabled' => ['label' => __('Enabled'), 'class' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'],
        ];
        $currentModeMeta = $modeMeta[$accessMode] ?? $modeMeta['enabled'];
        $teacherSearchEndpoint = \Illuminate\Support\Facades\Route::has('admin.platform.quizzes.teachers-search')
            ? route('admin.platform.quizzes.teachers-search')
            : url('/admin/quizzes/teachers-search');
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Assignments & Homework Hub') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Global monitoring of homework assignments, AI grading, and student submissions.') }}</p>
            </div>
            <div class="shrink-0">
                <a href="{{ \Illuminate\Support\Facades\Route::has('admin.platform.assignments.export') ? route('admin.platform.assignments.export') : url('/admin/assignments/export-dataset') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl px-5 text-xs sm:text-sm font-bold no-underline transition-premium hover:opacity-90 whitespace-nowrap"
                    style="background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; padding-inline: 1.25rem;">
                    <i data-lucide="download" class="w-4 h-4 text-indigo-600 dark:text-indigo-400"></i>
                    <span>{{ __('Export Training Dataset (CSV)') }}</span>
                </a>
            </div>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Total Assignments') }}</p>
                <p class="app-title text-2xl font-black mt-1">{{ number_format($overview['total_count'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Open Now') }}</p>
                <p class="text-2xl font-black mt-1 text-emerald-600 dark:text-emerald-400">{{ number_format($overview['open_count'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Auto-Graded') }}</p>
                <p class="text-2xl font-black mt-1 text-indigo-600 dark:text-indigo-400">{{ number_format($overview['structured_count'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Feature Mode') }}</p>
                <div class="mt-1.5">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold {{ $currentModeMeta['class'] }}">
                        {{ $currentModeMeta['label'] }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Feature Flag & Beta Pilot Control -->
        <div class="premium-card p-4 sm:p-6">
            <form action="{{ route('admin.platform.assignments.access') }}" method="POST" class="space-y-4">
                @csrf
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="app-title text-base font-black">{{ __('Assignments Access Control') }}</h2>
                        <p class="app-muted text-xs mt-0.5">{{ __('Control who can access the assignments feature during beta testing and data collection.') }}</p>
                    </div>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl px-5 text-xs sm:text-sm font-bold text-white shadow-md transition-premium hover:opacity-95 cursor-pointer whitespace-nowrap shrink-0"
                        style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 44px; padding-inline: 1.25rem;">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>{{ __('Save Access Settings') }}</span>
                    </button>
                </div>

                <!-- Mode Selector -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label class="flex items-center gap-3 p-3.5 rounded-xl cursor-pointer transition-premium"
                        style="background: var(--surface-muted); border: 1px solid {{ $accessMode === 'disabled' ? '#f43f5e' : 'var(--border-primary)' }};">
                        <input type="radio" name="mode" value="disabled" @checked($accessMode === 'disabled')>
                        <span class="app-title text-xs sm:text-sm font-bold">{{ __('Disabled for everyone') }}</span>
                    </label>
                    <label class="flex items-center gap-3 p-3.5 rounded-xl cursor-pointer transition-premium"
                        style="background: var(--surface-muted); border: 1px solid {{ $accessMode === 'pilot' ? '#f59e0b' : 'var(--border-primary)' }};">
                        <input type="radio" name="mode" value="pilot" @checked($accessMode === 'pilot')>
                        <span class="app-title text-xs sm:text-sm font-bold">{{ __('Pilot teachers only') }}</span>
                    </label>
                    <label class="flex items-center gap-3 p-3.5 rounded-xl cursor-pointer transition-premium"
                        style="background: var(--surface-muted); border: 1px solid {{ $accessMode === 'enabled' ? '#10b981' : 'var(--border-primary)' }};">
                        <input type="radio" name="mode" value="enabled" @checked($accessMode === 'enabled')>
                        <span class="app-title text-xs sm:text-sm font-bold">{{ __('Enabled for everyone') }}</span>
                    </label>
                </div>

                <!-- Pilot Teachers Picker -->
                <div id="pilot-teachers-section" class="space-y-3" style="{{ $accessMode === 'pilot' ? '' : 'display: none;' }}">
                    <div class="relative" id="pilot-picker"
                        data-endpoint="{{ $teacherSearchEndpoint }}"
                        data-loading-text="{{ __('Loading...') }}">
                        <label for="pilot-teacher-input" class="app-soft text-[11px] font-bold block mb-1.5">{{ __('Add Pilot Teacher') }}</label>
                        <div style="position: relative; max-width: 420px;">
                            <div class="pointer-events-none app-soft"
                                style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; display: flex; align-items: center;">
                                <i data-lucide="user-plus" class="w-4 h-4"></i>
                            </div>
                            <input id="pilot-teacher-input" type="text" autocomplete="off"
                                class="w-full rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                                style="width: 100%; background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important;"
                                placeholder="{{ __('Type teacher name to search...') }}">
                        </div>
                        <ul id="pilot-results-list"
                            class="hidden absolute z-30 mt-1 rounded-xl shadow-xl overflow-y-auto"
                            style="width: 100%; max-width: 420px; background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary); max-height: 200px;">
                        </ul>
                    </div>

                    <div id="pilot-chips-container" class="flex flex-wrap gap-2">
                        @forelse($pilotTeachers as $pt)
                            <span class="pilot-chip inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300" data-id="{{ $pt->id }}">
                                <input type="hidden" name="pilot_teacher_ids[]" value="{{ $pt->id }}">
                                <span>{{ $pt->name }}</span>
                                <button type="button" class="js-remove-pilot hover:text-rose-600 cursor-pointer" aria-label="{{ __('Remove') }}">×</button>
                            </span>
                        @empty
                            <p id="pilot-empty-msg" class="app-soft text-xs font-bold">{{ __('No pilot teachers selected yet.') }}</p>
                        @endforelse
                    </div>
                </div>
            </form>
        </div>

        <!-- Filters (single smart search + safe selects) -->
        <div class="premium-card p-4 sm:p-5">
            <form action="{{ route('admin.platform.assignments') }}" method="GET" class="space-y-3">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                    <div style="position: relative; flex: 1 1 260px; min-width: 220px;">
                        <div class="pointer-events-none app-soft"
                            style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; display: flex; align-items: center;">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}" maxlength="255"
                            aria-label="{{ __('Search Assignments') }}"
                            class="w-full rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="width: 100%; background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important;"
                            placeholder="{{ __('Search assignment title or teacher name...') }}">
                    </div>

                    <select name="status" aria-label="{{ __('Status') }}"
                        class="rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="flex: 0 1 180px; min-width: 150px; background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="open" @selected(request('status') === 'open')>{{ __('Open Now') }}</option>
                        <option value="upcoming" @selected(request('status') === 'upcoming')>{{ __('Upcoming') }}</option>
                        <option value="closed" @selected(request('status') === 'closed')>{{ __('Closed') }}</option>
                    </select>

                    <select name="grading_mode" aria-label="{{ __('Grading Mode') }}"
                        class="rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="flex: 0 1 200px; min-width: 160px; background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                        <option value="">{{ __('Grading Mode') }}</option>
                        <option value="structured" @selected(request('grading_mode') === 'structured')>{{ __('Structured Auto') }}</option>
                        <option value="manual" @selected(request('grading_mode') === 'manual')>{{ __('Manual') }}</option>
                        <option value="ai" @selected(request('grading_mode') === 'ai')>{{ __('AI Grading') }}</option>
                    </select>

                    <div style="display: flex; align-items: center; gap: 0.5rem; flex: 0 0 auto;">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-5 text-sm font-bold text-white shadow-md transition-premium hover:opacity-95 cursor-pointer whitespace-nowrap"
                            style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 46px; padding-inline: 1.25rem;">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                            <span>{{ __('Filter') }}</span>
                        </button>
                        @if($hasFilters)
                            <a href="{{ route('admin.platform.assignments') }}"
                                title="{{ __('Clear Filters') }}" aria-label="{{ __('Clear Filters') }}"
                                class="inline-flex items-center justify-center rounded-xl transition-premium hover:opacity-90 shrink-0"
                                style="background: var(--danger-soft); border: 1px solid color-mix(in srgb, #f43f5e 25%, transparent); color: #e11d48; width: 46px; height: 46px;">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <!-- Assignments Table -->
        <div class="premium-card overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="min-w-[920px] w-full text-start text-sm border-collapse">
                    <thead style="background: var(--surface-muted); border-bottom: 1px solid var(--border-primary);">
                        <tr>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-start">{{ __('Assignment Title') }}</th>
                            <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-start">{{ __('Teacher & Subject') }}</th>
                            <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Grading Mode') }}</th>
                            <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Start Time') }}</th>
                            <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Due Time') }}</th>
                            <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Max Points') }}</th>
                            <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Submissions (Graded / Total)') }}</th>
                            <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-center">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($assignments as $assignment)
                            @php
                                $isOpen = $assignment->isOpen();
                                $isClosed = $assignment->isClosed();
                                $gMode = $assignment->grading_mode ?? 'structured';
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-premium">
                                <td class="app-title px-6 py-4 font-bold">
                                    <a href="{{ \Illuminate\Support\Facades\Route::has('admin.platform.assignments.show') ? route('admin.platform.assignments.show', $assignment) : url('/admin/assignments/' . $assignment->id) }}"
                                        class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                        {{ $assignment->title }}
                                    </a>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="app-title font-bold text-xs">{{ $assignment->teacher?->name ?? '—' }}</div>
                                    <div class="app-soft text-[11px]">{{ $assignment->subject?->name ?? '—' }}</div>
                                </td>
                                <td class="px-4 py-4 text-center">
                                    @if($gMode === 'structured')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ __('Structured Auto') }}</span>
                                    @elseif($gMode === 'manual')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ __('Manual') }}</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">{{ __('AI Grading') }}</span>
                                    @endif
                                </td>
                                <td class="app-muted px-4 py-4 text-center text-xs font-bold whitespace-nowrap">
                                    {{ $assignment->start_time?->translatedFormat('d M Y · H:i') ?? '—' }}
                                </td>
                                <td class="px-4 py-4 text-center text-xs font-bold text-rose-600 dark:text-rose-400 whitespace-nowrap">
                                    {{ $assignment->due_time?->translatedFormat('d M Y · H:i') ?? '—' }}
                                </td>
                                <td class="app-title px-4 py-4 text-center font-black">{{ rtrim(rtrim(number_format((float) $assignment->total_points, 2, '.', ''), '0'), '.') }}</td>
                                <td class="px-4 py-4 text-center text-xs font-bold text-blue-600 dark:text-blue-400" dir="ltr">
                                    {{ $assignment->graded_submissions }} / {{ $assignment->total_submissions }}
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if ($isOpen)
                                        <span class="inline-flex items-center px-2.5 py-1 text-[11px] font-bold rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                            {{ __('Active') }}
                                        </span>
                                    @elseif ($isClosed)
                                        <span class="inline-flex items-center px-2.5 py-1 text-[11px] font-bold rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                            {{ __('Closed') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 text-[11px] font-bold rounded-full bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                            {{ __('Upcoming') }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="app-soft px-6 py-12 text-center text-sm font-bold">
                                    {{ __('No assignments found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($assignments->hasPages())
                <div class="px-6 py-4" style="border-top: 1px solid var(--border-primary);">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        (function () {
            const section = document.getElementById('pilot-teachers-section');
            document.querySelectorAll('input[name="mode"]').forEach((radio) => {
                radio.addEventListener('change', () => {
                    if (section) section.style.display = radio.value === 'pilot' && radio.checked ? '' : 'none';
                });
            });

            const container = document.getElementById('pilot-picker');
            if (!container) return;

            const endpoint = container.dataset.endpoint;
            const loadingText = container.dataset.loadingText || 'Loading...';
            const input = document.getElementById('pilot-teacher-input');
            const list = document.getElementById('pilot-results-list');
            const chips = document.getElementById('pilot-chips-container');

            let debounceTimer = null;
            let activeRequest = 0;
            let abortController = null;

            function cancelPending() {
                clearTimeout(debounceTimer);
                if (abortController) {
                    abortController.abort();
                    abortController = null;
                }
            }

            function hideList() {
                list.classList.add('hidden');
                list.replaceChildren();
            }

            function bindRemove(btn) {
                btn.addEventListener('click', () => {
                    const chip = btn.closest('.pilot-chip');
                    if (chip) chip.remove();
                });
            }

            document.querySelectorAll('.js-remove-pilot').forEach(bindRemove);

            function addPilotChip(teacher) {
                if (chips.querySelector(`.pilot-chip[data-id="${teacher.id}"]`)) return;
                const emptyMsg = document.getElementById('pilot-empty-msg');
                if (emptyMsg) emptyMsg.remove();

                const span = document.createElement('span');
                span.className = 'pilot-chip inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300';
                span.dataset.id = String(teacher.id);

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'pilot_teacher_ids[]';
                hidden.value = String(teacher.id);

                const label = document.createElement('span');
                label.textContent = teacher.name;

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'js-remove-pilot hover:text-rose-600 cursor-pointer';
                removeBtn.textContent = '×';
                bindRemove(removeBtn);

                span.appendChild(hidden);
                span.appendChild(label);
                span.appendChild(removeBtn);
                chips.appendChild(span);
            }

            async function fetchTeachers(query) {
                cancelPending();
                abortController = new AbortController();
                const requestId = ++activeRequest;
                list.replaceChildren();
                const loadingLi = document.createElement('li');
                loadingLi.className = 'px-4 py-2.5 text-xs font-bold app-soft';
                loadingLi.textContent = loadingText;
                list.appendChild(loadingLi);
                list.classList.remove('hidden');

                try {
                    const url = new URL(endpoint, window.location.origin);
                    url.searchParams.set('q', query);
                    const res = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json' },
                        signal: abortController.signal,
                    });
                    if (!res.ok || requestId !== activeRequest) return;
                    const payload = await res.json();
                    if (requestId !== activeRequest) return;

                    list.replaceChildren();
                    const items = Array.isArray(payload.data) ? payload.data : [];
                    if (items.length === 0) {
                        hideList();
                        return;
                    }
                    items.forEach((teacher) => {
                        const li = document.createElement('li');
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'w-full text-start px-4 py-2.5 text-xs sm:text-sm font-semibold app-title hover:bg-indigo-50 dark:hover:bg-slate-800 cursor-pointer';
                        btn.textContent = teacher.name;
                        btn.addEventListener('click', () => {
                            addPilotChip(teacher);
                            input.value = '';
                            hideList();
                        });
                        li.appendChild(btn);
                        list.appendChild(li);
                    });
                    list.classList.remove('hidden');
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    if (requestId === activeRequest) hideList();
                }
            }

            input.addEventListener('input', () => {
                cancelPending();
                activeRequest++;
                hideList();
                const q = input.value.trim();
                if (q.length < 2) return;
                debounceTimer = setTimeout(() => fetchTeachers(q), 250);
            });

            document.addEventListener('click', (event) => {
                if (!container.contains(event.target)) {
                    cancelPending();
                    hideList();
                }
            });
        })();
    </script>
@endsection

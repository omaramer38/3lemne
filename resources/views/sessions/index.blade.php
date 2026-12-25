@extends('layouts.app')

@section('content')
    @php
        $sessionPayload = $sessions->getCollection()
            ->mapWithKeys(fn($session) => [
                $session->id => [
                    'id' => $session->id,
                    'subject_id' => $session->subject_id,
                    'group_id' => $session->group_id,
                    'title' => $session->title,
                    'description' => $session->description,
                    'mode' => $session->display_mode,
                    'location' => $session->location,
                    'duration' => $session->duration,
                    'session_link' => $session->session_link,
                    'status' => $session->status,
                    'subject' => $session->subject?->only(['id', 'name']),
                    'group' => $session->group?->only(['id', 'name']),
                    'schedule' => collect($session->schedule ?: [])->values()->all(),
                    'is_recurring' => $session->is_recurring,
                    'recurrence_days' => $session->recurrence_days,
                    'recurrence_time' => optional($session->recurrence_time)->format('H:i'),
                    'recurrence_start_date' => optional($session->recurrence_start_date)->toDateString(),
                    'recurrence_end_date' => optional($session->recurrence_end_date)->toDateString(),
                ],
            ]);
    @endphp

    <div class="space-y-10 pb-40">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 tracking-tight">{{ __('Sessions') }}</h1>

            <button id="openAddSessionButton" type="button" onclick="openAddModal()"
                class="flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 text-white font-medium hover:bg-blue-700 active:scale-95 transition shadow-sm w-full md:w-auto">
                <i data-lucide="plus" class="w-5 h-5"></i>
                {{ __('Add Session') }}
            </button>
        </div>

        <form method="GET" action="{{ route('sessions.index') }}" class="flex items-center gap-3">
            <div class="relative w-full md:max-w-md">
                <div class="absolute inset-y-0 left-3 flex items-center text-gray-400 pointer-events-none">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </div>

                <input type="text" id="searchInput" name="q" value="{{ $search ?? '' }}" placeholder="{{ __('Search sessions...') }}"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition shadow-sm bg-white">
            </div>

            <button type="submit"
                class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 text-white hover:bg-blue-700 active:scale-95 transition shadow-sm">
                <i data-lucide="search" class="w-4 h-4"></i>
                {{ __('Search') }}
            </button>

            @if(!empty($search))
                <a href="{{ route('sessions.index') }}"
                    class="px-3 py-2.5 rounded-xl bg-gray-100 text-gray-600 hover:bg-gray-200 text-sm font-medium transition">
                    {{ __('Clear') }}
                </a>
            @endif
        </form>

        <div id="sessionsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($sessions as $session)
                <div class="block bg-white rounded-2xl p-5 border border-gray-100 hover:shadow-md hover:-translate-y-1 transition duration-200"
                    data-session-id="{{ $session->id }}">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800">{{ $session->title }}</h2>
                            <p class="text-sm text-gray-500">
                                {{ $session->subject?->name ?? __('No subject') }} •
                                {{ $session->group?->name ?? __('All Groups') }}<br>
                                {{ $session->duration ?? '0' }}{{ __('h session') }}
                            </p>
                        </div>
                        <i data-lucide="calendar" class="w-5 h-5 text-gray-400"></i>
                    </div>

                    <div class="text-sm text-gray-500 space-y-2">
                        @if ($session->is_recurring && !empty($session->recurrence_days))
                            <p class="flex items-center gap-2">
                                <i data-lucide="repeat" class="w-4 h-4"></i>
                                {{ __('Every') }}
                                {{ collect($session->recurrence_days)->map(fn($day) => __(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][$day]))->join(', ') }}
                                {{ __('at') }} {{ optional($session->recurrence_time)->format('H:i') ?? '—' }}
                            </p>
                            @if ($session->recurrence_end_date)
                                <p class="text-sm text-slate-500">{{ __('Until') }} {{ $session->recurrence_end_date->translatedFormat('d M Y') }}</p>
                            @endif
                        @elseif (!empty($session->schedule) && is_array($session->schedule))
                            @foreach ($session->schedule as $item)
                                <p class="flex items-center gap-2">
                                    <i data-lucide="clock" class="w-4 h-4"></i>
                                    {{ \Carbon\Carbon::parse($item['date'])->translatedFormat('D, d M Y') }} {{ __('at') }} {{ $item['time'] }}
                                </p>
                            @endforeach
                        @else
                            <p class="flex items-center gap-2">
                                <i data-lucide="clock" class="w-4 h-4"></i>
                                {{ $session->date?->translatedFormat('D, d M Y') ?? __('No date') }} {{ __('at') }} {{ $session->time?->format('H:i') ?? '' }}
                            </p>
                        @endif

                        <p class="flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-4 h-4"></i>
                            {{ $session->location ?? __('No location') }}
                        </p>

                        @if ($session->session_link)
                            <div class="flex items-center justify-between gap-3 bg-slate-100 rounded-xl p-3">
                                <div class="text-xs text-slate-600 break-words">{{ $session->session_link }}</div>
                                <button type="button" data-link="{{ $session->session_link }}" onclick="copySessionLink(this.dataset.link)"
                                    class="px-3 py-1 bg-blue-600 text-white rounded-lg text-sm">{{ __('Copy') }}</button>
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-3 mt-3">
                            <span
                                class="px-2 py-1 rounded-full text-xs font-semibold {{ $session->status === 'inactive' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                                {{ $session->status === 'inactive' ? __('Canceled') : __('Active') }}
                            </span>

                            <div class="flex items-center gap-2">
                                <a href="{{ route('sessions.edit', $session) }}"
                                    class="px-3 py-1 rounded-lg text-sm bg-amber-100 text-amber-700 hover:bg-amber-200">
                                    {{ __('Edit') }}
                                </a>
                                <form action="{{ route('sessions.cancel', $session) }}" method="POST" class="m-0"
                                    onsubmit="return confirm(@json($session->status === 'inactive' ? __('Restore this session?') : __('Are you sure you want to cancel this session?')))">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="px-3 py-1 rounded-lg text-sm text-white {{ $session->status === 'inactive' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700' }}">
                                        {{ $session->status === 'inactive' ? __('Restore') : __('Cancel') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div
                    class="col-span-full bg-white rounded-2xl p-6 border border-dashed border-gray-300 text-center text-gray-500">
                    {{ __('No sessions yet. Click "Add Session" to create one.') }}
                </div>
            @endforelse
        </div>

        <div class="pt-2">
            {{ $sessions->links() }}
        </div>
    </div>

    <div id="addModal" class="fixed inset-0 bg-slate-900/20 backdrop-blur-sm hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div
                class="bg-white/95 backdrop-brightness-100 rounded-2xl shadow-xl max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-semibold text-gray-800">{{ __('Add New Session') }}</h3>
                    <button onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <form id="sessionForm" action="{{ route('sessions.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div id="sessionFormError"
                        class="hidden rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="subject_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Subject') }}</label>
                            <select id="subject_id" name="subject_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                required>
                                <option value="">{{ __('Select subject') }}</option>
                                @foreach ($teacherSubjects as $subject)
                                    <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                @endforeach
                            </select>
                            <p id="subject_id_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>

                        <div>
                            <label for="group_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Group') }}</label>
                            <select id="group_id" name="group_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">{{ __('All Groups') }}</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">{{ __('Choose the subject first to load its groups.') }}</p>
                            <p id="group_id_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>
                    </div>

                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Session Title') }}</label>
                        <input type="text" id="title" name="title"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="{{ __('Enter session title') }}" required>
                        <p id="title_error" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Description') }}</label>
                        <textarea id="description" name="description" rows="3" maxlength="2000"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="{{ __('Enter session description') }}"></textarea>
                        <p id="description_error" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="mode" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Mode') }}</label>
                            <select id="mode" name="mode"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="in_person">{{ __('In Person') }}</option>
                                <option value="online">{{ __('Online') }}</option>
                            </select>
                            <p id="mode_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>

                        <div>
                            <label for="location" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Location') }}</label>
                            <input type="text" id="location" name="location"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                placeholder="{{ __('Location') }}">
                            <p id="location_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="duration" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Duration (hours)') }}</label>
                            <input type="number" id="duration" name="duration" step="0.5" min="0.5" max="24"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                placeholder="2.0">
                            <p id="duration_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all focus-within:border-emerald-500 focus-within:ring-4 focus-within:ring-emerald-500/10">
                        <div class="flex flex-row items-center justify-between gap-4">
                            <div class="flex flex-col">
                                <label for="is_recurring" class="font-bold text-slate-800 cursor-pointer mb-1">{{ __('Repeat weekly') }}</label>
                                <p class="text-sm text-slate-500">{{ __('Set a weekly repeating slot. Choose the weekdays and the recurring time, then select when this weekly schedule should start and optionally end.') }}</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer flex-shrink-0">
                                <input type="checkbox" id="is_recurring" name="is_recurring" value="1" class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                            </label>
                        </div>

                        <div id="recurrenceSection" class="space-y-4 hidden">
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 mt-5">
                                @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayIndex => $dayLabel)
                                    <label
                                        class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-3 text-sm font-bold text-slate-700 cursor-pointer hover:border-blue-500 hover:bg-blue-50 transition-all shadow-sm">
                                        <input type="checkbox" name="recurrence_days[]" value="{{ $dayIndex }}"
                                            style="width: 1.25rem; height: 1.25rem; flex-shrink: 0; margin: 0; cursor: pointer;"
                                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span class="whitespace-nowrap select-none" style="text-align: start;">{{ __($dayLabel) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label for="recurrence_time"
                                        class="block text-sm font-medium text-gray-700 mb-2">{{ __('Time') }}</label>
                                    <input type="time" id="recurrence_time" name="recurrence_time"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <p class="text-xs text-gray-500 mt-1">{{ __('Time applied to every selected weekday.') }}</p>
                                    <p id="recurrence_time_error" class="text-red-500 text-sm mt-1 hidden"></p>
                                </div>
                                <div>
                                    <label for="recurrence_start_date"
                                        class="block text-sm font-medium text-gray-700 mb-2">{{ __('Start date') }}</label>
                                    <input type="date" id="recurrence_start_date" name="recurrence_start_date"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <p class="text-xs text-gray-500 mt-1">{{ __('The date when this weekly schedule begins.') }}</p>
                                    <p id="recurrence_start_date_error" class="text-red-500 text-sm mt-1 hidden"></p>
                                </div>
                                <div>
                                    <label for="recurrence_end_date"
                                        class="block text-sm font-medium text-gray-700 mb-2">{{ __('End date') }}</label>
                                    <input type="date" id="recurrence_end_date" name="recurrence_end_date"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <p class="text-xs text-gray-500 mt-1">{{ __('Optional. Leave blank to repeat indefinitely.') }}</p>
                                    <p id="recurrence_end_date_error" class="text-red-500 text-sm mt-1 hidden"></p>
                                </div>
                            </div>

                            <p id="recurrence_days_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>
                    </div>

                    <div id="zoomLinkContainer" class="hidden">
                        <label for="session_link" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Zoom Meeting Link') }}</label>
                        <input type="url" id="session_link" name="session_link"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="https://zoom.us/j/123456789">
                        <p class="text-gray-500 text-xs mt-1">{{ __('Optional for online sessions.') }}</p>
                        <p id="session_link_error" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div id="createScheduleSection">
                        <div class="flex items-center justify-between mb-3">
                            <p class="font-medium text-gray-700">{{ __('Schedule') }}</p>
                            <button type="button" onclick="addScheduleRow()" class="text-blue-600 hover:text-blue-700">{{ __('Add another time') }}</button>
                        </div>

                        <div id="scheduleRows" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 schedule-row">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Date') }}</label>
                                    <input type="date" name="schedule[0][date]"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                        required>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Time') }}</label>
                                    <input type="time" name="schedule[0][time]"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                        required>
                                </div>
                            </div>
                        </div>

                        <p id="schedule_error" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div class="flex gap-3 pt-6 pb-8 sm:pb-4 mt-4 border-t border-slate-100">
                        <button type="button" onclick="closeAddModal()"
                            class="flex-1 px-4 py-3 text-slate-700 bg-slate-100 font-bold rounded-xl hover:bg-slate-200 transition-all">{{ __('Cancel') }}</button>
                        <button id="sessionSubmit" type="submit"
                            class="flex-1 px-4 py-3 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 shadow-lg shadow-blue-500/20 transition-all">{{ __('Add Session') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="editSessionModal" class="fixed inset-0 bg-slate-900/20 backdrop-blur-sm hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div
                class="bg-white/95 backdrop-brightness-100 rounded-2xl shadow-xl max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-semibold text-gray-800">{{ __('Edit Session') }}</h3>
                    <button onclick="closeEditSessionModal()" class="text-gray-400 hover:text-gray-600">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <form id="editSessionForm" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" id="edit_session_id" value="">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_subject_id"
                                class="block text-sm font-medium text-gray-700 mb-2">{{ __('Subject') }}</label>
                            <select id="edit_subject_id" name="subject_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                required>
                                <option value="">{{ __('Select subject') }}</option>
                                @foreach ($teacherSubjects as $subject)
                                    <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                @endforeach
                            </select>
                            <p id="edit_subject_id_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>

                        <div>
                            <label for="edit_group_id" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Group') }}</label>
                            <select id="edit_group_id" name="group_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">{{ __('All Groups') }}</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">{{ __('Choose the subject first to load its groups.') }}</p>
                            <p id="edit_group_id_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>
                    </div>

                    <div>
                        <label for="edit_title" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Session Title') }}</label>
                        <input type="text" id="edit_title" name="title"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            required>
                        <p id="edit_title_error" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div>
                        <label for="edit_description"
                            class="block text-sm font-medium text-gray-700 mb-2">{{ __('Description') }}</label>
                        <textarea id="edit_description" name="description" rows="3"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                        <p id="edit_description_error" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_mode" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Mode') }}</label>
                            <select id="edit_mode" name="mode"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="in_person">{{ __('In Person') }}</option>
                                <option value="online">{{ __('Online') }}</option>
                            </select>
                            <p id="edit_mode_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>

                        <div>
                            <label for="edit_location" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Location') }}</label>
                            <input type="text" id="edit_location" name="location"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <p id="edit_location_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_duration" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Duration (hours)') }}</label>
                            <input type="number" id="edit_duration" name="duration" step="0.5" min="0.5"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <p id="edit_duration_error" class="text-red-500 text-sm mt-1 hidden"></p>
                        </div>
                    </div>

                    <div id="editZoomLinkContainer" class="hidden">
                        <label for="edit_session_link" class="block text-sm font-medium text-gray-700 mb-2">{{ __('Zoom Meeting Link') }}</label>
                        <input type="url" id="edit_session_link" name="session_link"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <p class="text-gray-500 text-xs mt-1">{{ __('Optional for online sessions.') }}</p>
                        <p id="edit_session_link_error" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <p class="font-medium text-gray-700">{{ __('Schedule') }}</p>
                            <button type="button" onclick="addEditScheduleRow()"
                                class="text-blue-600 hover:text-blue-700">{{ __('Add another time') }}</button>
                        </div>

                        <div id="editScheduleRows" class="space-y-4"></div>
                        <p id="edit_schedule_error" class="text-red-500 text-sm mt-1 hidden"></p>
                    </div>

                    <div class="flex gap-3 pt-6 pb-8 sm:pb-4 mt-4 border-t border-slate-100">
                        <button type="button" onclick="closeEditSessionModal()"
                            class="flex-1 px-4 py-3 text-slate-700 bg-slate-100 font-bold rounded-xl hover:bg-slate-200 transition-all">{{ __('Cancel') }}</button>
                        <button id="editSessionSubmit" type="submit"
                            class="flex-1 px-4 py-3 bg-amber-600 text-white font-bold rounded-xl hover:bg-amber-700 shadow-lg shadow-amber-500/20 transition-all">{{ __('Save Changes') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest"></script>
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const sessionStore = @json($sessionPayload);
        const subjectGroups = @json($teacherSubjects->mapWithKeys(fn($subject) => [
            $subject->id => $subject->groups->map->only(['id', 'name'])->values(),
        ]));

        function openAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
            clearSessionErrors();
            document.getElementById('sessionForm').reset();
            resetGroupOptions();
            resetScheduleRows();
            resetRecurrenceFields();
            updateLocationField();
        }

        function clearSessionErrors() {
            document.querySelectorAll('[id$="_error"]').forEach((el) => {
                el.textContent = '';
                el.classList.add('hidden');
            });
        }

        function clearEditSessionErrors() {
            document.querySelectorAll('[id^="edit_"][id$="_error"]').forEach((el) => {
                el.textContent = '';
                el.classList.add('hidden');
            });
        }

        function resetGroupOptions() {
            document.getElementById('group_id').innerHTML = '<option value="">All Groups</option>';
        }

        function resetScheduleRows() {
            document.getElementById('scheduleRows').innerHTML = `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 schedule-row">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                            <input type="date" name="schedule[0][date]" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Time</label>
                            <input type="time" name="schedule[0][time]" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                        </div>
                    </div>
                `;
        }

        function resetRecurrenceFields() {
            document.getElementById('is_recurring').checked = false;
            document.getElementById('recurrenceSection').classList.add('hidden');
            document.querySelectorAll('input[name="recurrence_days[]"]').forEach((input) => input.checked = false);
            document.getElementById('recurrence_time').value = '';
            document.getElementById('recurrence_start_date').value = '';
            document.getElementById('recurrence_end_date').value = '';
            toggleRecurrenceSection();
        }

        function updateScheduleIndexes() {
            document.querySelectorAll('#scheduleRows .schedule-row').forEach((row, index) => {
                const dateInput = row.querySelector('input[type="date"]');
                const timeInput = row.querySelector('input[type="time"]');

                if (dateInput) {
                    dateInput.name = `schedule[${index}][date]`;
                }

                if (timeInput) {
                    timeInput.name = `schedule[${index}][time]`;
                }
            });
        }

        function addScheduleRow() {
            const index = document.querySelectorAll('#scheduleRows .schedule-row').length;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 md:grid-cols-2 gap-4 schedule-row';
            row.innerHTML = `
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                        <input type="date" name="schedule[${index}][date]" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                    </div>
                    <div class="flex items-end gap-3">
                        <div class="w-full">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Time</label>
                            <input type="time" name="schedule[${index}][time]" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                        </div>
                        <button type="button" onclick="removeScheduleRow(this)" class="mb-2 text-red-600 hover:text-red-700">Remove</button>
                    </div>
                `;

            document.getElementById('scheduleRows').appendChild(row);
        }

        function removeScheduleRow(button) {
            button.closest('.schedule-row')?.remove();
            updateScheduleIndexes();
        }

        function updateLocationField() {
            const mode = document.getElementById('mode').value;
            const location = document.getElementById('location');
            const zoomLinkContainer = document.getElementById('zoomLinkContainer');
            const zoomLinkInput = document.getElementById('session_link');

            if (mode === 'online') {
                location.value = 'Online';
                location.setAttribute('readonly', 'readonly');
                location.classList.add('bg-slate-100');
                zoomLinkContainer.classList.remove('hidden');
            } else {
                location.value = '';
                location.removeAttribute('readonly');
                location.classList.remove('bg-slate-100');
                zoomLinkContainer.classList.add('hidden');
                zoomLinkInput.value = '';
            }
        }

        function toggleRecurrenceSection() {
            const checkbox = document.getElementById('is_recurring');
            const section = document.getElementById('recurrenceSection');
            const scheduleSection = document.getElementById('createScheduleSection');
            const scheduleError = document.getElementById('schedule_error');
            const scheduleInputs = scheduleSection.querySelectorAll('input, select, textarea');

            if (checkbox.checked) {
                section.classList.remove('hidden');
                scheduleSection.classList.add('hidden');
                scheduleInputs.forEach((input) => input.disabled = true);
                if (scheduleError) {
                    scheduleError.classList.add('hidden');
                    scheduleError.textContent = '';
                }
            } else {
                section.classList.add('hidden');
                scheduleSection.classList.remove('hidden');
                scheduleInputs.forEach((input) => input.disabled = false);
            }
        }

        function updateEditLocationField() {
            const mode = document.getElementById('edit_mode').value;
            const location = document.getElementById('edit_location');
            const zoomLinkContainer = document.getElementById('editZoomLinkContainer');
            const zoomLinkInput = document.getElementById('edit_session_link');

            if (mode === 'online') {
                location.value = location.value || 'Online';
                location.setAttribute('readonly', 'readonly');
                location.classList.add('bg-slate-100');
                zoomLinkContainer.classList.remove('hidden');
            } else {
                if (location.value === 'Online') {
                    location.value = '';
                }
                location.removeAttribute('readonly');
                location.classList.remove('bg-slate-100');
                zoomLinkContainer.classList.add('hidden');
                zoomLinkInput.value = '';
            }
        }

        function loadSubjectGroups(subjectId, groupSelectId = 'group_id', selectedGroupId = '') {
            const groupSelect = document.getElementById(groupSelectId);
            groupSelect.innerHTML = '<option value="">All Groups</option>';

            if (!subjectId || !subjectGroups[subjectId]) {
                return;
            }

            subjectGroups[subjectId].forEach((group) => {
                const option = document.createElement('option');
                option.value = group.id;
                option.textContent = group.name;
                if (String(selectedGroupId) === String(group.id)) {
                    option.selected = true;
                }
                groupSelect.appendChild(option);
            });
        }

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function copySessionLink(link) {
            navigator.clipboard.writeText(link).then(() => {
                alert('{{ __('Link copied to clipboard') }}');
            });
        }

        function createSessionCard(session) {
            const card = document.createElement('div');
            let scheduleHtml = '';

            if (session.is_recurring && Array.isArray(session.recurrence_days) && session.recurrence_days.length > 0) {
                const labels = ["{{ __('Sun') }}", "{{ __('Mon') }}", "{{ __('Tue') }}", "{{ __('Wed') }}", "{{ __('Thu') }}", "{{ __('Fri') }}", "{{ __('Sat') }}"];
                const days = session.recurrence_days.map((day) => labels[day]).join(', ');
                scheduleHtml = `
                        <p class="flex items-center gap-2">
                            <i data-lucide="repeat" class="w-4 h-4"></i>
                            {{ __('Every') }} ${escapeHtml(days)} {{ __('at') }} ${escapeHtml(session.recurrence_time || '—')}
                        </p>
                    `;
                if (session.recurrence_end_date) {
                    scheduleHtml += `
                            <p class="text-sm text-slate-500">{{ __('Until') }} ${escapeHtml(session.recurrence_end_date)}</p>
                        `;
                }
            } else {
                scheduleHtml = (session.schedule || []).map((item) => `
                        <p class="flex items-center gap-2">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                            ${escapeHtml(item.date)} {{ __('at') }} ${escapeHtml(item.time)}
                        </p>
                    `).join('');
            }

            const isInactive = session.status === 'inactive';
            const statusBadge = isInactive
                ? '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">{{ __('Canceled') }}</span>'
                : '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">{{ __('Active') }}</span>';

            card.className = 'block bg-white rounded-2xl p-5 border border-gray-100 hover:shadow-md hover:-translate-y-1 transition duration-200';
            card.dataset.sessionId = session.id;
            card.innerHTML = `
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800">${escapeHtml(session.title)}</h2>
                            <p class="text-sm text-gray-500">
                                ${escapeHtml(session.subject?.name || '{{ __('No subject') }}')} • ${escapeHtml(session.group?.name || '{{ __('All Groups') }}')}<br>
                                ${escapeHtml(session.duration ?? '0')}{{ __('h session') }}
                            </p>
                        </div>
                        <i data-lucide="calendar" class="w-5 h-5 text-gray-400"></i>
                    </div>

                    <div class="text-sm text-gray-500 space-y-2">
                        ${scheduleHtml}
                        <p class="flex items-center gap-2">
                            <i data-lucide="map-pin" class="w-4 h-4"></i>
                            ${escapeHtml(session.location || '{{ __('No location') }}')}
                        </p>
                        ${session.session_link ? `
                            <div class="flex items-center justify-between gap-3 bg-slate-100 rounded-xl p-3">
                                <div class="text-xs text-slate-600 break-words">${escapeHtml(session.session_link)}</div>
                                <button type="button" data-link="${escapeHtml(session.session_link)}" onclick="copySessionLink(this.dataset.link)" class="px-3 py-1 bg-blue-600 text-white rounded-lg text-sm">{{ __('Copy') }}</button>
                            </div>
                        ` : ''}
                        <div class="flex items-center justify-between gap-3 mt-3">
                            ${statusBadge}
                            <div class="flex items-center gap-2">
                                <a href="/sessions/${session.id}/edit" class="px-3 py-1 rounded-lg text-sm bg-amber-100 text-amber-700 hover:bg-amber-200">
                                    Edit
                                </a>
                                <form action="/sessions/${session.id}/cancel" method="POST" class="m-0">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="_method" value="PATCH">
                                    <button type="submit" class="px-3 py-1 rounded-lg text-sm text-white ${isInactive ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700'}">
                                        ${isInactive ? '{{ __('Restore') }}' : '{{ __('Cancel') }}'}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                `;

            return card;
        }

        function buildEditScheduleRow(index, item = {}) {
            const date = item.date || '';
            const time = item.time || '';

            return `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 schedule-row">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Date') }}</label>
                            <input type="date" name="schedule[${index}][date]" value="${escapeHtml(date)}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                        </div>
                        <div class="flex items-end gap-3">
                            <div class="w-full">
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Time') }}</label>
                                <input type="time" name="schedule[${index}][time]" value="${escapeHtml(time)}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                            </div>
                            <button type="button" onclick="removeEditScheduleRow(this)" class="mb-2 text-red-600 hover:text-red-700">{{ __('Remove') }}</button>
                        </div>
                    </div>
                `;
        }

        function updateEditScheduleIndexes() {
            document.querySelectorAll('#editScheduleRows .schedule-row').forEach((row, index) => {
                const dateInput = row.querySelector('input[type="date"]');
                const timeInput = row.querySelector('input[type="time"]');

                if (dateInput) {
                    dateInput.name = `schedule[${index}][date]`;
                }

                if (timeInput) {
                    timeInput.name = `schedule[${index}][time]`;
                }
            });
        }

        function addEditScheduleRow(item = {}) {
            const wrapper = document.createElement('div');
            wrapper.innerHTML = buildEditScheduleRow(document.querySelectorAll('#editScheduleRows .schedule-row').length, item);
            document.getElementById('editScheduleRows').appendChild(wrapper.firstElementChild);
        }

        function removeEditScheduleRow(button) {
            button.closest('.schedule-row')?.remove();
            updateEditScheduleIndexes();
        }

        function openEditSessionModal(sessionId) {
            const session = sessionStore[sessionId];

            if (!session) {
                return;
            }

            clearEditSessionErrors();
            document.getElementById('edit_session_id').value = session.id;
            document.getElementById('editSessionForm').action = `/sessions/${session.id}`;
            document.getElementById('edit_subject_id').value = session.subject_id || '';
            loadSubjectGroups(session.subject_id, 'edit_group_id', session.group_id || '');
            document.getElementById('edit_title').value = session.title || '';
            document.getElementById('edit_description').value = session.description || '';
            document.getElementById('edit_mode').value = session.mode || 'in_person';
            document.getElementById('edit_location').value = session.location || '';
            document.getElementById('edit_duration').value = session.duration || '';
            document.getElementById('edit_session_link').value = session.session_link || '';

            const scheduleRows = document.getElementById('editScheduleRows');
            scheduleRows.innerHTML = '';

            (session.schedule && session.schedule.length ? session.schedule : [{}]).forEach((item) => {
                addEditScheduleRow(item);
            });

            updateEditLocationField();
            document.getElementById('editSessionModal').classList.remove('hidden');
            lucide.createIcons();
        }

        function closeEditSessionModal() {
            document.getElementById('editSessionModal').classList.add('hidden');
            document.getElementById('editSessionForm').reset();
            document.getElementById('editScheduleRows').innerHTML = '';
            clearEditSessionErrors();
        }

        function upsertSessionCard(session) {
            sessionStore[session.id] = session;
            const newCard = createSessionCard(session);
            const existingCard = document.querySelector(`[data-session-id="${session.id}"]`);

            if (existingCard) {
                existingCard.replaceWith(newCard);
            } else {
                document.getElementById('sessionsGrid').prepend(newCard);
            }

            lucide.createIcons();
        }

        document.getElementById('mode').addEventListener('change', updateLocationField);
        document.getElementById('is_recurring').addEventListener('change', toggleRecurrenceSection);
        document.getElementById('openAddSessionButton')?.addEventListener('click', openAddModal);
        document.getElementById('subject_id').addEventListener('change', function () {
            loadSubjectGroups(this.value);
        });
        document.getElementById('edit_mode').addEventListener('change', updateEditLocationField);
        document.getElementById('edit_subject_id').addEventListener('change', function () {
            loadSubjectGroups(this.value, 'edit_group_id');
        });


        document.getElementById('editSessionForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            clearEditSessionErrors();

            const form = e.target;
            const submitButton = document.getElementById('editSessionSubmit');
            const formData = new FormData(form);
            submitButton.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': formData.get('_token'),
                    },
                    body: formData,
                });

                const data = await response.json();

                if (!response.ok) {
                    Object.entries(data.errors || {}).forEach(([key, messages]) => {
                        let normalizedKey = 'edit_' + key.replace(/\./g, '_') + '_error';
                        if (normalizedKey.startsWith('edit_recurrence_days_')) {
                            normalizedKey = 'edit_recurrence_days_error';
                        }
                        const errorElement = document.getElementById(normalizedKey);

                        if (errorElement) {
                            errorElement.textContent = messages[0];
                            errorElement.classList.remove('hidden');
                        }
                    });

                    return;
                }

                upsertSessionCard(data.session);
                closeEditSessionModal();
            } catch (error) {
                console.error(error);
            } finally {
                submitButton.disabled = false;
            }
        });

        document.getElementById('addModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeAddModal();
            }
        });

        document.getElementById('editSessionModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeEditSessionModal();
            }
        });

        updateLocationField();
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    </script>
@endsection
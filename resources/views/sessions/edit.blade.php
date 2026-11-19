@extends('layouts.app')

@section('content')
    @php
        $scheduleItems = old('schedule', $session->schedule ?: [
            [
                'date' => optional($session->date)->format('Y-m-d'),
                'time' => optional($session->time)->format('H:i'),
            ]
        ]);

        if (empty($scheduleItems)) {
            $scheduleItems = [
                [
                    'date' => '',
                    'time' => '',
                ]
            ];
        }
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <a href="{{ route('sessions.index') }}" class="text-sm text-blue-600 hover:text-blue-700">Back to
                    Sessions</a>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800 mt-2">Edit Session</h1>
                <p class="text-gray-500 mt-1">Update the session name, details, timing, and delivery mode.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-red-700">
                <p class="font-semibold">Please review the highlighted fields.</p>
                <ul class="mt-2 list-disc pl-5 text-sm space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('sessions.update', $session) }}" method="POST"
            class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm space-y-6">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="subject_id" class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                    <select id="subject_id" name="subject_id"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        required>
                        <option value="">Select subject</option>
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}" @selected(old('subject_id', $session->subject_id) == $subject->id)>
                                {{ $subject->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="group_id" class="block text-sm font-medium text-gray-700 mb-2">Group</label>
                    <select id="group_id" name="group_id"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Groups</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Choose the subject first to load its groups.</p>
                </div>
            </div>

            <div>
                <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Session Title</label>
                <input type="text" id="title" name="title" value="{{ old('title', $session->title) }}"
                    class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required>
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                <textarea id="description" name="description" rows="4"
                    class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description', $session->description) }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="mode" class="block text-sm font-medium text-gray-700 mb-2">Mode</label>
                    <select id="mode" name="mode"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="in_person" @selected(old('mode', $session->display_mode) === 'in_person')>In Person
                        </option>
                        <option value="online" @selected(old('mode', $session->display_mode) === 'online')>Online</option>
                    </select>
                </div>

                <div>
                    <label for="duration" class="block text-sm font-medium text-gray-700 mb-2">Duration (hours)</label>
                    <input type="number" id="duration" name="duration" step="0.5" min="0.5"
                        value="{{ old('duration', $session->duration) }}"
                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="rounded-3xl border border-gray-200 bg-slate-50 p-4 space-y-4">
                <label class="flex items-center gap-3">
                    <input type="checkbox" id="is_recurring" name="is_recurring" value="1"
                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                        @checked(old('is_recurring', $session->is_recurring))>
                    <span class="font-medium text-gray-800">Repeat weekly</span>
                </label>
                <p class="text-sm text-gray-500">Define a fixed weekly schedule so you don’t need to enter the same slot
                    again every week.</p>

                <div id="recurrenceSection"
                    class="space-y-4 {{ old('is_recurring', $session->is_recurring) ? '' : 'hidden' }}">
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayIndex => $dayLabel)
                            <label
                                class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700">
                                <input type="checkbox" name="recurrence_days[]" value="{{ $dayIndex }}"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    @checked(in_array($dayIndex, old('recurrence_days', $session->recurrence_days ?? [])))>
                                {{ $dayLabel }}
                            </label>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="recurrence_time" class="block text-sm font-medium text-gray-700 mb-2">Time</label>
                            <input type="time" id="recurrence_time" name="recurrence_time"
                                value="{{ old('recurrence_time', optional($session->recurrence_time)->format('H:i')) }}"
                                class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="recurrence_start_date" class="block text-sm font-medium text-gray-700 mb-2">Start
                                date</label>
                            <input type="date" id="recurrence_start_date" name="recurrence_start_date"
                                value="{{ old('recurrence_start_date', optional($session->recurrence_start_date)->toDateString()) }}"
                                class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="recurrence_end_date" class="block text-sm font-medium text-gray-700 mb-2">End
                                date</label>
                            <input type="date" id="recurrence_end_date" name="recurrence_end_date"
                                value="{{ old('recurrence_end_date', optional($session->recurrence_end_date)->toDateString()) }}"
                                class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <p id="recurrence_days_error" class="text-red-500 text-sm mt-1 hidden"></p>
                </div>
            </div>

            <div id="scheduleSection" class="{{ old('is_recurring', $session->is_recurring) ? 'hidden' : '' }}">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800">Schedule</h2>
                            <p class="text-sm text-gray-500">You can keep one or many time slots for the same session.</p>
                        </div>
                        <button type="button" onclick="addScheduleRow()"
                            class="rounded-xl bg-blue-50 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100">
                            Add another time
                        </button>
                    </div>

                    <div id="scheduleRows" class="space-y-4">
                        @foreach ($scheduleItems as $index => $item)
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 schedule-row">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                                    <input type="date" name="schedule[{{ $index }}][date]" value="{{ $item['date'] ?? '' }}"
                                        class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        required>
                                </div>
                                <div class="flex items-end gap-3">
                                    <div class="w-full">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Time</label>
                                        <input type="time" name="schedule[{{ $index }}][time]" value="{{ $item['time'] ?? '' }}"
                                            class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            required>
                                    </div>
                                    @if ($index > 0)
                                        <button type="button" onclick="removeScheduleRow(this)"
                                            class="mb-3 text-sm font-medium text-red-600 hover:text-red-700">Remove</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col-reverse md:flex-row md:justify-end gap-3 pt-2">
                    <a href="{{ route('sessions.index') }}"
                        class="rounded-xl bg-gray-100 px-5 py-3 text-center text-gray-700 hover:bg-gray-200">Cancel</a>
                    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-3 text-white hover:bg-blue-700">Save
                        Changes</button>
                </div>
        </form>
    </div>

    <script>
        const subjectGroups = @json($subjects->mapWithKeys(fn($subject) => [
            $subject->id => $subject->groups->map->only(['id', 'name'])->values(),
        ]));
        const selectedGroupId = @json(old('group_id', $session->group_id));

        function loadSubjectGroups(subjectId, selected = '') {
            const groupSelect = document.getElementById('group_id');
            groupSelect.innerHTML = '<option value="">All Groups</option>';

            if (!subjectId || !subjectGroups[subjectId]) {
                return;
            }

            subjectGroups[subjectId].forEach((group) => {
                const option = document.createElement('option');
                option.value = group.id;
                option.textContent = group.name;
                if (String(selected) === String(group.id)) {
                    option.selected = true;
                }
                groupSelect.appendChild(option);
            });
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
                        <input type="date" name="schedule[${index}][date]" class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div class="flex items-end gap-3">
                        <div class="w-full">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Time</label>
                            <input type="time" name="schedule[${index}][time]" class="w-full rounded-xl border border-gray-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        <button type="button" onclick="removeScheduleRow(this)" class="mb-3 text-sm font-medium text-red-600 hover:text-red-700">Remove</button>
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

        function toggleRecurrenceSection() {
            const checkbox = document.getElementById('is_recurring');
            const recurrenceSection = document.getElementById('recurrenceSection');
            const scheduleSection = document.getElementById('scheduleSection');
            const scheduleInputs = scheduleSection.querySelectorAll('input, select, textarea');

            if (checkbox.checked) {
                recurrenceSection.classList.remove('hidden');
                scheduleSection.classList.add('hidden');
                scheduleInputs.forEach((input) => input.disabled = true);
            } else {
                recurrenceSection.classList.add('hidden');
                scheduleSection.classList.remove('hidden');
                scheduleInputs.forEach((input) => input.disabled = false);
            }
        }

        document.getElementById('subject_id').addEventListener('change', function () {
            loadSubjectGroups(this.value);
        });

        document.getElementById('mode').addEventListener('change', updateLocationField);
        document.getElementById('is_recurring').addEventListener('change', toggleRecurrenceSection);

        loadSubjectGroups(document.getElementById('subject_id').value, selectedGroupId);
        updateLocationField();
        toggleRecurrenceSection();
    </script>
@endsection
@extends('layouts.admin')

@section('content')
    @php
        $isEdit = isset($tutorial);
        $hasOldTarget = array_key_exists('target_user_id', session()->getOldInput());
        $selectedTeacher = $hasOldTarget ? ($oldTeacher ?? null) : ($isEdit ? $tutorial->targetUser : null);
        $selectedTeacherId = $selectedTeacher?->id ?? '';
        $selectedTeacherLabel = $selectedTeacher
            ? $selectedTeacher->name . ' (' . $selectedTeacher->email . ')'
            : '';
    @endphp

    <div class="max-w-4xl mx-auto space-y-6 animate-in fade-in duration-500 mb-20">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">
                    {{ $isEdit ? __('Edit Video') : __('Add New Video') }}
                </h1>
                <p class="app-muted text-sm mt-1">
                    {{ __('Provide instructional content for teachers.') }}
                </p>
            </div>
            <a href="{{ route('admin.tutorials.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm no-underline shrink-0"
                style="min-height: 44px; padding-inline: 1rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                <i data-lucide="arrow-right" class="w-4 h-4 rtl:rotate-0 ltr:rotate-180"></i>
                <span>{{ __('Back to Tutorials') }}</span>
            </a>
        </div>

        <form id="tutorialForm" action="{{ $isEdit ? route('admin.tutorials.update', $tutorial) : route('admin.tutorials.store') }}" method="POST" class="space-y-6">
            @csrf
            @if ($isEdit)
                @method('PATCH')
            @endif

            <div class="premium-card p-6 sm:p-8 space-y-5">
                <!-- Title -->
                <div>
                    <label for="title" class="block text-sm font-bold app-title mb-2">{{ __('Video Title') }}</label>
                    <input type="text"
                        name="title"
                        id="title"
                        maxlength="255"
                        value="{{ old('title', $tutorial->title ?? '') }}"
                        class="w-full rounded-xl"
                        style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);"
                        required>
                    @error('title')
                        <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Video URL + Live Preview -->
                <div>
                    <label for="video_url" class="block text-sm font-bold app-title mb-2">{{ __('YouTube Video URL') }}</label>
                    <input type="text"
                        name="video_url"
                        id="video_url"
                        inputmode="url"
                        maxlength="2048"
                        dir="ltr"
                        value="{{ old('video_url', $tutorial->video_url ?? '') }}"
                        class="w-full rounded-xl"
                        style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);"
                        placeholder="https://www.youtube.com/watch?v=..."
                        required>
                    <p class="mt-1.5 text-[11px] app-soft">{{ __('Paste the full YouTube link here.') }}</p>
                    @error('video_url')
                        <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p>
                    @enderror

                    <div id="youtubePreviewWrap" class="mt-3 hidden rounded-xl p-3"
                        style="border: 1px dashed var(--border-primary); background: var(--surface-muted);">
                        <p class="text-[11px] font-bold app-soft mb-2">{{ __('YouTube Preview') }}</p>
                        <img id="youtubePreviewImg" src="" alt="{{ __('YouTube Preview') }}"
                            class="w-full max-w-sm rounded-lg object-cover"
                            style="aspect-ratio: 16 / 9;">
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label for="description" class="block text-sm font-bold app-title mb-2">{{ __('Description (Optional)') }}</label>
                    <textarea name="description"
                        id="description"
                        rows="3"
                        maxlength="2000"
                        class="w-full rounded-xl"
                        style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);"
                        placeholder="{{ __('Briefly explain what this video covers...') }}">{{ old('description', $tutorial->description ?? '') }}</textarea>
                    @error('description')
                        <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Target Teacher AJAX Picker -->
                    <div class="md:col-span-2 space-y-2">
                        <label for="teacherSearchInput" class="block text-sm font-bold app-title">{{ __('Target Teacher (Optional)') }}</label>
                        <input type="hidden" name="target_user_id" id="target_user_id" value="{{ $selectedTeacherId }}">

                        <div class="relative">
                            <i data-lucide="search" class="w-4 h-4 app-soft"
                                style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; pointer-events: none;"></i>
                            <input type="text"
                                id="teacherSearchInput"
                                autocomplete="off"
                                value="{{ $selectedTeacherLabel }}"
                                placeholder="{{ __('All Teachers') }} — {{ __('Search teachers by name or email...') }}"
                                class="w-full rounded-xl text-sm"
                                style="height: 46px; min-height: 46px; padding-top: 0.5rem !important; padding-bottom: 0.5rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">

                            <div id="teacherSearchResults"
                                class="rounded-xl p-2 space-y-1 max-h-48 overflow-y-auto hidden shadow-xl"
                                style="position: absolute; top: calc(100% + 6px); inset-inline: 0; z-index: 30; border: 1px solid var(--border-primary); background: var(--surface-elevated);"></div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] app-soft">{{ __('If selected, only this teacher will see this video.') }}</p>
                            <button type="button"
                                id="clearTeacherBtn"
                                class="{{ $selectedTeacherId ? '' : 'hidden' }} text-[11px] font-bold text-rose-600 hover:underline">
                                {{ __('Clear Selection') }}
                            </button>
                        </div>
                        <p id="teacherSelectionWarning" class="hidden text-xs text-rose-600 font-semibold"></p>
                        @error('target_user_id')
                            <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Order -->
                    <div>
                        <label for="order" class="block text-sm font-bold app-title mb-2">{{ __('Display Order') }}</label>
                        <input type="number"
                            name="order"
                            id="order"
                            min="0"
                            max="9999"
                            dir="ltr"
                            value="{{ old('order', $tutorial->order ?? 0) }}"
                            class="w-full rounded-xl font-bold"
                            style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        @error('order')
                            <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div>
                        <label for="is_active" class="block text-sm font-bold app-title mb-2">{{ __('Status') }}</label>
                        <select name="is_active"
                            id="is_active"
                            class="w-full rounded-xl font-semibold"
                            style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                            <option value="1" @selected((string) old('is_active', ($tutorial->is_active ?? true) ? '1' : '0') === '1')>{{ __('Active (Visible to Teachers)') }}</option>
                            <option value="0" @selected((string) old('is_active', ($tutorial->is_active ?? true) ? '1' : '0') === '0')>{{ __('Hidden') }}</option>
                        </select>
                        @error('is_active')
                            <p class="mt-1.5 text-xs text-rose-600 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-4" style="border-top: 1px solid var(--border-primary);">
                    <a href="{{ route('admin.tutorials.index') }}"
                        class="inline-flex items-center justify-center rounded-xl font-bold text-sm no-underline"
                        style="min-height: 46px; padding-inline: 1.25rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-sm shadow-md"
                        style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 46px; padding-inline: 1.75rem;">
                        <i data-lucide="save" class="w-4 h-4" style="color: #fff !important;"></i>
                        <span>{{ $isEdit ? __('Update Video') : __('Publish Video') }}</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const urlInput = document.getElementById('video_url');
            const previewWrap = document.getElementById('youtubePreviewWrap');
            const previewImg = document.getElementById('youtubePreviewImg');
            const ytRegex = /^(?:https?:\/\/)?(?:www\.|m\.)?(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|shorts\/|watch\?v=|watch\?.+&v=))([a-zA-Z0-9_-]{11})(?:[?&#\/]|$)/i;

            const updateYoutubePreview = () => {
                if (!urlInput || !previewWrap || !previewImg) return;
                const match = (urlInput.value || '').trim().match(ytRegex);
                if (match && match[1]) {
                    previewImg.src = `https://img.youtube.com/vi/${match[1]}/mqdefault.jpg`;
                    previewWrap.classList.remove('hidden');
                } else {
                    previewImg.src = '';
                    previewWrap.classList.add('hidden');
                }
            };

            if (previewImg) {
                previewImg.addEventListener('error', () => {
                    previewImg.src = '';
                    previewWrap?.classList.add('hidden');
                });
            }

            urlInput?.addEventListener('blur', () => {
                const raw = (urlInput.value || '').trim();
                if (raw !== '' && !/^https?:\/\//i.test(raw) && ytRegex.test(raw)) {
                    urlInput.value = `https://${raw}`;
                    updateYoutubePreview();
                }
            });
            urlInput?.addEventListener('input', updateYoutubePreview);
            updateYoutubePreview();

            const searchInput = document.getElementById('teacherSearchInput');
            const resultsBox = document.getElementById('teacherSearchResults');
            const hiddenId = document.getElementById('target_user_id');
            const clearBtn = document.getElementById('clearTeacherBtn');
            const selectionWarning = document.getElementById('teacherSelectionWarning');
            const tutorialForm = document.getElementById('tutorialForm');
            const searchUrl = @json(route('admin.tutorials.teachers-search'));
            const noMatchesLabel = @json(__('No matching teachers found.'));
            const failedLoadLabel = @json(__('Failed to load teachers. Please try again.'));
            const pickOrClearLabel = @json(__('Please select a teacher from the list, or clear the search field to target all teachers.'));

            let activeSearchId = 0;
            let activeAbortController = null;

            const cancelPendingSearch = () => {
                activeSearchId++;
                if (activeAbortController) {
                    activeAbortController.abort();
                    activeAbortController = null;
                }
            };

            const renderSearchMessage = (text, isError = false) => {
                resultsBox.innerHTML = '';
                const msg = document.createElement('p');
                msg.className = isError
                    ? 'text-xs text-rose-600 dark:text-rose-400 font-semibold p-2 text-center'
                    : 'text-xs app-soft p-2 text-center';
                msg.textContent = text;
                resultsBox.appendChild(msg);
                resultsBox.classList.remove('hidden');
            };

            const fetchTeachers = async (q = '') => {
                cancelPendingSearch();
                const reqId = activeSearchId;
                const controller = new AbortController();
                activeAbortController = controller;

                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' },
                        signal: controller.signal,
                    });
                    if (reqId !== activeSearchId) return;
                    if (!res.ok) {
                        renderSearchMessage(failedLoadLabel, true);
                        return;
                    }
                    const payload = await res.json();
                    if (reqId !== activeSearchId) return;
                    const rows = Array.isArray(payload.data) ? payload.data : [];
                    resultsBox.innerHTML = '';

                    if (rows.length === 0) {
                        renderSearchMessage(noMatchesLabel, false);
                    } else {
                        rows.forEach((teacher) => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'w-full text-start px-3 py-2 rounded-lg text-xs font-semibold hover:opacity-80 flex items-center justify-between gap-2';
                            btn.style.background = 'var(--surface-muted)';
                            btn.style.color = 'var(--text-primary)';

                            const nameSpan = document.createElement('span');
                            nameSpan.textContent = teacher.name;

                            const emailSpan = document.createElement('span');
                            emailSpan.className = 'app-soft text-[11px]';
                            emailSpan.textContent = teacher.email;

                            btn.appendChild(nameSpan);
                            btn.appendChild(emailSpan);
                            btn.addEventListener('click', () => {
                                cancelPendingSearch();
                                hiddenId.value = String(teacher.id);
                                searchInput.value = `${teacher.name} (${teacher.email})`;
                                clearBtn?.classList.remove('hidden');
                                selectionWarning?.classList.add('hidden');
                                resultsBox.classList.add('hidden');
                            });
                            resultsBox.appendChild(btn);
                        });
                        resultsBox.classList.remove('hidden');
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    if (reqId !== activeSearchId) return;
                    renderSearchMessage(failedLoadLabel, true);
                }
            };

            let timer = null;
            searchInput?.addEventListener('focus', () => fetchTeachers(hiddenId.value ? '' : searchInput.value.trim()));
            searchInput?.addEventListener('input', () => {
                hiddenId.value = '';
                clearBtn?.classList.add('hidden');
                clearTimeout(timer);
                timer = setTimeout(() => fetchTeachers(searchInput.value.trim()), 200);
            });

            clearBtn?.addEventListener('click', () => {
                clearTimeout(timer);
                cancelPendingSearch();
                hiddenId.value = '';
                searchInput.value = '';
                clearBtn.classList.add('hidden');
                selectionWarning?.classList.add('hidden');
                resultsBox.classList.add('hidden');
                resultsBox.innerHTML = '';
            });

            tutorialForm?.addEventListener('submit', (e) => {
                if (searchInput && searchInput.value.trim() !== '' && (!hiddenId || hiddenId.value === '')) {
                    e.preventDefault();
                    if (selectionWarning) {
                        selectionWarning.textContent = pickOrClearLabel;
                        selectionWarning.classList.remove('hidden');
                    }
                    searchInput.focus();
                }
            });

            document.addEventListener('click', (e) => {
                if (resultsBox && !resultsBox.contains(e.target) && e.target !== searchInput) {
                    resultsBox.classList.add('hidden');
                }
            });
        })();
    </script>
@endsection

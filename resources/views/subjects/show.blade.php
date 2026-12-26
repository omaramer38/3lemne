@extends('layouts.app')

@section('content')
<div class="space-y-6 pb-16">
    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700 shadow-sm">
            <p class="font-bold mb-1">{{ app()->getLocale() === 'ar' ? 'يرجى مراجعة الأخطاء التالية:' : __('Please fix the following errors:') }}</p>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <a href="{{ route('subjects.index') }}" class="text-blue-600 hover:text-blue-700">
                    <i data-lucide="{{ app()->getLocale() === 'ar' ? 'arrow-right' : 'arrow-left' }}" class="w-5 h-5"></i>
                </a>
                <h1 class="text-3xl font-bold text-gray-800">{{ $subject->name }}</h1>
            </div>
            <p class="text-gray-600">{{ $subject->description ?? __('Manage sessions, students and materials.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('quizzes.index', $subject) }}"
               style="background-color:#4f46e5;color:#ffffff;"
               class="px-4 py-2 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 flex items-center gap-2 font-bold text-sm shadow-sm transition">
                <i data-lucide="clipboard-list" class="w-4 h-4"></i> {{ __('Quizzes') }}
            </a>
            <button onclick="openEditModal()" class="px-4 py-2 bg-white border border-gray-200 rounded-lg text-gray-700 hover:bg-gray-50 flex items-center gap-2">
                <i data-lucide="edit" class="w-4 h-4"></i> {{ __('Edit') }}
            </button>
            <button onclick="deleteSubject()" class="px-4 py-2 bg-red-50 text-red-600 border border-red-100 rounded-lg hover:bg-red-100 flex items-center gap-2">
                <i data-lucide="trash-2" class="w-4 h-4"></i> {{ __('Delete') }}
            </button>
            <form id="delete-subject-form" action="{{ route('subjects.destroy', $subject) }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>

    <!-- Tabs -->
    <div class="border-b border-gray-200 overflow-x-auto">
        <nav class="flex gap-8 whitespace-nowrap">
            @foreach(['sessions' => __('Sessions'), 'students' => __('Students'), 'groups' => __('Groups'), 'playlists' => __('Playlists'), 'materials' => __('Materials'), 'quizzes' => __('Quizzes'), 'assignments' => (app()->getLocale() === 'ar' ? 'الواجبات' : 'Assignments'), 'analytics' => __('Analytics')] as $id => $label)
                <button onclick="switchTab('{{ $id }}')" 
                    class="tab-btn py-4 px-1 border-b-2 font-medium text-sm transition" 
                    data-tab="{{ $id }}">
                    {{ $label }}
                </button>
            @endforeach
        </nav>
    </div>

    <div class="py-4">
        <!-- Sessions -->
        <div id="sessions" class="tab-content hidden space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($subject->sessions as $session)
                    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                        <div class="flex justify-between items-start mb-4">
                            <h3 class="font-bold text-gray-800 text-lg">{{ $session->title }}</h3>
                            <span class="px-2 py-1 text-[10px] font-bold uppercase rounded {{ $session->status === 'inactive' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                                {{ $session->status === 'inactive' ? __('Canceled') : __('Active') }}
                            </span>
                        </div>
                        <div class="space-y-2 text-sm text-gray-500">
                            <p class="flex items-center gap-2"><i data-lucide="calendar" class="w-4 h-4"></i> {{ $session->date?->translatedFormat('d M Y') ?? __('No date') }}</p>
                            @if(!empty($session->location))
                                <p class="flex items-center gap-2"><i data-lucide="map-pin" class="w-4 h-4"></i> {{ $session->location }}</p>
                            @endif
                        </div>
                        <div class="mt-4 pt-4 border-t border-gray-50 flex justify-end">
                            <form action="{{ route('sessions.cancel', $session) }}" method="POST">
                                @csrf @method('PATCH')
                                <button type="submit" class="text-xs font-bold {{ $session->status === 'inactive' ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $session->status === 'inactive' ? __('Restore') : __('Cancel Session') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="col-span-full text-center py-10 text-gray-500">{{ __('No sessions yet.') }}</p>
                @endforelse
            </div>
        </div>

        <!-- Students -->
        <div id="students" class="tab-content hidden space-y-4">
            <div class="flex flex-col md:flex-row gap-4 justify-between items-center mb-6">
                <div class="flex gap-2 w-full md:w-auto">
                    <input type="text" id="studentsSearch" placeholder="{{ __('Search students...') }}" class="px-4 py-2 border border-gray-200 rounded-lg w-full">
                    <select id="studentsPaymentFilter" class="px-4 py-2 border border-gray-200 rounded-lg">
                        <option value="all">{{ __('All Payments') }}</option>
                        <option value="paid">{{ __('Paid') }}</option>
                        <option value="unpaid">{{ __('Unpaid') }}</option>
                    </select>

                    <select id="studentsGroupFilter" class="px-2 py-2 border border-gray-200 rounded-lg">
                        <option value="all">{{ __('All Groups') }}</option>
                        @foreach($subject->groups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>
                
                <button onclick="openAddStudentModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center gap-2 whitespace-nowrap">
                    <i data-lucide="plus" class="w-4 h-4"></i> {{ __('Add Student') }}
                </button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="studentsList">
                @forelse($subject->students as $student)
                @php
                    $currentMonth = now()->month;
                    $currentYear = now()->year;
                    $paidThisMonth = $student->payments->contains(function ($payment) use ($subject, $currentMonth, $currentYear) {
                        return (int) $payment->subject_id === (int) $subject->id
                            && $payment->paid_at
                            && $payment->paid_at->month === $currentMonth
                            && $payment->paid_at->year === $currentYear;
                    });
                @endphp

                <div class="student-card bg-white p-4 rounded-xl border border-gray-200 flex justify-between items-center gap-2"
                    data-payment-status="{{ $paidThisMonth ? 'paid' : 'unpaid' }}"
                    data-group-id="{{ $student->pivot->group_id ?? 'none' }}"
                    data-search="{{ mb_strtolower(($student->pivot->student_name ?: $student->full_name) . ' ' . ($student->phone ?? ''), 'UTF-8') }}">

                    <!-- Left Side -->
                    <div class="flex items-center gap-3 min-w-0">

                        @php
                            $studentDisplayName = $student->pivot->student_name ?: $student->full_name;
                        @endphp

                        <!-- Avatar -->
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 text-white rounded-full flex items-center justify-center font-bold shadow-sm shrink-0">
                            {{ mb_strtoupper(mb_substr($studentDisplayName, 0, 1, 'UTF-8'), 'UTF-8') }}
                        </div>

                        <!-- Info -->
                        <div class="min-w-0">
                            <h4 class="font-bold text-gray-800 truncate">{{ $studentDisplayName }}</h4>

                            <!-- Group -->
                            <p class="text-xs text-gray-500 truncate">
                                {{ ($groupsById ?? $subject->groups->keyBy('id'))->get($student->pivot->group_id)?->name ?? __('No Group') }}
                            </p>

                            <!-- Payment status -->
                            <span class="text-[10px] font-bold uppercase {{ $paidThisMonth ? 'text-green-600' : 'text-red-600' }}">
                                {{ $paidThisMonth ? __('Paid') : __('Unpaid') }}
                            </span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex gap-2 shrink-0">
                        <a href="{{ route('subject.students.show', [$subject, $student]) }}"
                        class="p-2 text-gray-400 hover:text-blue-600 transition">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </a>

                        <form action="{{ route('subjects.removeStudent', [$subject, $student]) }}"
                            method="POST"
                            onsubmit="return confirm(@json(__('Remove student?')))">
                            @csrf @method('DELETE')

                            <button type="submit"
                                    class="p-2 text-gray-400 hover:text-red-600 transition">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>

                </div>
            @empty
                <p class="col-span-full text-center py-10 text-gray-500">{{ __('No students yet.') }}</p>
            @endforelse
            </div>
        </div>

        <!-- Playlists -->
        <div id="playlists" class="tab-content hidden space-y-6">
            <div class="flex justify-between items-center">
                <h2 class="text-xl font-bold text-gray-800">{{ __('Playlists') }}</h2>
                <button onclick="openAddPlaylistModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">{{ __('New Playlist') }}</button>
            </div>
            <div class="space-y-4">
                @forelse($subject->playlists as $playlist)
                    <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden">
                        <div class="p-6 bg-gray-50 border-b border-gray-200 flex flex-col md:flex-row md:justify-between md:items-center gap-4">
                            <div>
                                <h3 class="text-lg font-bold text-gray-800">{{ $playlist->name }}</h3>
                                <div class="mt-2 text-sm text-gray-500 space-y-1">
                                    <p>{{ $playlist->materials_count }} {{ __('Videos') }} · {{ __('Subscribers') }}: {{ $playlist->students_count }} · {{ __('Views') }}: {{ $playlist->views_count }}</p>
                                    <p>{{ __('Scope') }}: {{ __(['all' => 'All Students', 'groups' => 'Groups', 'students' => 'Students'][$playlist->access_scope] ?? $playlist->access_scope) }} · {{ __('Created') }}: {{ $playlist->created_at->translatedFormat('d M Y') }}</p>
                                    <p>{{ __('Price') }}: {{ number_format($playlist->price ?? 0) }} {{ __('EGP') }} · {{ __('Target') }}:
                                        @if($playlist->access_scope === 'groups')
                                            {{ $playlist->groups->isNotEmpty() ? $playlist->groups->pluck('name')->join(', ') : __('No groups selected') }}
                                        @elseif($playlist->access_scope === 'students')
                                            {{ app()->getLocale() === 'ar' ? 'طلاب محددون' : __('Selected students') }} ({{ $playlist->students_count }})
                                        @else
                                            {{ __('All groups') }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2 items-center">
                                <button type="button" onclick="openPlaylistAnalytics({{ $playlist->id }})" class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-bold rounded-lg hover:bg-indigo-700 flex items-center gap-2">
                                    <i data-lucide="bar-chart-2" class="w-3.5 h-3.5"></i> {{ __('Analysis') }}
                                </button>
                                <button onclick="copyToClipboard('{{ route('student.playlists.show', $playlist) }}')" class="px-3 py-1.5 bg-green-600 text-white text-xs font-bold rounded-lg hover:bg-green-700 flex items-center gap-2">
                                    <i data-lucide="link" class="w-3.5 h-3.5"></i> {{ __('Copy Link') }}
                                </button>
                                <button onclick="openEditPlaylistModal({{ $playlist->id }})" class="px-3 py-1.5 bg-slate-900 text-white text-xs font-bold rounded-lg hover:bg-slate-800">
                                    {{ __('Edit') }}
                                </button>
                                <button onclick="openAddVideoToPlaylistModal({{ $playlist->id }})" class="px-3 py-1.5 bg-blue-600 text-white text-xs font-bold rounded-lg hover:bg-blue-700">{{ __('Add Video') }}</button>
                                @php
                                    $playlistDeleteWarning = app()->getLocale() === 'ar'
                                        ? "هل أنت متأكد من حذف قائمة التشغيل ({$playlist->name})؟\nسيتم فك ارتباط {$playlist->materials_count} فيديو/ملف (لن يتم حذفها من المادة)، لكن سيتم حذف سجل مدفوعات وصلاحيات هذه القائمة نهائياً."
                                        : "Are you sure you want to delete playlist ({$playlist->name})?\n{$playlist->materials_count} material(s) will be unlinked (not deleted), and all payment/access records for this playlist will be permanently deleted.";
                                @endphp
                                <form action="{{ route('playlists.destroy', $playlist) }}" method="POST" data-confirm-message="{{ $playlistDeleteWarning }}" onsubmit="return confirm(this.dataset.confirmMessage)">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 text-gray-400 hover:text-red-600"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                </form>
                            </div>
                        </div>
                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($playlist->materials as $material)
                                <div class="flex items-center justify-between gap-2 p-3 bg-gray-50 rounded-xl min-w-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <i data-lucide="{{ $material->isVideo() ? 'play' : 'file' }}" class="w-5 h-5 shrink-0 {{ $material->isBunnyVideo() ? 'text-emerald-600' : 'text-gray-400' }}"></i>
                                        <span class="text-sm font-medium text-gray-700 truncate">{{ $material->name }}</span>
                                        @if ($material->isBunnyVideo())
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700 shrink-0">
                                                <i data-lucide="shield-check" class="w-3 h-3"></i>
                                                {{ __('محمي') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        @if(!$material->isVideo())
                                            {{-- Open in new tab --}}
                                            <a href="{{ route('materials.serve', $material) }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               title="{{ __('Open in new tab') }}"
                                               class="p-1.5 text-gray-400 hover:text-blue-600 transition rounded-lg hover:bg-blue-50">
                                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                            </a>
                                            {{-- Download --}}
                                            <a href="{{ route('materials.serve', ['material' => $material, 'download' => 1]) }}"
                                               title="{{ __('Download') }}"
                                               class="p-1.5 text-gray-400 hover:text-green-600 transition rounded-lg hover:bg-green-50">
                                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                            </a>
                                        @endif
                                        <form action="{{ route('materials.destroy', $material) }}" method="POST" onsubmit="return confirm(@json(__('Are you sure you want to delete this material?')))">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                    title="{{ __('Delete') }}"
                                                    class="p-1.5 text-gray-400 hover:text-red-600 transition rounded-lg hover:bg-red-50">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="text-center py-10 text-gray-500">{{ __('No playlists yet.') }}</p>
                @endforelse
            </div>
        </div>

        <!-- Materials -->
        <div id="materials" class="tab-content hidden space-y-6">
            <div class="grid md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-xl border border-gray-200">
                    <h3 class="font-bold mb-4">{{ __('Upload File') }}</h3>
                    <form action="{{ route('materials.store', $subject) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="text" name="name" placeholder="{{ __('File Title') }}" required maxlength="255" class="w-full px-3 py-2 border rounded-lg">
                        <input type="file" name="file" required accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.zip" class="w-full text-sm">
                        <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700">{{ __('Upload') }}</button>
                    </form>
                </div>
                <div class="md:col-span-2 space-y-3">
                    @foreach($subject->materials as $material)
                        <div class="bg-white p-4 rounded-xl border border-gray-200 flex justify-between items-center gap-2 min-w-0">
                            <div class="flex items-center gap-3 min-w-0">
                                <i data-lucide="{{ $material->isVideo() ? 'play' : 'file' }}" class="w-5 h-5 shrink-0 {{ $material->isBunnyVideo() ? 'text-emerald-600' : 'text-gray-400' }}"></i>
                                <span class="font-medium truncate">{{ $material->name }}</span>
                                @if ($material->isBunnyVideo())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700 shrink-0">
                                        <i data-lucide="shield-check" class="w-3 h-3"></i>
                                        {{ __('محمي') }}
                                    </span>
                                @elseif(!$material->isVideo())
                                    <span class="text-xs text-gray-400 uppercase font-bold shrink-0">{{ $material->file_type }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if(!$material->isVideo())
                                    {{-- Open in new tab --}}
                                    <a href="{{ route('materials.serve', $material) }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       title="{{ __('Open in new tab') }}"
                                       class="p-2 text-gray-400 hover:text-blue-600 transition rounded-lg hover:bg-blue-50">
                                        <i data-lucide="external-link" class="w-4 h-4"></i>
                                    </a>
                                    {{-- Download --}}
                                    <a href="{{ route('materials.serve', ['material' => $material, 'download' => 1]) }}"
                                       title="{{ __('Download') }}"
                                       class="p-2 text-gray-400 hover:text-green-600 transition rounded-lg hover:bg-green-50">
                                        <i data-lucide="download" class="w-4 h-4"></i>
                                    </a>
                                @endif
                                <form action="{{ route('materials.destroy', $material) }}" method="POST" onsubmit="return confirm(@json(__('Are you sure you want to delete this material?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            title="{{ __('Delete') }}"
                                            class="p-2 text-gray-400 hover:text-red-600 transition rounded-lg hover:bg-red-50">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        
        <!-- Groups -->
        @php
            $maxGroupStudents = \App\Models\Group::maxStudents();
            $maxGroupsPerSubject = \App\Models\Group::maxGroupsPerSubject();
            $isAr = app()->getLocale() === 'ar';
        @endphp
        <div id="groups" class="tab-content hidden space-y-4">

            <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
                <div>
                    <h2 class="text-xl font-bold">{{ __('Groups') }}</h2>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $isAr
                            ? "الحد الأقصى {$maxGroupStudents} طالب لكل مجموعة • {$subject->groups->count()} / {$maxGroupsPerSubject} مجموعة في المادة"
                            : "Max {$maxGroupStudents} students per group • {$subject->groups->count()} / {$maxGroupsPerSubject} groups used" }}
                    </p>
                </div>
                <button type="button"
                        onclick="openAddGroupModal()"
                        @if($subject->groups->count() >= $maxGroupsPerSubject) disabled @endif
                        class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed transition text-sm font-medium">
                    {{ __('New Group') }}
                </button>
            </div>

            @if($subject->groups->isEmpty())
                <div class="bg-white rounded-2xl border border-dashed border-gray-200 p-10 text-center">
                    <div class="mx-auto w-12 h-12 rounded-xl bg-indigo-50 flex items-center justify-center mb-3">
                        <i data-lucide="users" class="w-6 h-6 text-indigo-600"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-1">
                        {{ $isAr ? 'لا توجد مجموعات بعد' : __('No groups yet') }}
                    </h3>
                    <p class="text-sm text-gray-500 mb-4">
                        {{ $isAr
                            ? "أنشئ مجموعات لتنظيم طلابك وحصصك واختباراتك (الحد الأقصى {$maxGroupStudents} طالب لكل مجموعة)."
                            : "Create groups to organize students, sessions, and quizzes (max {$maxGroupStudents} students per group)." }}
                    </p>
                    <button type="button" onclick="openAddGroupModal()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-medium">
                        {{ __('New Group') }}
                    </button>
                </div>
            @else
                <div class="grid md:grid-cols-3 gap-4">

                    @foreach($subject->groups as $group)
                        @php
                            $gStudents = (int) ($group->students_count ?? 0);
                            $gSessions = (int) ($group->sessions_count ?? 0);
                            $gQuizzes = (int) ($group->quizzes_count ?? 0);
                            $gAssignments = (int) ($group->assignments_count ?? 0);
                            $gPlaylists = (int) ($group->playlists_count ?? 0);
                            $capacityPct = min(100, (int) round(($gStudents / max(1, $maxGroupStudents)) * 100));
                            $isFull = $gStudents >= $maxGroupStudents;
                            $isNearFull = !$isFull && $capacityPct >= 80;
                            $barColor = $isFull ? 'bg-red-500' : ($isNearFull ? 'bg-amber-500' : 'bg-indigo-600');
                            $badgeColor = $isFull
                                ? 'bg-red-50 text-red-700 border-red-200'
                                : ($isNearFull ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200');
                            $deleteWarning = $isAr
                                ? "هل أنت متأكد من حذف المجموعة ({$group->name})؟\nسيتم:\n- حذف {$gSessions} حصة مرتبطة بهذه المجموعة نهائياً.\n- فك ارتباط {$gStudents} طالب (سيبقون في المادة بدون مجموعة).\n- إزالة ارتباط {$gQuizzes} اختبار و {$gAssignments} واجب و {$gPlaylists} بلاي ليست."
                                : "Are you sure you want to delete group ({$group->name})?\nThis will:\n- Permanently delete {$gSessions} session(s).\n- Unassign {$gStudents} student(s) (kept in subject).\n- Detach {$gQuizzes} quiz(zes), {$gAssignments} assignment(s), and {$gPlaylists} playlist(s).";
                        @endphp
                        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition p-5">

                            <!-- Header -->
                            <div class="flex justify-between items-start gap-2 mb-4">
                                <h3 class="font-bold text-lg text-gray-800 break-words">{{ $group->name }}</h3>

                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button"
                                            data-group-id="{{ $group->id }}"
                                            data-group-name="{{ $group->name }}"
                                            data-update-url="{{ route('groups.update', $group) }}"
                                            onclick="openEditGroupModal(this)"
                                            title="{{ $isAr ? 'تعديل اسم المجموعة' : __('Edit Group') }}"
                                            class="text-gray-400 hover:text-indigo-600 transition">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </button>

                                    <form action="{{ route('groups.destroy', $group) }}"
                                          method="POST"
                                          data-confirm-message="{{ $deleteWarning }}"
                                          onsubmit="return confirm(this.dataset.confirmMessage)">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                title="{{ $isAr ? 'حذف المجموعة' : __('Delete Group') }}"
                                                class="text-red-500 hover:text-red-700 transition">
                                            <i data-lucide="trash-2" class="w-5 h-5"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Students & Capacity -->
                            <div class="bg-gray-50 rounded-xl px-4 py-3 mb-4 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-3">
                                        <div class="p-2 bg-blue-50 rounded-lg">
                                            <i data-lucide="users" class="w-5 h-5 text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">{{ __('Students') }}</p>
                                            <p class="text-sm font-bold text-gray-800" dir="ltr">
                                                {{ $gStudents }} / {{ $maxGroupStudents }}
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full border {{ $badgeColor }}">
                                        @if($isFull)
                                            {{ $isAr ? 'ممتلئة' : __('Full') }}
                                        @elseif($isNearFull)
                                            {{ $isAr ? 'قريبة من الامتلاء' : __('Almost Full') }}
                                        @else
                                            {{ $capacityPct }}%
                                        @endif
                                    </span>
                                </div>
                                <div class="w-full h-1.5 bg-gray-200 rounded-full overflow-hidden">
                                    <div class="h-full {{ $barColor }} rounded-full transition-all" style="width: {{ $capacityPct }}%"></div>
                                </div>
                            </div>

                            <!-- Profits -->
                            <div class="text-xs text-gray-400 font-bold uppercase tracking-widest mb-2">
                                {{ __('Profits') }}
                            </div>

                            <div class="space-y-2 text-sm">
                                <p class="flex justify-between">
                                    <span class="text-gray-500">{{ __('This Month') }}</span>
                                    <span class="text-green-600 font-bold">
                                        {{ number_format($group->current_month_profit ?? 0) }} {{ __('EGP') }}
                                    </span>
                                </p>

                                <p class="flex justify-between">
                                    <span class="text-gray-500">{{ __('Last Month') }}</span>
                                    <span class="text-blue-600 font-bold">
                                        {{ number_format($group->last_month_profit ?? 0) }} {{ __('EGP') }}
                                    </span>
                                </p>
                            </div>

                        </div>
                    @endforeach

                </div>
            @endif
        </div>

        <!-- Quizzes -->
        <div id="quizzes" class="tab-content hidden space-y-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold">{{ __('Quizzes') }}</h2>

                <div class="flex gap-2 flex-wrap">
                    <a href="{{ route('question-bank.index', $subject) }}" class="px-3 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 flex items-center gap-1 text-sm">
                        <i data-lucide="library" class="w-4 h-4"></i>
                        {{ __('Question Bank') }}
                    </a>
                    <a href="{{ route('quizzes.create', $subject) }}" class="px-3 py-2 bg-blue-600 text-white rounded-lg">
                        {{ __('Create Quiz') }}
                    </a>
                    <a href="{{ route('quizzes.index', $subject) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg">
                        {{ __('View All Quizzes') }}
                    </a>
                </div>
            </div>
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($subject->quizzes as $quiz)
                    <div class="bg-white p-6 rounded-xl border border-gray-200">
                        <div class="flex justify-between mb-4">
                            <h3 class="font-bold text-lg">{{ $quiz->title }}</h3>
                            <div class="flex gap-2">
                                <a href="{{ route('quizzes.show', [$subject, $quiz]) }}" class="text-gray-400 hover:text-blue-600"><i data-lucide="eye" class="w-4 h-4"></i></a>
                                <form action="{{ route('quizzes.destroy', [$subject, $quiz]) }}" method="POST" onsubmit="return confirm(@json(app()->getLocale() === 'ar' ? 'هل أنت متأكد من حذف هذا الاختبار وجميع محاولات الطلاب؟' : __('Are you sure you want to delete this quiz?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-gray-400 hover:text-red-600"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                </form>
                            </div>
                        </div>
                        <div class="text-sm text-gray-500">
                            <p>{{ $quiz->duration_minutes }} {{ app()->getLocale() === 'ar' ? 'دقيقة' : __('mins') }} • {{ $quiz->start_time->translatedFormat('d M, H:i') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Assignments -->
        @php $isAr = app()->getLocale() === 'ar'; @endphp
        <div id="assignments" class="tab-content hidden space-y-6">
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-800">{{ $isAr ? 'الواجبات' : __('Assignments') }}</h2>
                    <p class="text-sm text-gray-500">{{ $isAr ? 'واجبات منزلية بمواعيد تسليم وتصحيح ذكي مع إمكانية التعديل اليدوي.' : __('Homework assignments with deadlines, automated AI grading and manual overrides.') }}</p>
                </div>
                <div class="flex gap-2 flex-wrap">
                    <a href="{{ route('assignments.create', $subject) }}"
                       style="background-color:#4f46e5;color:#ffffff;"
                       class="px-4 py-2 bg-indigo-600 text-white font-bold text-sm rounded-xl hover:bg-indigo-700 transition flex items-center gap-1.5 shadow-sm">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>{{ $isAr ? 'إنشاء واجب' : __('Create Assignment') }}</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($subject->assignments as $assignment)
                    @php
                        $isOpen = $assignment->isOpen();
                        $isClosed = $assignment->isClosed();
                    @endphp
                    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <h3 class="font-bold text-gray-900 line-clamp-1">{{ $assignment->title }}</h3>
                                @if ($isOpen)
                                    <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                        {{ $isAr ? 'مفتوح' : __('Open') }}
                                    </span>
                                @elseif($isClosed)
                                    <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-600 border border-gray-200 shrink-0">
                                        {{ $isAr ? 'مغلق' : __('Closed') }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200 shrink-0">
                                        {{ $isAr ? 'قادم' : __('Upcoming') }}
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs text-gray-500 line-clamp-2 mb-3">{{ filled($assignment->description) ? $assignment->description : ($isAr ? 'لا يوجد وصف.' : __('No description.')) }}</p>

                            <div class="space-y-1.5 text-xs text-gray-600 border-t border-b border-gray-100 py-2.5 mb-3">
                                <div class="flex justify-between">
                                    <span class="text-gray-400">{{ $isAr ? 'موعد التسليم:' : __('Due Date:') }}</span>
                                    <span class="font-bold text-red-600" dir="ltr">{{ $assignment->due_time->translatedFormat('d M, H:i') }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-400">{{ $isAr ? 'الدرجة النهائية:' : __('Max Points:') }}</span>
                                    <span class="font-bold text-gray-900">{{ number_format($assignment->total_points, 1) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-400">{{ $isAr ? 'التسليمات:' : __('Submissions:') }}</span>
                                    <span class="font-bold text-indigo-600" dir="ltr">{{ $assignment->graded_submissions ?? 0 }} / {{ $assignment->total_submissions ?? 0 }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <a href="{{ route('assignments.show', [$subject, $assignment]) }}"
                               style="background-color:#4f46e5;color:#ffffff;"
                               class="flex-1 py-2 px-3 text-center bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs transition">
                                {{ $isAr ? 'التسليمات والدرجات' : __('Submissions & Grades') }}
                            </a>
                            <a href="{{ route('assignments.edit', [$subject, $assignment]) }}" class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="{{ __('Edit') }}">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </a>
                            <form action="{{ route('assignments.destroy', [$subject, $assignment]) }}" method="POST" onsubmit="return confirm(@json(__('Are you sure you want to delete this assignment?')))">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="{{ __('Delete') }}">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white border border-gray-200 rounded-2xl p-8 text-center text-gray-500">
                        <i data-lucide="file-text" class="w-10 h-10 mx-auto mb-2 text-gray-400"></i>
                        <p class="font-medium text-sm">{{ $isAr ? 'لم يتم إنشاء أي واجبات بعد.' : __('No assignments created yet.') }}</p>
                        <a href="{{ route('assignments.create', $subject) }}"
                           style="background-color:#4f46e5;color:#ffffff;"
                           class="inline-block mt-3 px-5 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-bold hover:bg-indigo-700 transition shadow-sm">
                            {{ $isAr ? 'إنشاء أول واجب' : __('Create First Assignment') }}
                        </a>
                    </div>
                @endforelse
            </div>
        </div>
        <div id="analytics" class="tab-content hidden space-y-6">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="text-xl font-black text-slate-900 flex items-center gap-2">
                            <i data-lucide="bar-chart-3" class="w-5 h-5 text-indigo-600"></i>
                            <span>{{ __('Video Views Analytics') }}</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">{{ __('Video analytics for all playlists and target audiences in this subject.') }}</p>
                    </div>
                    <p id="analyticsSelectedPlaylistLabel" class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-700 bg-indigo-50 px-3 py-1 rounded-full empty:hidden"></p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] gap-3 pt-3 border-t border-slate-100">
                    <div>
                        <label for="analyticsPlaylistFilter" class="block text-[11px] font-bold text-slate-500 mb-1">{{ app()->getLocale() === 'ar' ? 'قائمة التشغيل' : __('Playlist') }}</label>
                        <select id="analyticsPlaylistFilter" class="w-full min-h-[42px] px-3 py-2 border border-slate-200 rounded-xl text-sm bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            <option value="">{{ __('All Playlists') }}</option>
                            @foreach($subject->playlists as $playlist)
                                <option value="{{ $playlist->id }}">{{ $playlist->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="analyticsMaterialFilter" class="block text-[11px] font-bold text-slate-500 mb-1">{{ app()->getLocale() === 'ar' ? 'الفيديو / المحتوى' : __('Video') }}</label>
                        <select id="analyticsMaterialFilter" class="w-full min-h-[42px] px-3 py-2 border border-slate-200 rounded-xl text-sm bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            <option value="">{{ app()->getLocale() === 'ar' ? 'كل الفيديوهات' : __('All Videos') }}</option>
                            @foreach($subject->playlists as $playlist)
                                <optgroup label="{{ $playlist->name }}">
                                    @foreach($playlist->materials as $material)
                                        <option value="{{ $material->id }}">{{ $material->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="analyticsWatchFilter" class="block text-[11px] font-bold text-slate-500 mb-1">{{ app()->getLocale() === 'ar' ? 'حالة المشاهدة' : __('Watch Status') }}</label>
                        <select id="analyticsWatchFilter" class="w-full min-h-[42px] px-3 py-2 border border-slate-200 rounded-xl text-sm bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                            <option value="all">{{ __('All students') }}</option>
                            <option value="not_watched_any">{{ __('Not watched any videos') }}</option>
                            <option value="watched_any">{{ __('Watched any videos') }}</option>
                            <option value="not_watched_playlist">{{ __('Not watched selected playlist') }}</option>
                            <option value="watched_playlist">{{ __('Watched selected playlist') }}</option>
                            <option value="not_watched_video">{{ __('Not watched selected video') }}</option>
                            <option value="watched_video">{{ __('Watched selected video') }}</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="button" onclick="resetAnalyticsFilters()" class="w-full lg:w-auto min-h-[42px] px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl text-xs hover:bg-slate-200 transition whitespace-nowrap shrink-0 inline-flex items-center justify-center gap-1.5">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            <span>{{ __('Reset Filters') }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-500">{{ __('Playlists') }}</span>
                        <p class="mt-2 text-3xl font-black text-slate-900">{{ $playlistTotals->playlists }}</p>
                        <p class="mt-1.5 text-[11px] text-slate-400">{{ __('Total playlists in this subject') }}</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-indigo-50 text-indigo-600 shrink-0">
                        <i data-lucide="list-video" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-500">{{ __('Target Audience') }}</span>
                        <p class="mt-2 text-3xl font-black text-blue-600">{{ $playlistTotals->target_students }}</p>
                        <p class="mt-1.5 text-[11px] text-slate-400">{{ __('Total eligible students across all playlists') }}</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-blue-50 text-blue-600 shrink-0">
                        <i data-lucide="users" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-500">{{ app()->getLocale() === 'ar' ? 'إجمالي المشاهدات' : __('Total Views') }}</span>
                        <p class="mt-2 text-3xl font-black text-amber-600">{{ $playlistTotals->total_views }}</p>
                        <p class="mt-1.5 text-[11px] text-slate-400">{{ __('All videos combined') }}</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-amber-50 text-amber-600 shrink-0">
                        <i data-lucide="eye" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex items-start justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-500">{{ __('Overall Completion Rate') }}</span>
                        <p class="mt-2 text-3xl font-black text-emerald-600">{{ $playlistTotals->average_completion_rate }}%</p>
                        <p class="mt-1.5 text-[11px] text-slate-400">{{ __('Average completion across playlists') }}</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-emerald-50 text-emerald-600 shrink-0">
                        <i data-lucide="trending-up" class="w-5 h-5"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-800">{{ __('Video Completion Overview') }}</h3>
                        <p class="text-sm text-gray-500 mt-1">{{ __('Percent of target audience who watched the full playlist and average coverage across videos.') }}</p>
                    </div>
                    <span class="text-sm font-semibold text-slate-700">{{ $playlistTotals->average_coverage }}%</span>
                </div>
                <div class="mt-4 h-3 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full bg-blue-600" style="width: {{ $playlistTotals->average_coverage }}%"></div>
                </div>
            </div>

            <div id="analyticsSummaryGrid" class="grid gap-4 {{ $subject->playlists->count() === 1 ? 'grid-cols-1' : 'grid-cols-1 xl:grid-cols-2' }}">
                @foreach($subject->playlists as $playlist)
                    @php
                        $stats = $playlistAnalytics[$playlist->id] ?? null;
                        $isSinglePlaylist = $subject->playlists->count() === 1;
                    @endphp
                    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm" data-playlist-id="{{ $playlist->id }}">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-bold text-gray-800">{{ $playlist->name }}</h3>
                                <p class="text-sm text-gray-500">{{ __('Playlist Title') }} · {{ $stats->material_count ?? 0 }} {{ __('Videos') }}</p>
                                <p class="text-xs text-slate-500 mt-2">{{ $stats->audience_penetration ?? 0 }}% {{ __('of target audience watched at least one video') }}</p>
                            </div>
                            <span class="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 shrink-0 self-start">
                                {{ __('Target Audience') }}: {{ $stats->target_count ?? 0 }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 {{ $isSinglePlaylist ? 'lg:grid-cols-6' : '' }} gap-3 mt-5">
                            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 flex flex-col justify-between h-full">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-500">{{ __('Unique Students') }}</p>
                                    <p class="mt-2 text-2xl font-black text-gray-900">{{ $stats->unique_viewers_count ?? 0 }}</p>
                                </div>
                                <p class="mt-1.5 text-xs text-gray-500">{{ __('Watched at least one video') }}</p>
                            </div>
                            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 flex flex-col justify-between h-full">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-500">{{ __('Completed all videos') }}</p>
                                    <p class="mt-2 text-2xl font-black text-emerald-600">{{ $stats->completed_count ?? 0 }}</p>
                                </div>
                                <p class="mt-1.5 text-xs text-gray-500">{{ __('Watched a section of each video') }}</p>
                            </div>
                            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 flex flex-col justify-between h-full">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-500">{{ __('Partial progress') }}</p>
                                    <p class="mt-2 text-2xl font-black text-amber-600">{{ $stats->partial_count ?? 0 }}</p>
                                </div>
                                <p class="mt-1.5 text-xs text-gray-500">{{ app()->getLocale() === 'ar' ? 'لم يُكمل جميع الفيديوهات' : __('Did not finish all videos') }}</p>
                            </div>
                            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 flex flex-col justify-between h-full">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-500">{{ __('Did not watch') }}</p>
                                    <p class="mt-2 text-2xl font-black text-slate-700">{{ $stats->not_started_count ?? 0 }}</p>
                                </div>
                                <p class="mt-1.5 text-xs text-gray-500">{{ __('Out of target audience') }}</p>
                            </div>
                            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 flex flex-col justify-between h-full">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-500">{{ app()->getLocale() === 'ar' ? 'إجمالي المشاهدات' : __('Total Views') }}</p>
                                    <p class="mt-2 text-2xl font-black text-indigo-600">{{ $stats->total_views ?? 0 }}</p>
                                </div>
                                <p class="mt-1.5 text-xs text-gray-500">{{ __('All videos combined') }}</p>
                            </div>
                            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 flex flex-col justify-between h-full">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-500">{{ __('Average video coverage') }}</p>
                                    <p class="mt-2 text-2xl font-black text-blue-600">{{ $stats->average_coverage ?? 0 }}%</p>
                                </div>
                                <p class="mt-1.5 text-xs text-gray-500">{{ __('Percent of target audience who watched videos') }}</p>
                            </div>
                        </div>

                        <div class="mt-5 text-sm text-gray-500">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-700">{{ app()->getLocale() === 'ar' ? 'نسبة الإكمال' : __('Completion Rate') }}</span>
                                <span class="font-bold text-slate-900">{{ $stats->completion_rate ?? 0 }}%</span>
                            </div>
                            <div class="h-2.5 mt-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-emerald-500 rounded-full transition-all" style="width: {{ $stats->completion_rate ?? 0 }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-start border-collapse min-w-[800px]">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr class="whitespace-nowrap">
                                <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500">{{ __('Playlist') }}</th>
                                <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500">{{ __('Student') }}</th>
                                <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 text-center">{{ __('Videos Watched') }}</th>
                                <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500 text-center">{{ __('Progress') }}</th>
                                <th class="px-6 py-4 text-xs font-black uppercase tracking-widest text-gray-500">{{ __('Last Viewed') }}</th>
                            </tr>
                        </thead>
                        <tbody id="analyticsTableBody" class="divide-y divide-gray-100">
                            @forelse($videoViewStats as $stat)
                                @php
                                    $playlist = ($playlistsById ?? $subject->playlists->keyBy('id'))->get($stat->playlist_id);
                                    $playlistMaterialCount = $playlistAnalytics[$stat->playlist_id]->material_count ?? 0;
                                    $progressLabel = __('Partial progress');
                                    if ($stat->touched_materials === 0) {
                                        $progressLabel = __('No views');
                                    } elseif ($playlistMaterialCount && $stat->touched_materials >= $playlistMaterialCount) {
                                        $progressLabel = __('Completed all videos');
                                    }
                                @endphp
                                <tr class="hover:bg-gray-50 transition whitespace-nowrap" data-playlist-id="{{ $stat->playlist_id }}">
                                    <td class="px-6 py-4">
                                        <p class="font-bold text-gray-800">{{ optional($playlist)->name ?? __('Deleted Playlist') }}</p>
                                        <p class="text-xs text-gray-500">{{ $stat->touched_materials }} / {{ $playlistMaterialCount }} {{ __('Videos') }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-bold text-blue-600">{{ $stat->student_name }}</p>
                                        <p class="text-xs text-gray-500">{{ $stat->group_name ?? __('No Group') }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="px-3 py-1 bg-blue-50 text-blue-700 rounded-full font-black text-xs">{{ $stat->touched_materials }} / {{ $playlistMaterialCount }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $progressLabel === __('Completed all videos') ? 'bg-emerald-50 text-emerald-700' : ($progressLabel === __('No views') ? 'bg-slate-100 text-slate-700' : 'bg-yellow-50 text-amber-700') }}">
                                            {{ $progressLabel }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="text-sm text-gray-500">{{ $stat->last_viewed_at ? \Carbon\Carbon::parse($stat->last_viewed_at)->diffForHumans() : __('N/A') }}</p>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">{{ __('No view data available yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->

<!-- add student modal -->
<div id="addStudentModal" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-6 w-full max-w-md">
        <h3 class="text-xl font-bold mb-4">{{ __('Add Student') }}</h3>
        <form action="{{ route('subjects.addStudent', $subject) }}" method="POST" class="space-y-4">
            @csrf
            <input type="text" name="full_name" placeholder="{{ __('Student Name') }}" required class="w-full px-3 py-2 border rounded-lg">
            <input type="text" name="phone" placeholder="{{ __('Phone') }}" required class="w-full px-3 py-2 border rounded-lg">
            <input type="text" name="parents_phone" placeholder="{{ __('Parents Phone') }}" class="w-full px-3 py-2 border rounded-lg">
            <select name="group_id" class="w-full px-3 py-2 border rounded-lg">
                <option value="">{{ __('No Group') }}</option>
                @foreach($subject->groups as $group)
                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg">{{ __('Add') }}</button>
            <button type="button" onclick="closeAddStudentModal()" class="w-full text-gray-500 py-2">{{ __('Cancel') }}</button>
        </form>
    </div>
</div>
<!-- add video modal -->
<div id="addVideoModal" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    @php
        $canUploadBunny = (bool) (auth()->user()?->plan?->has_protected_video ?? false)
            && app(\App\Services\BunnyStreamService::class)->isConfigured();
    @endphp
    <div class="bg-white rounded-2xl p-6 w-full max-w-md space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-xl font-bold">{{ __('Add Video') }}</h3>
            <button type="button" onclick="closeAddVideoModal()" class="text-gray-400 hover:text-gray-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        @if ($canUploadBunny)
            <div class="grid grid-cols-2 gap-2 rounded-xl bg-gray-100 p-1">
                <button type="button" id="videoModeYoutubeBtn" onclick="switchVideoUploadMode('youtube')"
                    class="rounded-lg bg-white px-3 py-2 text-xs font-bold text-gray-800 shadow-sm transition">
                    YouTube
                </button>
                <button type="button" id="videoModeBunnyBtn" onclick="switchVideoUploadMode('bunny')"
                    class="rounded-lg px-3 py-2 text-xs font-bold text-gray-500 transition flex items-center justify-center gap-1">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    <span>{{ __('فيديو محمي') }}</span>
                </button>
            </div>
        @endif

        <form id="youtubeVideoForm" action="{{ route('materials.store', $subject) }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="upload_type" value="video">
            <input type="hidden" name="playlist_id" id="modal_playlist_id">
            <input type="text" name="name" placeholder="{{ __('Video Title') }}" required maxlength="255" class="w-full px-3 py-2 border rounded-lg">
            <input type="url" name="video_url" placeholder="{{ __('YouTube URL') }}" required maxlength="2048" class="w-full px-3 py-2 border rounded-lg">
            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold">{{ __('Add Video') }}</button>
            <button type="button" onclick="closeAddVideoModal()" class="w-full text-gray-500 py-2">{{ __('Cancel') }}</button>
        </form>

        @if ($canUploadBunny)
            <form id="bunnyVideoForm" onsubmit="return startBunnyDirectUpload(event)" class="hidden space-y-3">
                <input type="text" id="bunny_video_name" placeholder="{{ __('Video Title') }}" required class="w-full px-3 py-2 border rounded-lg text-sm">
                <input type="number" id="bunny_max_views" min="0" max="100" placeholder="{{ __('أقصى مشاهدات للطالب (اختياري)') }}" class="w-full px-3 py-2 border rounded-lg text-sm">
                <input type="file" id="bunny_video_file" accept="video/mp4,video/webm,video/quicktime,video/x-matroska" required class="w-full text-xs border rounded-lg p-2">
                <div id="bunnyUploadProgressWrap" class="hidden space-y-1">
                    <div class="flex justify-between text-xs font-bold text-indigo-700">
                        <span id="bunnyUploadStatus">{{ __('جاري التهيئة...') }}</span>
                        <span id="bunnyUploadPct">0%</span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-gray-100 overflow-hidden">
                        <div id="bunnyUploadBar" class="h-full bg-indigo-600 transition-all" style="width: 0%"></div>
                    </div>
                </div>
                <p id="bunnyUploadError" class="hidden rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700"></p>
                <button type="submit" id="bunnyUploadSubmitBtn" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-lg font-bold flex items-center justify-center gap-2 disabled:opacity-50">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                    <span>{{ __('رفع فيديو محمي ومشفّر') }}</span>
                </button>
                <button type="button" onclick="closeAddVideoModal()" class="w-full text-gray-500 py-2">{{ __('Cancel') }}</button>
            </form>
            <script src="https://cdn.jsdelivr.net/npm/tus-js-client@4.2.3/dist/tus.min.js"></script>
            <script>
                function switchVideoUploadMode(mode) {
                    const ytForm = document.getElementById('youtubeVideoForm');
                    const bnForm = document.getElementById('bunnyVideoForm');
                    const ytBtn = document.getElementById('videoModeYoutubeBtn');
                    const bnBtn = document.getElementById('videoModeBunnyBtn');
                    if (mode === 'bunny') {
                        ytForm.classList.add('hidden');
                        bnForm.classList.remove('hidden');
                        bnBtn.className = 'rounded-lg bg-white px-3 py-2 text-xs font-bold text-emerald-700 shadow-sm transition flex items-center justify-center gap-1';
                        ytBtn.className = 'rounded-lg px-3 py-2 text-xs font-bold text-gray-500 transition';
                    } else {
                        bnForm.classList.add('hidden');
                        ytForm.classList.remove('hidden');
                        ytBtn.className = 'rounded-lg bg-white px-3 py-2 text-xs font-bold text-gray-800 shadow-sm transition';
                        bnBtn.className = 'rounded-lg px-3 py-2 text-xs font-bold text-gray-500 transition flex items-center justify-center gap-1';
                    }
                }

                async function startBunnyDirectUpload(e) {
                    e.preventDefault();
                    const name = document.getElementById('bunny_video_name').value.trim();
                    const maxViewsRaw = document.getElementById('bunny_max_views').value;
                    const file = document.getElementById('bunny_video_file').files[0];
                    const playlistId = document.getElementById('modal_playlist_id')?.value || null;
                    const errEl = document.getElementById('bunnyUploadError');
                    const wrap = document.getElementById('bunnyUploadProgressWrap');
                    const statusEl = document.getElementById('bunnyUploadStatus');
                    const pctEl = document.getElementById('bunnyUploadPct');
                    const bar = document.getElementById('bunnyUploadBar');
                    const btn = document.getElementById('bunnyUploadSubmitBtn');

                    if (!name || !file) return false;
                    errEl.classList.add('hidden');
                    wrap.classList.remove('hidden');
                    btn.disabled = true;
                    statusEl.textContent = '{{ __('جاري التهيئة...') }}';

                    try {
                        const csrf = document.querySelector('meta[name="csrf-token"]').content;
                        const initRes = await fetch('{{ route('materials.bunny.init', $subject) }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                            body: JSON.stringify({
                                name,
                                file_size_bytes: file.size,
                                playlist_id: playlistId || null,
                                max_views_per_student: maxViewsRaw === '' ? null : parseInt(maxViewsRaw, 10),
                            }),
                        });
                        const initData = await initRes.json();
                        if (!initRes.ok) {
                            throw new Error(initData.message || @json(app()->getLocale() === 'ar' ? 'تعذر بدء رفع الفيديو.' : 'Upload initialization failed.'));
                        }

                        statusEl.textContent = '{{ __('جاري الرفع المباشر المشفّر...') }}';
                        const upload = new tus.Upload(file, {
                            endpoint: initData.tus_endpoint,
                            retryDelays: [0, 3000, 5000, 10000],
                            headers: {
                                AuthorizationSignature: initData.authorization_signature,
                                AuthorizationExpire: String(initData.authorization_expire),
                                VideoId: initData.video_id,
                                LibraryId: initData.library_id,
                            },
                            metadata: { filetype: file.type, title: name },
                            onError(err) {
                                errEl.textContent = err.message || @json(app()->getLocale() === 'ar' ? 'فشل رفع الفيديو.' : 'Upload failed.');
                                errEl.classList.remove('hidden');
                                btn.disabled = false;
                            },
                            onProgress(uploaded, total) {
                                const pct = Math.min(100, Math.round((uploaded / total) * 100));
                                bar.style.width = pct + '%';
                                pctEl.textContent = pct + '%';
                            },
                            async onSuccess() {
                                statusEl.textContent = '{{ __('جاري التفعيل...') }}';
                                try {
                                    const completeRes = await fetch('/materials/' + encodeURIComponent(initData.material_id) + '/bunny/complete', {
                                        method: 'POST',
                                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                                    });
                                    if (!completeRes.ok) {
                                        const errBody = await completeRes.json().catch(() => ({}));
                                        throw new Error(errBody.message || @json(app()->getLocale() === 'ar' ? 'تم رفع الملف لكن تعذر تفعيله.' : 'Upload completed, but activation failed.'));
                                    }
                                    window.location.reload();
                                } catch (completeErr) {
                                    errEl.textContent = completeErr.message;
                                    errEl.classList.remove('hidden');
                                    btn.disabled = false;
                                }
                            },
                        });
                        upload.start();
                    } catch (err) {
                        errEl.textContent = err.message;
                        errEl.classList.remove('hidden');
                        btn.disabled = false;
                    }
                    return false;
                }
            </script>
        @endif
    </div>
</div>

<!-- edit subject modal -->
<div id="editSubjectModal" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-6 w-full max-w-md">
        <h3 class="text-xl font-bold mb-4">{{ __('Edit Subject') }}</h3>
        <form action="{{ route('subjects.update', $subject) }}" method="POST" class="space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Subject Name') }}</label>
                <input type="text" name="name" value="{{ $subject->name }}" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-100">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Description') }}</label>
                <textarea name="description" rows="3" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-100">{{ $subject->description }}</textarea>
            </div>
            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold hover:bg-blue-700 transition">{{ __('Save Changes') }}</button>
            <button type="button" onclick="closeEditModal()" class="w-full text-gray-500 py-2">{{ __('Cancel') }}</button>
        </form>
    </div>
</div>

<!-- add group modal -->
<div id="addGroupModal" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-6 w-full max-w-md relative shadow-lg">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold">{{ __('Add Group') }}</h3>
            <button type="button" onclick="closeAddGroupModal()" class="text-gray-400 hover:text-red-500 transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="mb-4 rounded-xl bg-indigo-50 border border-indigo-100 p-3 text-xs text-indigo-800 leading-relaxed">
            <p class="font-semibold mb-0.5">
                {{ $isAr
                    ? "الحد الأقصى للمجموعة الواحدة: {$maxGroupStudents} طالب"
                    : "Maximum capacity per group: {$maxGroupStudents} students" }}
            </p>
            <p class="text-indigo-700/90">
                {{ $isAr
                    ? 'لضمان سرعة واستقرار الاختبارات لجميع الطلاب أثناء وقت الذروة، يمكنك إنشاء أكثر من مجموعة وتوزيع الطلاب عليها.'
                    : 'To keep quizzes fast and stable for all students during peak times, create additional groups to split larger classes.' }}
            </p>
        </div>

        <form action="{{ route('groups.store', $subject) }}"
              method="POST"
              class="space-y-4"
              onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn) { btn.disabled = true; btn.classList.add('opacity-60'); }">
            @csrf
            <input type="hidden" name="group_form_mode" value="create">
            <div>
                <input type="text"
                       name="name"
                       value="{{ old('group_form_mode') === 'create' ? old('name') : '' }}"
                       maxlength="255"
                       placeholder="{{ __('Group Name') }}"
                       required
                       class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-100 focus:border-indigo-400">
                @if(old('group_form_mode') === 'create')
                    @error('name')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                @endif
            </div>
            <button type="submit" class="w-full bg-indigo-600 text-white py-3 rounded-lg font-medium hover:bg-indigo-700 transition">{{ __('Add') }}</button>
            <button type="button" onclick="closeAddGroupModal()" class="w-full text-gray-500 py-2">{{ __('Cancel') }}</button>
        </form>
    </div>
</div>

<!-- edit group modal -->
<div id="editGroupModal" class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-6 w-full max-w-md relative shadow-lg">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xl font-bold">{{ $isAr ? 'تعديل اسم المجموعة' : __('Edit Group') }}</h3>
            <button type="button" onclick="closeEditGroupModal()" class="text-gray-400 hover:text-red-500 transition">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        @php
            $oldEditGroupId = old('edit_group_id');
            $oldEditGroup = is_numeric($oldEditGroupId) ? $subject->groups->firstWhere('id', (int) $oldEditGroupId) : null;
        @endphp
        <form id="editGroupForm"
              action="{{ $oldEditGroup ? route('groups.update', $oldEditGroup) : '' }}"
              method="POST"
              class="space-y-4"
              onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn) { btn.disabled = true; btn.classList.add('opacity-60'); }">
            @csrf
            @method('PATCH')
            <input type="hidden" name="group_form_mode" value="edit">
            <input type="hidden" name="edit_group_id" id="editGroupIdInput" value="{{ $oldEditGroup?->id ?? '' }}">
            <div>
                <input type="text"
                       id="editGroupNameInput"
                       name="name"
                       value="{{ old('group_form_mode') === 'edit' ? old('name') : '' }}"
                       maxlength="255"
                       placeholder="{{ __('Group Name') }}"
                       required
                       class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-100 focus:border-indigo-400">
                @if(old('group_form_mode') === 'edit')
                    @error('name')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                @endif
            </div>
            <button type="submit" class="w-full bg-indigo-600 text-white py-3 rounded-lg font-medium hover:bg-indigo-700 transition">{{ __('Save Changes') }}</button>
            <button type="button" onclick="closeEditGroupModal()" class="w-full text-gray-500 py-2">{{ __('Cancel') }}</button>
        </form>
    </div>
</div>

<!-- add playlist modal -->
<div id="addPlaylistModal"
     class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">

    <div class="bg-white rounded-2xl p-6 w-full max-w-md relative shadow-lg">

            <!-- Header -->
            <div class="flex items-center justify-between mb-6">

                <h3 class="text-xl font-bold">{{ __('Add Playlist') }}</h3>

                <!-- Close Button -->
                <button type="button"
                        onclick="closeAddPlaylistModal()"
                        class="text-gray-400 hover:text-red-500 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>

            </div>
        <form action="{{ route('playlists.store', $subject) }}" method="POST" class="space-y-4">
            @csrf

            <input type="text" name="name" placeholder="{{ __('Playlist Title') }}" required
                   class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-100">

            <input type="text" name="description" placeholder="{{ __('Playlist Description') }}"
                   class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-100">

            <div style="display: flex; align-items: center; gap: 0.75rem; width: 100%; justify-content: flex-start;">
                <input type="checkbox" name="requires_payment" id="add_requires_payment" value="1" style="width: 1.25rem; height: 1.25rem; flex-shrink: 0; margin: 0; cursor: pointer;">
                <label for="add_requires_payment" class="text-sm text-gray-600" style="margin: 0; cursor: pointer; text-align: start;">{{ __('Require playlist payment') }}</label>
            </div>

            <div id="add_playlist_price_wrap" class="hidden space-y-1">
                <label for="add_playlist_price" class="text-sm text-gray-500">{{ __('Default Course Price') }}</label>
                <input type="number" name="price" id="add_playlist_price" min="0" max="1000000" step="0.01" value="0"
                       class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-100"
                       placeholder="{{ __('Default price in EGP') }}">
            </div>

            <!-- Access Scope -->
            <select name="access_scope" id="accessScope"
                    class="w-full px-3 py-2 border rounded-lg">
                <option value="all">{{ __('All Students') }}</option>
                <option value="groups">{{ __('Specific Groups') }}</option>
                <option value="students">{{ __('Specific Students') }}</option>
            </select>

            <!-- Groups -->
            <div id="groupsField" class="hidden space-y-1">
                <label class="text-sm text-gray-500">{{ __('Select Groups') }}</label>
                <select name="groups[]" multiple
                        class="w-full px-3 py-2 border rounded-lg h-28">
                    @foreach($subject->groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Students -->
            <div id="studentsField" class="hidden space-y-1">
                <label class="text-sm text-gray-500">{{ __('Select Students') }}</label>
                <select name="students[]" multiple
                        class="w-full px-3 py-2 border rounded-lg h-28">
                    @foreach($subject->students as $student)
                        <option value="{{ $student->id }}">{{ $student->pivot->student_name ?: $student->full_name }}</option>
                    @endforeach
                </select>
            </div>


            <button type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg transition">
                {{ __('Add Playlist') }}
            </button>

        </form>
    </div>
</div>

<!-- edit playlist model -->
<div id="editPlaylistModal"
     class="fixed inset-0 bg-black/50 hidden z-50 flex items-center justify-center p-4">

    <div class="bg-white rounded-2xl p-6 w-full max-w-md relative shadow-lg">

        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-bold">{{ __('Edit Playlist') }}</h3>

            <button type="button"
                    onclick="closeEditPlaylistModal()"
                    class="text-gray-400 hover:text-red-500">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="editPlaylistForm" method="POST" class="space-y-4">
            @csrf
            @method('PATCH')

            <input type="text" name="name" id="edit_name"
                   placeholder="{{ __('Playlist Title') }}" required maxlength="255"
                   class="w-full px-3 py-2 border rounded-lg">

            <input type="text" name="description" id="edit_description"
                   placeholder="{{ __('Playlist Description') }}" maxlength="2000"
                   class="w-full px-3 py-2 border rounded-lg">

            <div style="display: flex; align-items: center; gap: 0.75rem; width: 100%; justify-content: flex-start;">
                <input type="checkbox" name="requires_payment" id="edit_requires_payment" value="1" style="width: 1.25rem; height: 1.25rem; flex-shrink: 0; margin: 0; cursor: pointer;">
                <label for="edit_requires_payment" class="text-sm text-gray-600" style="margin: 0; cursor: pointer; text-align: start;">{{ __('Require playlist payment') }}</label>
            </div>

            <div id="edit_playlist_price_wrap" class="hidden space-y-1">
                <label for="edit_price" class="text-sm text-gray-500">{{ __('Default Course Price') }}</label>
                <input type="number" name="price" id="edit_price" min="0" max="1000000" step="0.01"
                       class="w-full px-3 py-2 border rounded-lg"
                       placeholder="{{ __('Default price in EGP') }}">
            </div>

            <!-- Scope -->
            <select name="access_scope" id="edit_scope"
                    class="w-full px-3 py-2 border rounded-lg">
                <option value="all">{{ __('All Students') }}</option>
                <option value="groups">{{ __('Specific Groups') }}</option>
                <option value="students">{{ __('Specific Students') }}</option>
            </select>

            <!-- Groups -->
            <div id="edit_groups_wrap" class="hidden space-y-1">
                <label class="text-sm text-gray-500">{{ __('Select Groups') }}</label>
                <select name="groups[]" id="edit_groups"
                        multiple
                        class="w-full px-3 py-2 border rounded-lg h-24">
                    @foreach($subject->groups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Students -->
            <div id="edit_students_wrap" class="hidden space-y-1">
                <label class="text-sm text-gray-500">{{ __('Select Students') }}</label>
                <select name="students[]" id="edit_students"
                        multiple
                        class="w-full px-3 py-2 border rounded-lg h-24">
                    @foreach($subject->students as $student)
                        <option value="{{ $student->id }}">{{ $student->pivot->student_name ?: $student->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit"
                    class="w-full bg-blue-600 text-white py-3 rounded-lg">
                {{ __('Save Changes') }}
            </button>

        </form>
    </div>
</div>


<!-- Scripts -->
<script>
    const playlistEditDataUrlTemplate = @json(url('/playlists/__PLAYLIST_ID__/edit-data'));
    const playlistUpdateUrlTemplate = @json(url('/playlists/__PLAYLIST_ID__'));

    const subjectTabStorageKey = @json('active_subject_tab_' . $subject->id);

    function switchTab(id) {
        const panel = document.getElementById(id);
        const btn = document.querySelector(`[data-tab="${id}"]`);
        if (!panel || !btn) {
            id = 'sessions';
        }
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('border-blue-600', 'text-blue-600'));

        document.getElementById(id)?.classList.remove('hidden');
        document.querySelector(`[data-tab="${id}"]`)?.classList.add('border-blue-600', 'text-blue-600');
        sessionStorage.setItem(subjectTabStorageKey, id);
    }

    window.addEventListener('DOMContentLoaded', () => {
        switchTab(sessionStorage.getItem(subjectTabStorageKey) || 'sessions');
        lucide.createIcons();
    });

    function deleteSubject() {
        if (confirm(@json(__('Are you sure you want to delete this subject? This will delete all its sessions, materials, and quizzes.')))) {
            document.getElementById('delete-subject-form').submit();
        }
    }

    function openAddStudentModal() { document.getElementById('addStudentModal').classList.remove('hidden'); }
    function closeAddStudentModal() { document.getElementById('addStudentModal').classList.add('hidden'); }

    function openEditModal() { document.getElementById('editSubjectModal').classList.remove('hidden'); }
    function closeEditModal() { document.getElementById('editSubjectModal').classList.add('hidden'); }

    // playlist video modal
    function openAddVideoToPlaylistModal(id) { 
        document.getElementById('modal_playlist_id').value = id;
        document.getElementById('addVideoModal').classList.remove('hidden'); 
    }
    function closeAddVideoModal() { document.getElementById('addVideoModal').classList.add('hidden'); }


    // playlist modal
    function openAddPlaylistModal() {
        document.getElementById('addPlaylistModal').classList.remove('hidden');
    }

        function closeAddPlaylistModal() {
            document.getElementById('addPlaylistModal').classList.add('hidden');
        }

        function updateAddPlaylistPaymentFields() {
            const requiresPayment = document.getElementById('add_requires_payment')?.checked;

            document.getElementById('add_playlist_price_wrap')?.classList.toggle('hidden', !requiresPayment);
        }

    // close all modals on ESC
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAddPlaylistModal();
            closeEditPlaylistModal();
            closeAddStudentModal();
            closeAddVideoModal();
            closeEditModal();
            closeAddGroupModal();
            closeEditGroupModal();
        }
    });

    // close all modals on background click
    [
        ['addPlaylistModal', closeAddPlaylistModal],
        ['editPlaylistModal', closeEditPlaylistModal],
        ['addStudentModal', closeAddStudentModal],
        ['addVideoModal', closeAddVideoModal],
        ['editSubjectModal', closeEditModal],
        ['addGroupModal', closeAddGroupModal],
        ['editGroupModal', closeEditGroupModal],
    ].forEach(([modalId, closer]) => {
        document.getElementById(modalId)?.addEventListener('click', function (e) {
            if (e.target === this) {
                closer();
            }
        });
    });


    // edit playlist model
    function openEditPlaylistModal(id) {
        const playlistId = encodeURIComponent(id);

        fetch(playlistEditDataUrlTemplate.replace('__PLAYLIST_ID__', playlistId), {
            headers: {
                'Accept': 'application/json',
            },
        })
            .then(res => {
                if (!res.ok) {
                    throw new Error(@json(app()->getLocale() === 'ar' ? 'تعذر تحميل بيانات قائمة التشغيل.' : 'Unable to load playlist data.'));
                }

                return res.json();
            })
            .then(data => {

                document.getElementById('editPlaylistForm').action = playlistUpdateUrlTemplate.replace('__PLAYLIST_ID__', playlistId);

                document.getElementById('edit_name').value = data.name || '';
                document.getElementById('edit_description').value = data.description || '';
                document.getElementById('edit_requires_payment').checked = Boolean(data.requires_payment);
                document.getElementById('edit_price').value = data.price ?? 0;
                document.getElementById('edit_scope').value = data.access_scope;

                // groups + students (optional)
                setSelectedOptions('edit_groups', data.groups || []);
                setSelectedOptions('edit_students', data.students || []);
                updateEditPlaylistScopeFields();
                updateEditPlaylistPaymentFields();

                document.getElementById('editPlaylistModal').classList.remove('hidden');
            })
            .catch(error => alert(error.message));
    }

        function closeEditPlaylistModal() {
            document.getElementById('editPlaylistModal').classList.add('hidden');
        }

        function setSelectedOptions(selectId, values) {
            const select = document.getElementById(selectId);
            [...select.options].forEach(opt => {
                opt.selected = values.includes(parseInt(opt.value));
            });
        }

        function updateEditPlaylistScopeFields() {
            const scope = document.getElementById('edit_scope').value;

            document.getElementById('edit_groups_wrap').classList.toggle('hidden', scope !== 'groups');
            document.getElementById('edit_students_wrap').classList.toggle('hidden', scope !== 'students');
        }

        function updateEditPlaylistPaymentFields() {
            const requiresPayment = document.getElementById('edit_requires_payment')?.checked;

            document.getElementById('edit_playlist_price_wrap')?.classList.toggle('hidden', !requiresPayment);
        }


    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => alert(@json(app()->getLocale() === 'ar' ? 'تم نسخ الرابط!' : 'Link copied!')));
    }

    function openAddGroupModal() { document.getElementById('addGroupModal').classList.remove('hidden'); }
    function closeAddGroupModal() { document.getElementById('addGroupModal').classList.add('hidden'); }
    function openEditGroupModal(button) {
        const form = document.getElementById('editGroupForm');
        const nameInput = document.getElementById('editGroupNameInput');
        const idInput = document.getElementById('editGroupIdInput');
        if (!form || !nameInput) return;
        const updateUrl = button.dataset.updateUrl || '';
        form.action = updateUrl;
        if (idInput) idInput.value = button.dataset.groupId || '';
        nameInput.value = button.dataset.groupName || '';
        document.getElementById('editGroupModal').classList.remove('hidden');
        nameInput.focus();
    }
    function closeEditGroupModal() { document.getElementById('editGroupModal').classList.add('hidden'); }

    @if($errors->has('name') && old('group_form_mode') === 'create')
        document.addEventListener('DOMContentLoaded', () => openAddGroupModal());
    @elseif($errors->has('name') && old('group_form_mode') === 'edit' && $oldEditGroup)
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('editGroupModal')?.classList.remove('hidden');
        });
    @endif


    function applyStudentFilters() {
    const query = (document.getElementById('studentsSearch')?.value || '').trim().toLowerCase();
    const payment = document.getElementById('studentsPaymentFilter')?.value || 'all';
    const group = document.getElementById('studentsGroupFilter')?.value || 'all';

    document.querySelectorAll('.student-card').forEach(card => {
        const searchText = (card.dataset.search || '').toLowerCase();

        const matchesSearch = !query || searchText.includes(query);
        const matchesPayment = payment === 'all' || card.dataset.paymentStatus === payment;
        const matchesGroup = group === 'all' || card.dataset.groupId == group;

        card.style.display = (matchesSearch && matchesPayment && matchesGroup) ? 'flex' : 'none';
    });
}

const analyticsVideoViewStats = @json($videoViewStats);
const analyticsMaterialViewStats = @json($childMaterialViewStats);
const analyticsStudents = @json($analyticsStudents);
const analyticsMaterials = @json($analyticsMaterials);
const playlistEligibleStudents = @json($playlistEligibleStudents);
const playlistMaterialCounts = @json($playlistMaterialCounts);
const playlistLabels = @json($subject->playlists->pluck('name', 'id'));

const analyticsTranslations = {
    allStudents: @json(__('All students')),
    allVideos: @json(app()->getLocale() === 'ar' ? 'كل الفيديوهات' : __('All Videos')),
    noPlaylist: @json(app()->getLocale() === 'ar' ? 'بدون قائمة تشغيل' : __('No playlist')),
    noData: @json(app()->getLocale() === 'ar' ? 'لا توجد بيانات' : __('No data')),
    noStudentsFound: @json(app()->getLocale() === 'ar' ? 'لا يوجد طلاب مطابقون للفلتر' : __('No students found')),
    videosLabel: @json(app()->getLocale() === 'ar' ? 'فيديو' : __('Videos')),
    noViews: @json(__('No views')),
    completedAll: @json(__('Completed all videos')),
    partialProgress: @json(__('Partial progress')),
    watchedAnyVideos: @json(__('Watched any videos')),
    watchedPlaylist: @json(__('Watched selected playlist')),
    watchedVideo: @json(__('Watched selected video')),
};

function getStudentById(id) {
    return analyticsStudents.find(student => student.id === id) || null;
}

function getPlaylistName(id) {
    return playlistLabels[id] || analyticsTranslations.noPlaylist;
}

function getPlaylistMaterialCount(id) {
    return playlistMaterialCounts[id] ?? 0;
}

function buildAnalyticsTableRows() {
    const playlistFilter = document.getElementById('analyticsPlaylistFilter')?.value || '';
    const materialFilter = document.getElementById('analyticsMaterialFilter')?.value || '';
    const watchFilter = document.getElementById('analyticsWatchFilter')?.value || 'all';

    let rows = [];

    if (watchFilter === 'not_watched_any') {
        const watchedStudentIds = new Set(analyticsVideoViewStats.map(stat => stat.student_id));
        rows = analyticsStudents
            .filter(student => !watchedStudentIds.has(student.id))
            .map(student => ({
                student,
                playlist_name: analyticsTranslations.noPlaylist,
                playlist_id: '',
                touched_materials: 0,
                total_videos: 0,
                progress_label: analyticsTranslations.noViews,
                last_viewed_at: null,
            }));
    } else if (watchFilter === 'watched_any') {
        const watchedStudentIds = new Set(analyticsVideoViewStats.map(stat => stat.student_id));
        rows = analyticsStudents
            .filter(student => watchedStudentIds.has(student.id))
            .map(student => ({
                student,
                playlist_name: analyticsTranslations.noPlaylist,
                playlist_id: '',
                touched_materials: 0,
                total_videos: 0,
                progress_label: analyticsTranslations.watchedAnyVideos,
                last_viewed_at: null,
            }));
    } else if (watchFilter === 'watched_playlist') {
        if (playlistFilter) {
            const totalVideos = getPlaylistMaterialCount(playlistFilter);
            rows = analyticsVideoViewStats
                .filter(stat => String(stat.playlist_id) === playlistFilter && stat.touched_materials > 0)
                .map(stat => ({
                    student: {
                        id: stat.student_id,
                        full_name: stat.student_name,
                        group_name: stat.group_name,
                    },
                    playlist_name: getPlaylistName(playlistFilter),
                    playlist_id: playlistFilter,
                    touched_materials: stat.touched_materials,
                    total_videos: totalVideos,
                    progress_label: totalVideos > 0 && stat.touched_materials >= totalVideos
                        ? analyticsTranslations.completedAll
                        : analyticsTranslations.partialProgress,
                    last_viewed_at: stat.last_viewed_at,
                }));
        }
    } else if (watchFilter === 'not_watched_playlist') {
        if (playlistFilter) {
            const eligibleIds = new Set(playlistEligibleStudents[playlistFilter] || []);
            const watchedIds = new Set(
                analyticsVideoViewStats
                    .filter(stat => String(stat.playlist_id) === playlistFilter)
                    .map(stat => stat.student_id)
            );

            rows = Array.from(eligibleIds)
                .filter(studentId => !watchedIds.has(studentId))
                .map(studentId => {
                    const student = getStudentById(studentId);
                    return {
                        student,
                        playlist_name: getPlaylistName(playlistFilter),
                        playlist_id: playlistFilter,
                        touched_materials: 0,
                        total_videos: getPlaylistMaterialCount(playlistFilter),
                        progress_label: analyticsTranslations.noViews,
                        last_viewed_at: null,
                    };
                });
        }
    } else if (watchFilter === 'not_watched_video') {
        if (materialFilter) {
            const material = analyticsMaterials.find(item => String(item.id) === materialFilter);
            if (material) {
                const eligibleIds = new Set(playlistEligibleStudents[material.playlist_id] || []);
                const materialViewers = new Set(
                    analyticsMaterialViewStats
                        .filter(stat => String(stat.material_id) === materialFilter)
                        .map(stat => stat.student_id)
                );

                rows = Array.from(eligibleIds)
                    .filter(studentId => !materialViewers.has(studentId))
                    .map(studentId => {
                        const student = getStudentById(studentId);
                        return {
                            student,
                            playlist_name: material.playlist_name,
                            playlist_id: material.playlist_id,
                            touched_materials: 0,
                            total_videos: 1,
                            progress_label: analyticsTranslations.noViews,
                            last_viewed_at: null,
                        };
                    });
            }
        }
    } else if (watchFilter === 'watched_video') {
        if (materialFilter) {
            const material = analyticsMaterials.find(item => String(item.id) === materialFilter);
            if (material) {
                const materialViewers = new Set(
                    analyticsMaterialViewStats
                        .filter(stat => String(stat.material_id) === materialFilter)
                        .map(stat => stat.student_id)
                );

                rows = Array.from(materialViewers)
                    .map(studentId => {
                        const student = getStudentById(studentId);
                        return {
                            student,
                            playlist_name: material.playlist_name,
                            playlist_id: material.playlist_id,
                            touched_materials: 1,
                            total_videos: 1,
                            progress_label: analyticsTranslations.watchedVideo,
                            last_viewed_at: analyticsMaterialViewStats.find(stat => String(stat.material_id) === materialFilter && stat.student_id === studentId)?.last_viewed_at || null,
                        };
                    });
            }
        }
    } else {
        if (materialFilter) {
            rows = analyticsMaterialViewStats
                .filter(stat => String(stat.material_id) === materialFilter)
                .map(stat => {
                    const student = getStudentById(stat.student_id);
                    const material = analyticsMaterials.find(item => String(item.id) === materialFilter);
                    return {
                        student,
                        playlist_name: material?.playlist_name || analyticsTranslations.noPlaylist,
                        playlist_id: material?.playlist_id || '',
                        touched_materials: 1,
                        total_videos: 1,
                        progress_label: analyticsTranslations.completedAll,
                        last_viewed_at: stat.last_viewed_at,
                    };
                });
        } else {
            rows = analyticsVideoViewStats
                .filter(stat => !playlistFilter || String(stat.playlist_id) === playlistFilter)
                .map(stat => ({
                    student: {
                        id: stat.student_id,
                        full_name: stat.student_name,
                        group_name: stat.group_name,
                    },
                    playlist_name: getPlaylistName(String(stat.playlist_id)),
                    playlist_id: String(stat.playlist_id),
                    touched_materials: stat.touched_materials,
                    total_videos: getPlaylistMaterialCount(String(stat.playlist_id)),
                    progress_label: stat.touched_materials === 0
                        ? analyticsTranslations.noViews
                        : stat.touched_materials >= getPlaylistMaterialCount(String(stat.playlist_id))
                            ? analyticsTranslations.completedAll
                            : analyticsTranslations.partialProgress,
                    last_viewed_at: stat.last_viewed_at,
                }));
        }
    }

    return rows;
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, function (char) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        }[char];
    });
}

function generateAnalyticsRowHtml(row) {
    const playlistName = escapeHtml(row.playlist_name);
    const studentName = escapeHtml(row.student?.full_name || analyticsTranslations.noData);
    const groupName = escapeHtml(row.student?.group_name || @json(__('No Group')));
    const progressLabel = escapeHtml(row.progress_label);
    const touched = Number(row.touched_materials) || 0;
    const totalVideos = Number(row.total_videos) || 0;
    const lastViewed = row.last_viewed_at
        ? escapeHtml(new Date(row.last_viewed_at).toLocaleString(@json(app()->getLocale() === 'ar' ? 'ar-EG' : 'en-US'), {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
        }))
        : escapeHtml(@json(__('N/A')));
    const badgeClass = row.progress_label === analyticsTranslations.completedAll
        ? 'bg-emerald-50 text-emerald-700'
        : (row.progress_label === analyticsTranslations.noViews ? 'bg-slate-100 text-slate-700' : 'bg-yellow-50 text-amber-700');

    return `
        <tr class="hover:bg-gray-50 transition" data-playlist-id="${escapeHtml(row.playlist_id)}">
            <td class="px-6 py-4">
                <p class="font-bold text-gray-800">${playlistName}</p>
                <p class="text-xs text-gray-500">${touched} / ${totalVideos} ${escapeHtml(analyticsTranslations.videosLabel)}</p>
            </td>
            <td class="px-6 py-4">
                <p class="font-bold text-blue-600">${studentName}</p>
                <p class="text-xs text-gray-500">${groupName}</p>
            </td>
            <td class="px-6 py-4 text-center">
                <span class="px-3 py-1 bg-blue-50 text-blue-700 rounded-full font-black text-xs">${touched} / ${totalVideos}</span>
            </td>
            <td class="px-6 py-4 text-center">
                <span class="px-3 py-1 rounded-full text-xs font-semibold ${badgeClass}">
                    ${progressLabel}
                </span>
            </td>
            <td class="px-6 py-4">
                <p class="text-sm text-gray-500">${lastViewed}</p>
            </td>
        </tr>
    `;
}

function renderAnalyticsTable() {
    const tableBody = document.getElementById('analyticsTableBody');
    if (!tableBody) return;

    const rows = buildAnalyticsTableRows();
    tableBody.innerHTML = rows.length
        ? rows.map(generateAnalyticsRowHtml).join('')
        : `<tr><td colspan="5" class="px-6 py-10 text-center text-gray-500">${escapeHtml(analyticsTranslations.noStudentsFound)}</td></tr>`;
}

function updateAnalyticsMaterialOptions() {
    const playlistFilter = document.getElementById('analyticsPlaylistFilter')?.value || '';
    const materialSelect = document.getElementById('analyticsMaterialFilter');
    if (!materialSelect) return;

    materialSelect.textContent = '';

    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = analyticsTranslations.allVideos;
    materialSelect.appendChild(defaultOption);

    const materialsToShow = playlistFilter
        ? analyticsMaterials.filter(material => String(material.playlist_id) === playlistFilter)
        : analyticsMaterials;

    const grouped = materialsToShow.reduce((map, material) => {
        const playlistName = material.playlist_name;
        if (!map[playlistName]) map[playlistName] = [];
        map[playlistName].push(material);
        return map;
    }, {});

    Object.keys(grouped).forEach(playlistName => {
        const optgroup = document.createElement('optgroup');
        optgroup.label = playlistName;
        grouped[playlistName].forEach(material => {
            const option = document.createElement('option');
            option.value = String(material.id);
            option.textContent = material.name;
            optgroup.appendChild(option);
        });
        materialSelect.appendChild(optgroup);
    });
}

function resetAnalyticsFilters() {
    document.getElementById('analyticsPlaylistFilter').value = '';
    document.getElementById('analyticsMaterialFilter').value = '';
    document.getElementById('analyticsWatchFilter').value = 'all';
    document.getElementById('analyticsSelectedPlaylistLabel').textContent = '';
    updateAnalyticsMaterialOptions();
    renderAnalyticsTable();
}

const showingAnalysisForLabel = @json(__('Showing analysis for'));

function openPlaylistAnalytics(playlistId) {
    const playlistFilter = document.getElementById('analyticsPlaylistFilter');
    const label = document.getElementById('analyticsSelectedPlaylistLabel');
    if (playlistFilter) {
        playlistFilter.value = String(playlistId);
        updateAnalyticsMaterialOptions();
        const selectedOption = playlistFilter.options[playlistFilter.selectedIndex];
        if (selectedOption && selectedOption.value && label) {
            label.textContent = `${showingAnalysisForLabel} ${selectedOption.textContent}`;
        }
    }
    renderAnalyticsTable();
    switchTab('analytics');
}

// Events (نضيف فقط الجديد بدون لمس القديم)
document.getElementById('studentsGroupFilter')
    ?.addEventListener('change', applyStudentFilters);

// existing events (سيبها زي ما هي)
document.getElementById('studentsSearch')
    ?.addEventListener('input', applyStudentFilters);

document.getElementById('studentsPaymentFilter')
    ?.addEventListener('change', applyStudentFilters);

// analytics filter events
document.getElementById('analyticsPlaylistFilter')
    ?.addEventListener('change', function () {
        const selected = this.value;
        const label = document.getElementById('analyticsSelectedPlaylistLabel');
        const selectedOption = this.options[this.selectedIndex];
        if (selected && label) {
            label.textContent = selectedOption ? `${showingAnalysisForLabel} ${selectedOption.textContent}` : '';
        } else if (label) {
            label.textContent = '';
        }
        updateAnalyticsMaterialOptions();
        renderAnalyticsTable();
    });

document.getElementById('analyticsMaterialFilter')
    ?.addEventListener('change', renderAnalyticsTable);

document.getElementById('analyticsWatchFilter')
    ?.addEventListener('change', renderAnalyticsTable);

renderAnalyticsTable();

    // Playlist access scope
    document.getElementById('accessScope')?.addEventListener('change', function () {
        let value = this.value;

        document.getElementById('groupsField').classList.add('hidden');
        document.getElementById('studentsField').classList.add('hidden');

        if (value === 'groups') {
            document.getElementById('groupsField').classList.remove('hidden');
        } else if (value === 'students') {
            document.getElementById('studentsField').classList.remove('hidden');
        }
    });

    document.getElementById('edit_scope')?.addEventListener('change', updateEditPlaylistScopeFields);
    document.getElementById('add_requires_payment')?.addEventListener('change', updateAddPlaylistPaymentFields);
    document.getElementById('edit_requires_payment')?.addEventListener('change', updateEditPlaylistPaymentFields);
    updateAddPlaylistPaymentFields();

</script>
@endsection

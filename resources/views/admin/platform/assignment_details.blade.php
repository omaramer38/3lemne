@extends('layouts.admin')

@section('content')
    <div class="space-y-6 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5 min-w-0">
                <a href="{{ route('admin.platform.assignments') }}"
                    class="p-3 rounded-2xl app-soft hover:text-indigo-600 transition-premium shrink-0"
                    style="background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary);"
                    title="{{ __('Back') }}" aria-label="{{ __('Back') }}">
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
                <div class="min-w-0">
                    <h1 class="app-title text-2xl sm:text-3xl font-black tracking-tight truncate">{{ $assignment->title }}</h1>
                    <p class="app-muted text-xs sm:text-sm font-medium mt-1">
                        <span>{{ __('By Teacher:') }} <strong class="app-title">{{ $assignment->teacher?->name ?? '—' }}</strong></span>
                        <span> · </span>
                        <span>{{ __('Subject:') }} <strong class="app-title">{{ $assignment->subject?->name ?? '—' }}</strong></span>
                        <span> · </span>
                        <span>{{ rtrim(rtrim(number_format((float) $assignment->total_points, 2, '.', ''), '0'), '.') }} {{ __('Points') }}</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Question + Model Answer + Structured Answer Key -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="premium-card p-5 space-y-3">
                <h2 class="app-title text-sm font-black">{{ __('Assignment Title') }} &amp; {{ __('Description') }}</h2>
                @if($assignment->description)
                    <p class="app-muted text-sm whitespace-pre-line leading-relaxed">{{ $assignment->description }}</p>
                @else
                    <p class="app-soft text-xs font-bold">—</p>
                @endif
                @if($assignment->instructions)
                    <div class="p-3 rounded-xl text-xs app-muted" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <strong class="app-title block mb-1">{{ __('Instructions') }}</strong>
                        <span class="whitespace-pre-line">{{ $assignment->instructions }}</span>
                    </div>
                @endif
                @if($assignment->answer_format_hint)
                    <div class="p-3 rounded-xl text-xs text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-500/10">
                        <strong class="block mb-0.5">{{ __('Format Hint') }}</strong>
                        <span>{{ $assignment->answer_format_hint }}</span>
                    </div>
                @endif
                @if($assignment->attachment_path)
                    <p class="text-xs app-soft font-mono" dir="ltr">{{ $assignment->attachment_path }}</p>
                @endif
            </div>

            <div class="premium-card p-5 space-y-3">
                <h2 class="app-title text-sm font-black">{{ __('Model Answer') }} &amp; {{ __('Structured Auto') }}</h2>
                @if($assignment->structured_answer_key)
                    <div class="p-3 rounded-xl" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <p class="app-soft text-[11px] font-bold mb-1">{{ __('Structured Auto') }}</p>
                        <pre class="app-title text-xs font-mono whitespace-pre-wrap" dir="auto">{{ $assignment->structured_answer_key }}</pre>
                    </div>
                @endif
                @if($assignment->model_answer)
                    <div class="p-3 rounded-xl" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <p class="app-soft text-[11px] font-bold mb-1">{{ __('Model Answer') }}</p>
                        <p class="app-muted text-xs whitespace-pre-line leading-relaxed">{{ $assignment->model_answer }}</p>
                    </div>
                @endif
                @if(!$assignment->structured_answer_key && !$assignment->model_answer)
                    <p class="app-soft text-xs font-bold">—</p>
                @endif
            </div>
        </div>

        <!-- Submissions Table -->
        <div class="premium-card overflow-hidden">
            <div class="px-6 py-4" style="border-bottom: 1px solid var(--border-primary);">
                <h2 class="app-title text-base font-black">{{ __('Student Participation Log') }}</h2>
            </div>
            <div class="overflow-x-auto w-full">
                <table class="min-w-[880px] w-full text-start text-sm border-collapse">
                    <thead style="background: var(--surface-muted); border-bottom: 1px solid var(--border-primary);">
                        <tr>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-start">{{ __('Student') }}</th>
                            <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-start">{{ __('Answer') }}</th>
                            <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Score') }}</th>
                            <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Status') }}</th>
                            <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-start">{{ __('Teacher Feedback') }}</th>
                            <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('File') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($submissions as $sub)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-premium">
                                <td class="px-6 py-4">
                                    <div class="app-title text-xs font-bold">{{ $sub->student?->full_name ?? __('Deleted Student') }}</div>
                                    <div class="app-soft text-[10px] font-mono" dir="ltr">{{ $sub->student?->phone ?? '—' }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    @if($sub->student_answers)
                                        <pre class="app-title text-xs font-mono whitespace-pre-wrap" dir="auto">{{ $sub->student_answers }}</pre>
                                    @else
                                        <span class="app-soft text-xs">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-center font-black app-title" dir="ltr">
                                    {{ $sub->score !== null ? number_format((float) $sub->score, 2) : '—' }}
                                    @if($sub->is_manually_graded)
                                        <span class="block text-[10px] font-bold text-amber-600 dark:text-amber-400">{{ __('Manual') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                                        {{ $sub->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-xs app-muted max-w-xs whitespace-pre-line">
                                    {{ $sub->teacher_feedback ?: '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    @if(!$sub->is_file_deleted && $sub->file_path)
                                        <a href="{{ route('admin.platform.assignments.submissions.file', [$assignment->id, $sub->id]) }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-500/10 no-underline">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>{{ __('View') }}</span>
                                        </a>
                                    @else
                                        <span class="app-soft text-xs">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="app-soft px-6 py-12 text-center text-sm font-bold">
                                    {{ __('No attempts found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($submissions->hasPages())
                <div class="px-6 py-4" style="border-top: 1px solid var(--border-primary);">
                    {{ $submissions->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

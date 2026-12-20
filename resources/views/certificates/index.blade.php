@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl space-y-6 px-4 py-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="app-title text-2xl font-black sm:text-3xl">{{ __('الشهادات والتكريمات') }}</h1>
            <p class="app-muted mt-1 text-sm">{{ __('ارفع تصميم شهادتك الخاص، حدد مكان اسم الطالب والدرجة، وأصدرها للطلاب مباشرة كـ PDF.') }}</p>
        </div>
    </div>

    @if(session('success'))
        <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
            <i data-lucide="check-circle-2" class="h-5 w-5 shrink-0 text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
            <i data-lucide="alert-circle" class="h-5 w-5 shrink-0 text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Upload new template --}}
    <div class="surface-elevated rounded-[1.5rem] p-5 sm:p-7">
        <h2 class="app-title text-lg font-black">{{ __('رفع تصميم شهادة جديد') }}</h2>
        <form action="{{ route('certificates.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <div>
                <label class="mb-1.5 block text-xs font-bold">{{ __('اسم الشهادة') }}</label>
                <input type="text" name="title" value="{{ old('title') }}" placeholder="مثال: شهادة تفوق الشهر الأول" required>
                @error('title') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold">{{ __('المادة (اختياري)') }}</label>
                <select name="subject_id">
                    <option value="">{{ __('كل موادي') }}</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected(old('subject_id') == $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold">{{ __('اتجاه الشهادة') }}</label>
                <select name="orientation">
                    <option value="landscape" @selected(old('orientation', 'landscape') === 'landscape')>{{ __('أفقي (Landscape)') }}</option>
                    <option value="portrait" @selected(old('orientation') === 'portrait')>{{ __('رأسي (Portrait)') }}</option>
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold">{{ __('صورة تصميم الشهادة (PNG/JPG)') }}</label>
                <input type="file" name="background" accept="image/jpeg,image/png,image/webp" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-900">
                @error('background') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-2xl bg-indigo-600 px-6 py-2.5 text-sm font-bold text-white shadow-md transition hover:bg-indigo-700">
                    <i data-lucide="upload" class="h-4 w-4"></i>
                    <span>{{ __('رفع التصميم وتحديد الأماكن') }}</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Templates Grid --}}
    <div class="space-y-4">
        <h2 class="app-title text-lg font-black">{{ __('قوالب الشهادات الخاصة بك') }}</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($templates as $template)
                <div class="surface-card overflow-hidden rounded-[1.5rem] flex flex-col">
                    <div class="relative aspect-[16/10] bg-slate-100 dark:bg-slate-900">
                        <img src="{{ route('certificates.background', $template) }}" alt="{{ $template->title }}" class="h-full w-full object-cover">
                    </div>
                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div>
                            <h3 class="app-title font-black text-base">{{ $template->title }}</h3>
                            <p class="app-muted text-xs mt-1">
                                {{ $template->subject?->name ?? __('كل المواد') }} · {{ $template->certificates_count }} {{ __('شهادة صادرة') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('certificates.edit', $template) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-indigo-700">
                                <i data-lucide="move" class="h-3.5 w-3.5"></i>
                                <span>{{ __('تعديل / إصدار') }}</span>
                            </a>
                            <form action="{{ route('certificates.destroy', $template) }}" method="POST" onsubmit="return confirm('{{ __('حذف قالب الشهادة؟') }}')">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300">
                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="surface-card col-span-full p-10 text-center">
                    <p class="app-muted text-sm">{{ __('لسه مرفعتش أي تصميم شهادة. ارفع أول تصميم من الفورم اللي فوق.') }}</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Recently Issued Certificates --}}
    <div class="surface-card overflow-hidden rounded-[1.5rem]">
        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
            <h2 class="app-title text-lg font-black">{{ __('آخر الشهادات الصادرة') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-[680px] w-full text-right text-sm">
                <thead>
                    <tr>
                        <th class="px-5 py-3 text-xs font-bold">{{ __('الطالب') }}</th>
                        <th class="px-5 py-3 text-xs font-bold">{{ __('الشهادة') }}</th>
                        <th class="px-5 py-3 text-xs font-bold">{{ __('المادة') }}</th>
                        <th class="px-5 py-3 text-xs font-bold">{{ __('الدرجة') }}</th>
                        <th class="px-5 py-3 text-xs font-bold">{{ __('التاريخ') }}</th>
                        <th class="px-5 py-3 text-xs font-bold text-center">{{ __('PDF') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($certificates as $cert)
                        <tr>
                            <td class="px-5 py-3.5 font-bold app-title">{{ $cert->student?->full_name }}</td>
                            <td class="px-5 py-3.5 app-muted">{{ $cert->title }}</td>
                            <td class="px-5 py-3.5 app-muted">{{ $cert->subject?->name ?? '—' }}</td>
                            <td class="px-5 py-3.5 font-bold text-indigo-600 dark:text-indigo-400">{{ $cert->score_text ?? '—' }}</td>
                            <td class="px-5 py-3.5 app-muted text-xs">{{ $cert->issued_at?->format('Y-m-d') }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <a href="{{ route('certificates.download', $cert) }}" class="inline-flex items-center gap-1 rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                                    <i data-lucide="download" class="h-3.5 w-3.5"></i>
                                    <span>PDF</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center app-muted text-sm">{{ __('لم يتم إصدار شهادات بعد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">
            {{ $certificates->links() }}
        </div>
    </div>
</div>
@endsection

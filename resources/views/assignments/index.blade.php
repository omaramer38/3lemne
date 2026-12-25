@extends('layouts.app')

@section('content')
    <div class="space-y-8 pb-32">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 mb-1">
                    <a href="{{ route('subjects.show', $subject) }}" class="hover:text-blue-600 transition">{{ $subject->name }}</a>
                    <span>/</span>
                    <span class="text-gray-700 font-semibold">{{ __('الواجبات والتكليفات') }}</span>
                </div>
                <h1 class="text-3xl font-extrabold text-gray-900">{{ __('واجبات المادة') }}</h1>
                <p class="text-gray-500 mt-1">{{ __('إدارة تكليفات الطلاب وتحديد مواعيد التسليم والتصحيح الذكي التلقائي.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @include('assignments._guide_modal')
                <a href="{{ route('subjects.show', $subject) }}" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-medium transition flex items-center gap-2">
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    <span>{{ __('العودة للمادة') }}</span>
                </a>
                <a href="{{ route('assignments.create', $subject) }}" style="background-color:#4f46e5;color:#ffffff;" class="px-5 py-2.5 rounded-xl font-bold transition shadow-sm flex items-center gap-2 hover:opacity-95">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    <span>{{ __('إنشاء واجب جديد') }}</span>
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center gap-3">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                <p class="font-medium text-sm">{{ session('success') }}</p>
            </div>
        @endif

        <!-- Assignments List -->
        @if ($assignments->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($assignments as $assignment)
                    @php
                        $isOpen = $assignment->isOpen();
                        $isClosed = $assignment->isClosed();
                    @endphp
                    <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <h3 class="text-lg font-bold text-gray-900 line-clamp-1">{{ $assignment->title }}</h3>
                                @if ($isOpen)
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                        {{ __('متاح للتسليم') }}
                                    </span>
                                @elseif($isClosed)
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-gray-100 text-gray-600 border border-gray-200 shrink-0">
                                        {{ __('مغلق') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200 shrink-0">
                                        {{ __('قادم قريباً') }}
                                    </span>
                                @endif
                            </div>

                            <p class="text-sm text-gray-500 line-clamp-2 mb-4">{{ $assignment->description ?: __('لا يوجد وصف مضاف.') }}</p>

                            <div class="space-y-2 text-xs text-gray-600 border-t border-b border-gray-100 py-3 mb-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400">{{ __('تاريخ البدء:') }}</span>
                                    <span class="font-medium">{{ $assignment->start_time->format('Y-m-d h:i A') }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400">{{ __('آخر موعد للتسليم:') }}</span>
                                    <span class="font-bold text-red-600">{{ $assignment->due_time->format('Y-m-d h:i A') }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400">{{ __('الدرجة العظمى:') }}</span>
                                    <span class="font-black text-gray-900">{{ number_format($assignment->total_points, 1) }} {{ __('درجة') }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400">{{ __('التسليمات المصححة:') }}</span>
                                    <span class="font-bold text-indigo-600" dir="ltr">{{ $assignment->graded_submissions }} / {{ $assignment->total_submissions }}</span>
                                </div>
                                @if ($assignment->avg_score !== null)
                                    <div class="flex items-center justify-between">
                                        <span class="text-gray-400">{{ __('متوسط الدرجات:') }}</span>
                                        <span class="font-bold text-emerald-700" dir="ltr">{{ number_format((float) $assignment->avg_score, 1) }} / {{ number_format($assignment->total_points, 1) }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-2">
                            <a href="{{ route('assignments.show', [$subject, $assignment]) }}" style="background-color:#4f46e5;color:#ffffff;" class="flex-1 py-2 px-3 text-center font-bold rounded-xl text-sm transition hover:opacity-95">
                                {{ __('عرض التسليمات والدرجات') }}
                            </a>
                            <a href="{{ route('assignments.edit', [$subject, $assignment]) }}" class="p-2 text-gray-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="{{ __('تعديل') }}">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </a>
                            <form action="{{ route('assignments.destroy', [$subject, $assignment]) }}" method="POST" onsubmit="return confirm('{{ __('هل أنت متأكد من حذف هذا الواجب نهائياً؟') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="{{ __('حذف') }}">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $assignments->links() }}
            </div>
        @else
            <div class="bg-white border border-gray-200 rounded-2xl p-12 text-center max-w-lg mx-auto">
                <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="file-text" class="w-8 h-8"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-2">{{ __('لا توجد واجبات حالياً') }}</h3>
                <p class="text-gray-500 text-sm mb-6">{{ __('يمكنك إنشاء أول واجب للطلاب وتحديد وقت البداية والنهاية والتصحيح التلقائي بالذكاء الاصطناعي.') }}</p>
                <a href="{{ route('assignments.create', $subject) }}" style="background-color:#4f46e5;color:#ffffff;" class="inline-flex items-center gap-2 px-6 py-3 font-bold rounded-xl transition shadow-sm hover:opacity-95">
                    <i data-lucide="plus" class="w-5 h-5"></i>
                    <span>{{ __('إنشاء واجب جديد') }}</span>
                </a>
            </div>
        @endif
    </div>
@endsection

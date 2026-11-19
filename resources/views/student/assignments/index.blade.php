@extends('layouts.app')

@section('content')
    <div class="space-y-8 pb-32">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 mb-1">
                    <a href="{{ route('student.subjects.show', $subject) }}" class="hover:text-blue-600 transition">{{ $subject->name }}</a>
                    <span>/</span>
                    <span class="text-gray-700 font-semibold">{{ __('الواجبات والتكليفات') }}</span>
                </div>
                <h1 class="text-3xl font-extrabold text-gray-900">{{ __('واجباتي في مادة ') }}{{ $subject->name }}</h1>
                <p class="text-gray-500 mt-1">{{ __('ارفع حلولك في الموعد المحدد لتحصل على التصحيح التلقائي الفوري بالذكاء الاصطناعي.') }}</p>
            </div>
            <a href="{{ route('student.subjects.show', $subject) }}" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-medium transition inline-flex items-center gap-2 self-start">
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                <span>{{ __('العودة للمادة') }}</span>
            </a>
        </div>

        @if (session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center gap-3">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                <p class="font-medium text-sm">{{ session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                <p class="font-medium text-sm">{{ session('error') }}</p>
            </div>
        @endif

        <!-- Assignments Grid -->
        @if ($assignments->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($assignments as $assignment)
                    @php
                        $sub = $assignment->submissions->first();
                        $isOpen = $assignment->isOpen();
                        $isClosed = $assignment->isClosed();
                        $isLockedByPayment = $assignment->requires_monthly_payment && !($paidThisMonth ?? false);
                    @endphp
                    <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <!-- Header & Status Badge -->
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <h3 class="text-lg font-bold text-gray-900 line-clamp-1">{{ $assignment->title }}</h3>
                                @if ($sub)
                                    @if ($sub->status === 'graded')
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                            {{ __('تم التصحيح') }}
                                        </span>
                                    @elseif ($sub->status === 'missed')
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-red-50 text-red-700 border border-red-200 shrink-0">
                                            {{ __('فات الموعد (0)') }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-blue-50 text-blue-700 border border-blue-200 shrink-0">
                                            {{ __('تم التسليم') }}
                                        </span>
                                    @endif
                                @else
                                    @if ($isLockedByPayment)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-50 text-amber-800 border border-amber-200 shrink-0 flex items-center gap-1">
                                            <i data-lucide="lock" class="w-3 h-3 text-amber-600"></i>
                                            {{ __('يلزم سداد الشهر') }}
                                        </span>
                                    @elseif ($isOpen)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                            {{ __('متاح للتسليم') }}
                                        </span>
                                    @elseif ($isClosed)
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-red-50 text-red-700 border border-red-200 shrink-0">
                                            {{ __('مغلق') }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200 shrink-0">
                                            {{ __('قادم قريباً') }}
                                        </span>
                                    @endif
                                @endif
                            </div>

                            <p class="text-sm text-gray-500 line-clamp-2 mb-4">{{ $assignment->description ?: __('انقر لمشاهدة تفاصيل الواجب ورفع الحل.') }}</p>

                            <!-- Deadline & Score Details -->
                            <div class="space-y-2 text-xs border-t border-b border-gray-100 py-3 mb-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400">{{ __('آخر موعد للتسليم:') }}</span>
                                    <span class="font-bold {{ $isClosed ? 'text-gray-500' : 'text-red-600' }}">
                                        {{ $assignment->due_time->format('Y-m-d h:i A') }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-400">{{ __('الدرجة العظمى:') }}</span>
                                    <span class="font-bold text-gray-800">{{ number_format($assignment->total_points, 1) }} {{ __('درجة') }}</span>
                                </div>
                                @if ($sub && $sub->score !== null)
                                    <div class="flex items-center justify-between pt-1 border-t border-gray-50">
                                        <span class="text-gray-600 font-bold">{{ __('درجتك المحققة:') }}</span>
                                        <span class="font-black text-sm {{ $sub->score >= ($assignment->total_points * 0.5) ? 'text-emerald-600' : 'text-red-600' }}">
                                            {{ number_format($sub->score, 1) }} / {{ number_format($assignment->total_points, 1) }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Action Button -->
                        <div>
                            @if ($sub)
                                <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}" class="block w-full py-2.5 px-4 text-center bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold rounded-xl text-sm transition border border-gray-200">
                                    {{ __('عرض تفاصيل الواجب والتصحيح') }}
                                </a>
                            @elseif ($isLockedByPayment)
                                <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}" class="block w-full py-2.5 px-4 text-center bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold rounded-xl text-sm transition border border-amber-200 flex items-center justify-center gap-1.5">
                                    <i data-lucide="lock" class="w-4 h-4 text-amber-600"></i>
                                    <span>{{ __('يلزم سداد اشتراك الشهر للتسليم') }}</span>
                                </a>
                            @elseif ($isOpen)
                                <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}" class="block w-full py-2.5 px-4 text-center bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-sm transition shadow-sm">
                                    {{ __('رفع حل الواجب الآن') }}
                                </a>
                            @else
                                <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}" class="block w-full py-2.5 px-4 text-center bg-gray-100 text-gray-400 font-medium rounded-xl text-sm cursor-not-allowed">
                                    {{ $isClosed ? __('انتهى موعد التسليم') : __('لم يبدأ بعد') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white border border-gray-200 rounded-2xl p-12 text-center max-w-lg mx-auto">
                <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="check-circle" class="w-8 h-8"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-2">{{ __('لا توجد واجبات مطلوبة حالياً') }}</h3>
                <p class="text-gray-500 text-sm">{{ __('عندما يقوم معلم المادة بإضافة واجبات أو تكليفات جديدة ستظهر هنا مباشرة.') }}</p>
            </div>
        @endif
    </div>
@endsection

@extends('layouts.admin')

@section('content')

    <div class="space-y-10">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 tracking-tight">
                {{ $plan->exists ? __('تعديل الباقة') : __('إضافة باقة جديدة') }}
            </h1>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6">
            <form method="POST" action="{{ $plan->exists ? route('admin.plans.update', $plan) : route('admin.plans.store') }}">
                @csrf
                @if ($plan->exists)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div>
                        <label for="name" class="mb-2 block text-sm font-medium text-gray-700">{{ __('اسم الباقة') }}</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $plan->name) }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="status" class="mb-2 block text-sm font-medium text-gray-700">{{ __('الحالة') }}</label>
                        <select name="status" id="status"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @foreach (['active' => __('نشطة'), 'inactive' => __('موقوفة')] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $plan->status ?: 'active') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="description" class="mb-2 block text-sm font-medium text-gray-700">{{ __('وصف الباقة') }}</label>
                        <textarea name="description" id="description" rows="4"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description', $plan->description) }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="max_students" class="mb-2 block text-sm font-medium text-gray-700">{{ __('أقصى عدد طلاب') }}</label>
                        <input type="number" name="max_students" id="max_students" min="0"
                            value="{{ old('max_students', $plan->max_students ?? 0) }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        @error('max_students')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="storage_limit_gb" class="mb-2 block text-sm font-medium text-gray-700">{{ __('مساحة الملازم والملفات (GB)') }}</label>
                        <input type="number" name="storage_limit_gb" id="storage_limit_gb" min="0.1" step="0.1"
                            value="{{ old('storage_limit_gb', $plan->storage_limit_gb ?? ($plan->storage_limit_mb ? round($plan->storage_limit_mb / 1024, 2) : 1)) }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        @error('storage_limit_gb')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="price" class="mb-2 block text-sm font-medium text-gray-700">{{ __('السعر الأساسي (جنيه)') }}</label>
                        <input type="number" name="price" id="price" min="0"
                            value="{{ old('price', $plan->price ?? 0) }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        @error('price')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="discount_percentage" class="mb-2 block text-sm font-medium text-gray-700">{{ __('نسبة الخصم %') }}</label>
                        <input type="number" name="discount_percentage" id="discount_percentage" min="0" max="100" step="0.01"
                            value="{{ old('discount_percentage', $plan->discount_percentage ?? 0) }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @error('discount_percentage')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="duration_days" class="mb-2 block text-sm font-medium text-gray-700">{{ __('مدة الباقة (بالأيام)') }}</label>
                        <input type="number" name="duration_days" id="duration_days" min="1"
                            value="{{ old('duration_days', $plan->duration_days ?? 30) }}"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        @error('duration_days')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2 rounded-2xl border border-indigo-200 bg-indigo-50/50 p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-bold text-indigo-900">{{ __('استضافة الفيديو المحمي والمشفّر (Bunny Stream)') }}</h3>
                                <p class="text-xs text-indigo-700/80 mt-0.5">{{ __('لو مقفولة: المدرس يستخدم يوتيوب فقط (0 تكلفة). لو مفعّلة: يقدر يرفع على يوتيوب + فيديو محمي ومشفّر على Bunny بكوتا محددة.') }}</p>
                            </div>
                            <label class="inline-flex items-center gap-2 cursor-pointer shrink-0">
                                <input type="checkbox" name="has_protected_video" value="1"
                                    class="h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    @checked(old('has_protected_video', $plan->has_protected_video ?? false))>
                                <span class="text-sm font-bold text-indigo-900">{{ __('تفعيل') }}</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label for="video_storage_gb" class="mb-1 block text-xs font-bold text-gray-800">{{ __('كوتا تخزين الفيديوهات (GB)') }}</label>
                                <input type="number" name="video_storage_gb" id="video_storage_gb" min="0" step="0.5"
                                    value="{{ old('video_storage_gb', $plan->video_storage_gb ?? 0) }}"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <p class="mt-1 text-[11px] text-gray-500">{{ __('حجم الفيديوهات اللي المدرس يرفعها. تكلفة 20 GB ≈ 10 جنيه/شهر.') }}</p>
                                @error('video_storage_gb') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="video_bandwidth_gb" class="mb-1 block text-xs font-bold text-gray-800">{{ __('كوتا المشاهدة الشهرية (GB)') }}</label>
                                <input type="number" name="video_bandwidth_gb" id="video_bandwidth_gb" min="0" step="1"
                                    value="{{ old('video_bandwidth_gb', $plan->video_bandwidth_gb ?? 0) }}"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <p class="mt-1 text-[11px] text-rose-600 font-medium">{{ __('مهم: متسيبهاش 0! كل 1 GB مشاهدة ≈ 3 جنيه. (200 GB تكلفك ~600 ج كحد أقصى).') }}</p>
                                @error('video_bandwidth_gb') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="max_video_views_per_student" class="mb-1 block text-xs font-bold text-gray-800">{{ __('أقصى عدد مشاهدات للطالب') }}</label>
                                <input type="number" name="max_video_views_per_student" id="max_video_views_per_student" min="0" max="100"
                                    value="{{ old('max_video_views_per_student', $plan->max_video_views_per_student ?? 0) }}"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <p class="mt-1 text-[11px] text-gray-500">{{ __('كام مرة الطالب يقدر يفتح نفس الفيديو. المقترح: 3 مرات (0 = مفتوح).') }}</p>
                                @error('max_video_views_per_student') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex gap-3">
                    <a href="{{ route('admin.plans.index') }}"
                        class="rounded-lg border border-gray-300 px-6 py-2.5 font-medium text-gray-700 transition hover:bg-gray-50">
                        {{ __('إلغاء') }}
                    </a>
                    <button type="submit"
                        class="rounded-lg bg-blue-600 px-6 py-2.5 font-medium text-white transition hover:bg-blue-700">
                        {{ $plan->exists ? __('حفظ تعديلات الباقة') : __('إنشاء الباقة') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection

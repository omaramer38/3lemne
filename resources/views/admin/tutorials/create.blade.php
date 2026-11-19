@extends('layouts.admin')

@section('content')
    <div class="max-w-4xl mx-auto space-y-8 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">
                    {{ isset($tutorial) ? __('Edit Video') : __('Add New Video') }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    {{ __('Provide instructional content for teachers.') }}
                </p>
            </div>
            <a href="{{ route('admin.tutorials.index') }}" class="px-5 py-2.5 bg-white border border-slate-200 text-slate-600 rounded-xl text-sm font-semibold hover:bg-slate-50 transition-premium">
                {{ __('Cancel') }}
            </a>
        </div>

        <form action="{{ isset($tutorial) ? route('admin.tutorials.update', $tutorial) : route('admin.tutorials.store') }}" method="POST" class="space-y-6">
            @csrf
            @if(isset($tutorial)) @method('PATCH') @endif

            <div class="premium-card p-8 bg-white space-y-6">
                <!-- Title -->
                <div>
                    <label for="title" class="block text-sm font-bold text-slate-700 mb-2">{{ __('Video Title') }}</label>
                    <input type="text" name="title" id="title" value="{{ old('title', $tutorial->title ?? '') }}" 
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium"
                        placeholder="e.g. How to create your first subject" required>
                    @error('title') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Video URL -->
                <div>
                    <label for="video_url" class="block text-sm font-bold text-slate-700 mb-2">{{ __('YouTube Video URL') }}</label>
                    <input type="url" name="video_url" id="video_url" value="{{ old('video_url', $tutorial->video_url ?? '') }}" 
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium"
                        placeholder="https://www.youtube.com/watch?v=..." required>
                    <p class="mt-2 text-[10px] text-slate-400 italic">{{ __('Paste the full YouTube link here.') }}</p>
                    @error('video_url') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <!-- Description -->
                <div>
                    <label for="description" class="block text-sm font-bold text-slate-700 mb-2">{{ __('Description (Optional)') }}</label>
                    <textarea name="description" id="description" rows="4" 
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium"
                        placeholder="{{ __('Briefly explain what this video covers...') }}">{{ old('description', $tutorial->description ?? '') }}</textarea>
                    @error('description') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Target Teacher -->
                    <div class="md:col-span-2">
                        <label for="target_user_id" class="block text-sm font-bold text-slate-700 mb-2">{{ __('Target Teacher (Optional)') }}</label>
                        <select name="target_user_id" id="target_user_id" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium">
                            <option value="">{{ __('All Teachers') }}</option>
                            @foreach($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected(old('target_user_id', $tutorial->target_user_id ?? '') == $teacher->id)>
                                    {{ $teacher->name }} ({{ $teacher->email }})
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[10px] text-slate-400 italic">{{ __('If selected, only this teacher will see this video.') }}</p>
                        @error('target_user_id') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Order -->
                    <div>
                        <label for="order" class="block text-sm font-bold text-slate-700 mb-2">{{ __('Display Order') }}</label>
                        <input type="number" name="order" id="order" value="{{ old('order', $tutorial->order ?? 0) }}" 
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium">
                        @error('order') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Status -->
                    <div>
                        <label for="is_active" class="block text-sm font-bold text-slate-700 mb-2">{{ __('Status') }}</label>
                        <select name="is_active" id="is_active" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium">
                            <option value="1" @selected(old('is_active', $tutorial->is_active ?? true) == true)>{{ __('Active (Visible to Teachers)') }}</option>
                            <option value="0" @selected(old('is_active', $tutorial->is_active ?? true) == false)>{{ __('Hidden') }}</option>
                        </select>
                        @error('is_active') <p class="mt-1 text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-10 py-4 bg-indigo-600 text-white rounded-2xl font-bold shadow-xl shadow-indigo-500/20 hover:bg-indigo-700 transition-premium">
                    {{ isset($tutorial) ? __('Update Video') : __('Publish Video') }}
                </button>
            </div>
        </form>
    </div>
@endsection

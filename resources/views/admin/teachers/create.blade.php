@extends('layouts.admin')

@section('content')

    <div class="space-y-10">

        <!-- Page Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

            <!-- Title -->
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 tracking-tight">
                {{ $teacher->exists ? 'Edit Teacher' : 'Add Teacher' }}
            </h1>

        </div>

        <!-- Form -->
        <div class="bg-white rounded-2xl p-6 border border-gray-100">

            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" autocomplete="off" action="{{ $teacher->exists ? route('admin.teachers.update', $teacher) : route('admin.teachers.store') }}">
                @csrf
                @if ($teacher->exists)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $teacher->name) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            required>
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $teacher->email) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            required>
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Phone -->
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $teacher->phone) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @error('phone')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Address -->
                    <div>
                        <label for="address" class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                        <input type="text" name="address" id="address" value="{{ old('address', $teacher->address) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @error('address')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status" id="status"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $teacher->status ?: 'active') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="plan_id" class="block text-sm font-medium text-gray-700 mb-2">Plan</label>
                        <select name="plan_id" id="plan_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">No plan</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}" @selected((string) old('plan_id', $teacher->plan_id) === (string) $plan->id)>{{ $plan->name }}</option>
                            @endforeach
                        </select>
                        @error('plan_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subscription_duration_days" class="block text-sm font-medium text-gray-700 mb-2">Subscription Duration (Days)</label>
                        <input type="number" name="subscription_duration_days" id="subscription_duration_days" 
                            value="{{ old('subscription_duration_days', 30) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @if(isset($subscription))
                            <p class="mt-1 text-[10px] text-indigo-600 font-semibold italic">Current Expiry: {{ $subscription->ended_at->format('Y-m-d') }} ({{ (int) max(0, ceil(now()->diffInDays($subscription->ended_at, false))) }} days left)</p>
                        @endif
                        <p class="mt-1 text-[10px] text-gray-400">Days from NOW. Default: 30.</p>
                        @error('subscription_duration_days')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subscription_amount" class="block text-sm font-medium text-gray-700 mb-2">Subscription Amount (EGP)</label>
                        <input type="number" name="subscription_amount" id="subscription_amount" 
                            value="{{ old('subscription_amount', isset($subscription) ? $subscription->amount : 0) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            min="0">
                        <p class="mt-1 text-[10px] text-gray-400">Amount paid by the teacher for this manual entry. Can be 0.</p>
                        @error('subscription_amount')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="max_students_override" class="block text-sm font-medium text-gray-700 mb-2">Max Students Override (Optional)</label>
                        <input type="number" name="max_students_override" id="max_students_override" value="{{ old('max_students_override', $teacher->max_students_override) }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Leave empty to use plan limit">
                        <p class="mt-1 text-[10px] text-gray-400">If set, this will override the plan's limit for this teacher.</p>
                        @error('max_students_override')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            {{ $teacher->exists ? 'New Password (optional)' : 'Password' }}
                        </label>
                        <input type="password" name="password" id="password" autocomplete="new-password"
                            placeholder="{{ $teacher->exists ? 'Leave empty to keep current password' : '' }}"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            {{ $teacher->exists ? '' : 'required' }}>
                        @error('password')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">Confirm Password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>

                </div>

                <!-- Submit Button -->
                <div class="mt-6 flex gap-3">
                    <a href="{{ route('admin.teachers.index') }}"
                        class="px-6 py-2.5 border border-gray-300 text-gray-700 font-medium rounded-lg hover:bg-gray-50 focus:outline-none transition">
                        Cancel
                    </a>
                    <button type="submit"
                        class="px-6 py-2.5 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                        {{ $teacher->exists ? 'Update Teacher' : 'Create Teacher' }}
                    </button>
                </div>

            </form>

        </div>

    </div>

@endsection

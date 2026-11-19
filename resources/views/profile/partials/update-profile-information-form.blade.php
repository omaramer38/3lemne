    <!-- Form -->
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
        @csrf
        @method('PATCH')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Name -->
            <div class="space-y-1">
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">
                    {{ __('Full Name') }}
                </label>
                <input type="text" name="name"
                    value="{{ old('name', $user->name) }}"
                    required autofocus
                    placeholder="{{ __('Enter your full name') }}"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800/50 
                    focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500
                    transition duration-150 shadow-sm"
                >
                @error('name')
                    <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div class="space-y-1">
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">
                    {{ __('Email Address') }}
                </label>
                <input type="email" name="email"
                    value="{{ old('email', $user->email) }}"
                    required
                    placeholder="{{ __('name@example.com') }}"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800/50 
                    focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500
                    transition duration-150 shadow-sm"
                >
                @error('email')
                    <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Phone -->
            <div class="space-y-1">
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">
                    {{ __('Phone Number') }}
                </label>
                <input type="text" name="phone"
                    value="{{ old('phone', $user->phone) }}"
                    placeholder="{{ __('e.g., +201234567890') }}"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800/50 
                    focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500
                    transition duration-150 shadow-sm"
                >
                @error('phone')
                    <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Address -->
            <div class="space-y-1">
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300">
                    {{ __('Address') }}
                </label>
                <input type="text" name="address"
                    value="{{ old('address', $user->address) }}"
                    placeholder="{{ __('Enter your office or home address') }}"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800/50 
                    focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500
                    transition duration-150 shadow-sm"
                >
                @error('address')
                    <p class="text-xs text-red-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-4 pt-4">
            @if (session('status') === 'profile-updated')
                <span class="text-sm text-green-600 font-medium flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    {{ __('Saved successfully') }}
                </span>
            @endif

            <button type="submit"
                class="px-8 py-3 rounded-xl bg-blue-600 text-white font-bold
                hover:bg-blue-700 active:scale-95 transition duration-150 shadow-lg shadow-blue-500/30">
                {{ __('Update Profile') }}
            </button>
        </div>
    </form>
</section>
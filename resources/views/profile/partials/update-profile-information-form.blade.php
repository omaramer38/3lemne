<section>
    <!-- Form -->
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
        @csrf
        @method('PATCH')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Name -->
            <div class="space-y-1">
                <label for="profile_name" class="block text-sm font-semibold text-gray-700 dark:text-gray-300">
                    {{ __('Full Name') }}
                </label>
                <input id="profile_name" type="text" name="name"
                    value="{{ old('name', $user->name) }}"
                    required autofocus autocomplete="name"
                    placeholder="{{ __('Enter your full name') }}"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-100
                    focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500
                    transition duration-150 shadow-sm"
                >
                @error('name')
                    <p class="text-xs text-red-500 dark:text-red-400 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div class="space-y-1">
                <label for="profile_email" class="block text-sm font-semibold text-gray-700 dark:text-gray-300">
                    {{ __('Email Address') }}
                </label>
                <input id="profile_email" type="email" name="email" dir="ltr"
                    value="{{ old('email', $user->email) }}"
                    required autocomplete="username"
                    placeholder="{{ __('name@example.com') }}"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-100
                    focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500
                    transition duration-150 shadow-sm"
                >
                <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                    {{ __('Changing your email requires re-verifying it before continuing to use the dashboard.') }}
                </p>
                @error('email')
                    <p class="text-xs text-red-500 dark:text-red-400 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Phone -->
            <div class="space-y-1">
                <label for="profile_phone" class="block text-sm font-semibold text-gray-700 dark:text-gray-300">
                    {{ __('Phone Number') }}
                </label>
                <input id="profile_phone" type="tel" name="phone" dir="ltr"
                    value="{{ old('phone', $user->phone) }}"
                    autocomplete="tel"
                    placeholder="{{ __('e.g., +201234567890') }}"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-100
                    focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500
                    transition duration-150 shadow-sm"
                >
                @error('phone')
                    <p class="text-xs text-red-500 dark:text-red-400 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Address -->
            <div class="space-y-1">
                <label for="profile_address" class="block text-sm font-semibold text-gray-700 dark:text-gray-300">
                    {{ __('Address') }}
                </label>
                <input id="profile_address" type="text" name="address"
                    value="{{ old('address', $user->address) }}"
                    autocomplete="street-address"
                    placeholder="{{ __('Enter your office or home address') }}"
                    class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-100
                    focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500
                    transition duration-150 shadow-sm"
                >
                @error('address')
                    <p class="text-xs text-red-500 dark:text-red-400 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-4 pt-4">
            <button type="submit"
                class="px-8 py-3 rounded-xl bg-blue-600 text-white font-bold
                hover:bg-blue-700 active:scale-95 transition duration-150 shadow-lg shadow-blue-500/30">
                {{ __('Update Profile') }}
            </button>
        </div>
    </form>
</section>

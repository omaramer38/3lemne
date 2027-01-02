<section class="space-y-6">
    <!-- Header -->
    <div>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            {{ __('Use a strong password to keep your account secure') }}
        </p>
    </div>

    <!-- Form -->
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        @method('PUT')

        <!-- Current Password -->
        <div>
            <label for="update_password_current_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {{ __('Current Password') }}
            </label>

            <input id="update_password_current_password" type="password" name="current_password"
                autocomplete="current-password" required
                class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-100
                focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                transition duration-150"
            >

            @error('current_password', 'updatePassword')
                <p class="text-sm text-red-500 dark:text-red-400 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- New Password -->
        <div>
            <label for="update_password_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {{ __('New Password') }}
            </label>

            <input id="update_password_password" type="password" name="password"
                autocomplete="new-password" required
                class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-100
                focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                transition duration-150"
            >

            @error('password', 'updatePassword')
                <p class="text-sm text-red-500 dark:text-red-400 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="update_password_password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {{ __('Confirm Password') }}
            </label>

            <input id="update_password_password_confirmation" type="password" name="password_confirmation"
                autocomplete="new-password" required
                class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-100
                focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                transition duration-150"
            >

            @error('password_confirmation', 'updatePassword')
                <p class="text-sm text-red-500 dark:text-red-400 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Actions -->
        <div class="flex items-center gap-4">
            <button type="submit"
                class="px-5 py-2.5 rounded-xl bg-blue-600 text-white font-medium
                hover:bg-blue-700 active:scale-95 transition duration-150 shadow-sm">
                {{ __('Update Password') }}
            </button>
        </div>
    </form>
</section>

<section class="space-y-6">
    <!-- Header -->
    <div>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            {{ __('Once deleted, your account and all related data will be permanently removed.') }}
            {{ __('This action cannot be undone.') }}
        </p>
    </div>

    <!-- Trigger Button -->
    <button
        type="button"
        x-data
        x-on:click.prevent="$dispatch('open-modal', 'confirm-delete-account')"
        class="px-5 py-2.5 rounded-xl bg-red-600 text-white font-medium
        hover:bg-red-700 active:scale-95 transition duration-150 shadow-sm">
        {{ __('Delete Account') }}
    </button>

    <!-- Modal -->
    <x-modal name="confirm-delete-account" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="POST" action="{{ route('profile.destroy') }}" class="p-6 space-y-5 dark:bg-slate-900">
            @csrf
            @method('DELETE')

            <!-- Title -->
            <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                {{ __('Are you absolutely sure?') }}
            </h2>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ __('This action is irreversible. Please enter your password to confirm deletion.') }}
            </p>

            <!-- Password -->
            <div>
                <label for="delete_account_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    {{ __('Password') }}
                </label>

                <input id="delete_account_password" type="password" name="password"
                    required autocomplete="current-password"
                    class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-gray-900 dark:border-gray-700 dark:bg-gray-800/60 dark:text-gray-100
                    focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500
                    transition duration-150"
                    placeholder="{{ __('Enter your password') }}"
                >

                @error('password', 'userDeletion')
                    <p class="text-sm text-red-500 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Actions -->
            <div class="flex justify-end gap-3">
                <button type="button"
                    x-on:click="$dispatch('close')"
                    class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300
                    hover:bg-gray-100 dark:hover:bg-gray-800 transition">
                    {{ __('Cancel') }}
                </button>

                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-red-600 text-white font-medium
                    hover:bg-red-700 active:scale-95 transition duration-150 shadow-sm">
                    {{ __('Confirm Delete') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>

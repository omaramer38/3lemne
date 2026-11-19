<section class="space-y-6">

    <!-- Header -->
    <div>


        <p class="text-sm text-gray-500 mt-1">
            {{ __('Once deleted, your account and all related data will be permanently removed.') }}
            {{ __('This action cannot be undone.') }}
        </p>
    </div>

    <!-- Trigger Button -->
    <button
        x-data
        x-on:click.prevent="$dispatch('open-modal', 'confirm-delete-account')"
        class="px-5 py-2.5 rounded-xl bg-red-600 text-white font-medium
        hover:bg-red-700 active:scale-95 transition duration-150 shadow-sm">

        {{ __('Delete Account') }}
    </button>

    <!-- Modal -->
    <x-modal name="confirm-delete-account" :show="$errors->userDeletion->isNotEmpty()" focusable>

        <form method="POST" action="{{ route('profile.destroy') }}" class="p-6 space-y-5">
            @csrf
            @method('DELETE')

            <!-- Title -->
            <h2 class="text-lg font-semibold text-gray-800">
                {{ __('Are you absolutely sure?') }}
            </h2>

            <p class="text-sm text-gray-500">
                {{ __('This action is irreversible. Please enter your password to confirm deletion.') }}
            </p>

            <!-- Password -->
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">
                    {{ __('Password') }}
                </label>

                <input type="password" name="password"
                    class="w-full px-4 py-2.5 rounded-xl border border-gray-200 
                    focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500
                    transition duration-150"
                    placeholder="{{ __('Enter your password') }}"
                >

                @error('password', 'userDeletion')
                    <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Actions -->
            <div class="flex justify-end gap-3">

                <button type="button"
                    x-on:click="$dispatch('close')"
                    class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600
                    hover:bg-gray-100 transition">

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
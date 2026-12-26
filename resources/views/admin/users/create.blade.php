<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h2 class="text-2xl font-bold text-slate-800">
                Create User
            </h2>

            <p class="text-sm text-slate-500">
                Create a new staff account for MediFlow.
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-6 lg:px-8">

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">

                <form
                    method="POST"
                    action="{{ route('admin.users.store') }}"
                    x-data="{ submitting: false }"
                    @submit="if (submitting) { $event.preventDefault(); } else { submitting = true; }"
                    @pageshow.window="submitting = false"
                >
                    @csrf

                    <div class="mb-4">
                        <x-input-label for="name" value="Name" />

                        <x-text-input
                            id="name"
                            name="name"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('name')"
                            placeholder="Enter full name"
                            autocomplete="name"
                            required
                        />

                        <x-input-error
                            :messages="$errors->get('name')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label for="email" value="Email" />

                        <x-text-input
                            id="email"
                            name="email"
                            type="email"
                            class="mt-1 block w-full"
                            :value="old('email')"
                            placeholder="e.g. doctor@example.com"
                            autocomplete="email"
                            required
                        />

                        <x-input-error
                            :messages="$errors->get('email')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label for="password" value="Password" />

                        <x-password-input
                            id="password"
                            name="password"
                            placeholder="Enter password"
                            required
                        />

                        <x-input-error
                            :messages="$errors->get('password')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-4">
                        <x-input-label
                            for="password_confirmation"
                            value="Confirm Password"
                        />

                        <x-password-input
                            id="password_confirmation"
                            name="password_confirmation"
                            placeholder="Re-enter password"
                            required
                        />

                        <x-input-error
                            :messages="$errors->get('password_confirmation')"
                            class="mt-2"
                        />
                    </div>

                    <div class="mb-6">
                        <x-input-label for="role" value="Role" />

                        <select
                            id="role"
                            name="role"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                            required
                        >
                            <option value="" disabled @selected(!old('role'))>
                                Select a role
                            </option>

                            <option value="admin" @selected(old('role') === 'admin')>
                                Admin
                            </option>

                            <option value="doctor" @selected(old('role') === 'doctor')>
                                Doctor
                            </option>

                            <option value="cashier" @selected(old('role') === 'cashier')>
                                Cashier
                            </option>
                        </select>

                        <x-input-error
                            :messages="$errors->get('role')"
                            class="mt-2"
                        />
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-6">
                        <a
                            href="{{ route('admin.users.index') }}"
                            :class="{ 'pointer-events-none opacity-50': submitting }"
                            :aria-disabled="submitting"
                            :tabindex="submitting ? -1 : 0"
                            class="inline-flex items-center justify-center
                                rounded-xl border border-slate-300
                                bg-white px-4 py-2.5
                                text-sm font-medium text-slate-700
                                transition hover:bg-slate-50"
                        >
                            Cancel
                        </a>

                        <button
                            type="submit"
                            :disabled="submitting"
                            :aria-busy="submitting"
                            class="inline-flex items-center justify-center gap-2
                                rounded-xl bg-blue-600 px-4 py-2.5
                                text-sm font-medium text-white
                                transition hover:bg-blue-700
                                disabled:cursor-not-allowed disabled:opacity-70"
                        >
                            <svg
                                x-show="submitting"
                                x-cloak
                                class="h-4 w-4 animate-spin"
                                xmlns="http://www.w3.org/2000/svg"
                                fill="none"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <circle
                                    class="opacity-25"
                                    cx="12"
                                    cy="12"
                                    r="10"
                                    stroke="currentColor"
                                    stroke-width="4"
                                />

                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                />
                            </svg>

                            <span x-text="submitting ? 'Creating user...' : 'Create User'">
                                Create User
                            </span>
                        </button>
                    </div>
                </form>

            </div>

        </div>
    </div>
</x-app-layout>

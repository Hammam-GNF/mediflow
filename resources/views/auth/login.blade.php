<x-guest-layout>
    <div class="mb-8 text-center">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-700 text-lg font-bold text-white">
                M
            </span>
            <span class="text-2xl font-bold tracking-tight text-slate-900">
                MediFlow
            </span>
        </a>

        <h1 class="mt-8 text-2xl font-semibold tracking-tight text-slate-900">
            Welcome back
        </h1>

        <p class="mt-2 text-sm text-slate-500">
            Sign in to access your clinic workspace.
        </p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <x-auth-session-status
            class="mb-5"
            :status="session('status')"
        />

        <form
            x-data="{ loading: false }"
            @submit="loading = true"
            method="POST"
            action="{{ route('login') }}"
            class="space-y-5"
        >
            @csrf

            <div>
                <x-input-label for="email" :value="__('Email Address')" />

                <x-text-input
                    id="email"
                    class="mt-2 block w-full rounded-lg border-slate-300 focus:border-blue-600 focus:ring-blue-600"
                    type="email"
                    name="email"
                    :value="old('email')"
                    required
                    autofocus
                    autocomplete="username"
                />

                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" :value="__('Password')" />

                <x-text-input
                    id="password"
                    class="mt-2 block w-full rounded-lg border-slate-300 focus:border-blue-600 focus:ring-blue-600"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                />

                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="flex items-center">
                <label for="remember_me" class="inline-flex items-center gap-2">
                    <input
                        id="remember_me"
                        type="checkbox"
                        name="remember"
                        class="rounded border-slate-300 text-blue-700 shadow-sm focus:ring-blue-600"
                    >

                    <span class="text-sm text-slate-600">
                        Remember me
                    </span>
                </label>
            </div>

            <button
                type="submit"
                :disabled="loading"
                class="flex w-full items-center justify-center rounded-lg bg-blue-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
            >
                <span x-show="!loading">
                    Sign in
                </span>

                <span
                    x-show="loading"
                    x-transition.opacity
                    class="flex items-center justify-center gap-2"
                >
                    <svg
                        class="h-4 w-4 animate-spin"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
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

                    Signing in...
                </span>
            </button>
        </form>
    </div>

    <p class="mt-6 text-center text-sm text-slate-500">
        <a href="{{ url('/') }}" class="font-medium text-slate-600 transition hover:text-blue-700">
            Back to homepage
        </a>
    </p>
</x-guest-layout>

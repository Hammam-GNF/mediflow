<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600" rel="stylesheet" />

        <!-- Alpine.js cloak -->
        <style>
            [x-cloak] {
                display: none !important;
            }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>

    <body class="font-sans antialiased">

        <div
            x-data="{
                sidebarOpen: false
            }"
            @resize.window="
                if (window.innerWidth >= 1024) {
                    sidebarOpen = false
                }
            "
            class="flex min-h-screen bg-gray-100"
        >

            @auth
                @include('layouts.sidebar')
            @endauth

            <div @class([
                'flex-1 min-w-0',
                'lg:ml-64' => auth()->check(),
            ])>

                @include('layouts.navigation')

                @isset($header)
                    <header class="bg-white shadow">
                        <div class="px-4 sm:px-6 py-4">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main class="flex-1 overflow-x-auto">
                    @include('components.flash-message')

                    {{ $slot }}
                </main>

            </div>

        </div>

        <x-logout-modal />

        @stack('scripts')

    </body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>MediFlow - Clinic Management System</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body class="min-h-screen bg-white font-sans text-slate-800 antialiased">

    <main class="mx-auto flex min-h-screen max-w-7xl flex-col px-6 py-10 lg:px-12">

        <section class="grid flex-1 items-center gap-16 py-12 lg:grid-cols-2 lg:gap-20">

            <!-- Product introduction -->
            <div>
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-700 text-lg font-bold text-white">
                        M
                    </span>

                    <span class="text-2xl font-bold tracking-tight text-slate-900">
                        MediFlow
                    </span>
                </a>

                <p class="mt-12 text-xs font-semibold uppercase tracking-[0.2em] text-blue-700">
                    Clinic Management System
                </p>

                <h1 class="mt-5 max-w-xl text-4xl font-semibold leading-tight tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                    Manage your clinic.
                    <span class="text-blue-700">Keep everything connected.</span>
                </h1>

                <p class="mt-6 max-w-lg text-base leading-8 text-slate-500">
                    An integrated platform for managing patient registration,
                    clinical examinations, medical records, billing,
                    and daily clinic operations.
                </p>

                <div class="mt-9">
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center gap-3 rounded-lg bg-blue-700 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2"
                    >
                        Sign in to MediFlow
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <p class="mt-8 text-sm text-slate-400">
                    Designed to support connected clinic workflows.
                </p>
            </div>

            <!-- Actual operational workflow -->
            <div class="w-full max-w-xl lg:justify-self-end">

                <div class="mb-6">
                    <p class="text-sm font-semibold text-slate-900">
                        One connected workflow
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        From patient arrival to payment.
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">

                    <!-- Registration -->
                    <div class="flex gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm10-4v6m3-3h-6"/>
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900">
                                01. Patient Registration
                            </p>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Register patients, manage their information,
                                and organize outpatient queues.
                            </p>
                        </div>
                    </div>

                    <div class="ml-5 h-9 border-l border-dashed border-slate-300"></div>

                    <!-- Examination -->
                    <div class="flex gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 3v3m8-3v3M5 8h14M6 5h12a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm6 6v6m-3-3h6"/>
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900">
                                02. Clinical Examination
                            </p>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Record examinations, diagnoses,
                                prescriptions, and medical records.
                            </p>
                        </div>
                    </div>

                    <div class="ml-5 h-9 border-l border-dashed border-slate-300"></div>

                    <!-- Billing -->
                    <div class="flex gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18m-13 5h4"/>
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900">
                                03. Billing & Payment
                            </p>
                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Manage invoices, process payments,
                                and maintain cashier operations.
                            </p>
                        </div>
                    </div>

                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">
                            Medical Records
                        </p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">
                            Access clinical documentation.
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 px-4 py-4">
                        <p class="text-sm font-semibold text-slate-900">
                            Reports & Monitoring
                        </p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">
                            Monitor clinic operations.
                        </p>
                    </div>
                </div>

            </div>
        </section>

        <footer class="border-t border-slate-100 py-6">
            <p class="text-xs text-slate-400">
                &copy; {{ date('Y') }} MediFlow. Clinic Management System.
            </p>
        </footer>

    </main>

</body>
</html>

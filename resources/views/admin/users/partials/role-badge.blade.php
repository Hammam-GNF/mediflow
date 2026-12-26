@php
    $role = $user->roles->first()?->name;

    $roleClasses = match ($role) {
        'admin' => 'bg-blue-50 text-blue-700',
        'doctor', 'cashier' => 'bg-slate-100 text-slate-700',
        default => 'bg-slate-100 text-slate-500',
    };

    $roleLabel = match ($role) {
        'admin' => 'Admin',
        'doctor' => 'Doctor',
        'cashier' => 'Cashier',
        default => '-',
    };
@endphp

<span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium {{ $roleClasses }}">
    {{ $roleLabel }}
</span>
